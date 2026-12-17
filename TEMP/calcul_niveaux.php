<?php
/**
 * TEMP/calcul_niveaux.php : simulation du niveau de séquence caché (décembre 2026).
 * LECTURE SEULE : rien n'est écrit en base. Sert à caler les seuils sur les vraies données
 * avant de coder le système. À supprimer ensuite (avec son bloc <FilesMatch> de TEMP/.htaccess).
 *
 * UTILISATION, dans le navigateur, connecté en admin :
 *   https://adnmovie.fr/TEMP/calcul_niveaux
 *   Les seuils sont modifiables en bas de page pour tester d'autres courbes.
 *
 * BARÈME (10 points offerts au départ) :
 *   Note (film ou série)                         1   20 notes comptées par jour
 *   Bonus défricheur : contenu qui avait < 5 notes +2  20 bonus comptés par jour
 *   Commentaire (fiche ou article, ≥ 60 caract.)  3   5 par jour, hors commentaires censurés
 *   Réponse reçue d'un autre membre               +1  5 par commentaire
 *   Article public (≥ 3 films ou ≥ 500 caract.)   15  3 par semaine
 *   Commentaire d'un autre membre sous l'article  +2  10 par article
 *   Séance rejointe (une fois passée)             6
 *   Séance organisée, rejointe par ≥ 2 autres     15
 */

const NIV_DEPART = 10;
const NIV_SEUILS_DEFAUT = [0, 20, 50, 100, 170, 260, 380, 530, 720, 950];
const NIV_NOMS = ['Échantillon', 'Culture', 'Isolat', 'Lignée', 'Variant', 'Mutant', 'Hybride', 'Chimère', 'Prototype', 'Archétype'];
const NIV_DEBLOQUE = [
    '1 port par côté, Phénotype, Silenceur, Mutation spontanée',
    'Souche B, Dose courte',
    '2e port par côté, Datation, Allèle miroir',
    'Négatif, Greffe de genre',
    'Clonage, Entropie',
    '3e port par côté, Surexpression',
    'Hybridation, Polarité',
    'Empreinte d\'auteur, Rétromutation',
    'Pigment',
    'Génome de synthèse',
];
const NIV_SOURCES = [
    'notes'    => ['Notes', 1],
    'defrich'  => ['Défricheur', 2],
    'comments' => ['Commentaires', 3],
    'replies'  => ['Réponses reçues', 1],
    'articles' => ['Articles', 15],
    'art_comm' => ['Commentaires reçus sur article', 2],
    'seances'  => ['Séances rejointes', 6],
    'organise' => ['Séances organisées', 15],
];

/* ── Calcul ──────────────────────────────────────────────────────────────────
   Renvoie [user_id => [source => nombre d'actions comptées]], plafonds appliqués.
   $since : ne compte que l'activité à partir de cette date (null = tout l'historique).
   Le bonus défricheur regarde toujours tout l'historique pour savoir si la note était parmi les 5 premières. */
function niv_activite(PDO $pdo, ?string $since): array {
    $q   = fn(string $col) => $since ? ' AND ' . $col . ' >= ' . $pdo->quote($since) : '';
    $out = [];
    $add = function (array $rows, string $src) use (&$out) {
        foreach ($rows as $r) {
            if ($r['uid'] === null) continue;
            $out[$r['uid']][$src] = ($out[$r['uid']][$src] ?? 0) + (int)$r['n'];
        }
    };
    $all = fn(string $sql) => $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    // Notes films + séries, plafonnées par jour ; défricheur = note posée quand le contenu en avait moins de 5
    $notes = $all("
        SELECT user_id AS uid, SUM(LEAST(n, 20)) AS n, SUM(LEAST(d, 20)) AS d FROM (
            SELECT user_id, DATE(rated_at) AS jour, COUNT(*) AS n, SUM(first5) AS d FROM (
                SELECT r.user_id, r.rated_at,
                       ((SELECT COUNT(*) FROM ratings r2 WHERE r2.movie_id = r.movie_id AND r2.rated_at < r.rated_at) < 5) AS first5
                FROM ratings r
                UNION ALL
                SELECT s.user_id, s.rated_at,
                       ((SELECT COUNT(*) FROM series_ratings s2 WHERE s2.series_id = s.series_id AND s2.rated_at < s.rated_at) < 5)
                FROM series_ratings s
            ) a WHERE 1 = 1" . $q('a.rated_at') . "
            GROUP BY user_id, DATE(rated_at)
        ) b GROUP BY user_id");
    $add($notes, 'notes');
    $add(array_map(fn($r) => ['uid' => $r['uid'], 'n' => $r['d']], $notes), 'defrich');

    // Commentaires écrits (fiches + articles), 5 par jour
    $add($all("
        SELECT user_id AS uid, SUM(LEAST(n, 5)) AS n FROM (
            SELECT user_id, DATE(created_at) AS jour, COUNT(*) AS n FROM (
                SELECT user_id, created_at FROM movie_comments
                 WHERE COALESCE(is_censored, 0) = 0 AND CHAR_LENGTH(content) >= 60
                UNION ALL
                SELECT user_id, created_at FROM content_comments WHERE CHAR_LENGTH(body) >= 60
            ) c WHERE 1 = 1" . $q('c.created_at') . "
            GROUP BY user_id, DATE(created_at)
        ) x GROUP BY user_id"), 'comments');

    // Réponses d'autres membres sous ses commentaires, 5 par commentaire
    $add($all("
        SELECT p.user_id AS uid, SUM(LEAST(x.n, 5)) AS n FROM (
            SELECT c.parent_id AS pid, COUNT(*) AS n
              FROM movie_comments c JOIN movie_comments p ON p.id = c.parent_id
             WHERE c.user_id <> p.user_id AND COALESCE(c.is_censored, 0) = 0" . $q('c.created_at') . "
             GROUP BY c.parent_id
        ) x JOIN movie_comments p ON p.id = x.pid GROUP BY p.user_id"), 'replies');
    $add($all("
        SELECT p.user_id AS uid, SUM(LEAST(x.n, 5)) AS n FROM (
            SELECT c.parent_id AS pid, COUNT(*) AS n
              FROM content_comments c JOIN content_comments p ON p.id = c.parent_id
             WHERE c.user_id <> p.user_id" . $q('c.created_at') . "
             GROUP BY c.parent_id
        ) x JOIN content_comments p ON p.id = x.pid GROUP BY p.user_id"), 'replies');

    // Articles publics consistants, 3 par semaine
    $add($all("
        SELECT user_id AS uid, SUM(LEAST(n, 3)) AS n FROM (
            SELECT uc.user_id, YEARWEEK(uc.created_at, 3) AS sem, COUNT(*) AS n
              FROM user_content uc
             WHERE uc.is_public = 1
               AND ((SELECT COUNT(*) FROM user_content_items i WHERE i.content_id = uc.id) >= 3
                    OR CHAR_LENGTH(uc.body) >= 500)" . $q('uc.created_at') . "
             GROUP BY uc.user_id, YEARWEEK(uc.created_at, 3)
        ) x GROUP BY user_id"), 'articles');

    // Commentaires d'autres membres sous ses articles publics, 10 par article
    $add($all("
        SELECT uc.user_id AS uid, SUM(LEAST(x.n, 10)) AS n FROM (
            SELECT cc.content_id AS cid, COUNT(*) AS n
              FROM content_comments cc JOIN user_content uc ON uc.id = cc.content_id
             WHERE cc.user_id <> uc.user_id AND uc.is_public = 1" . $q('cc.created_at') . "
             GROUP BY cc.content_id
        ) x JOIN user_content uc ON uc.id = x.cid GROUP BY uc.user_id"), 'art_comm');

    // Séances rejointes, comptées une fois la date passée
    $add($all("
        SELECT a.user_id AS uid, COUNT(*) AS n
          FROM event_attendees a JOIN room_events e ON e.id = a.event_id
         WHERE e.event_date < CURDATE()" . $q('e.event_date') . "
         GROUP BY a.user_id"), 'seances');

    // Séances organisées et rejointes par au moins 2 autres membres
    $add($all("
        SELECT e.created_by AS uid, COUNT(*) AS n FROM room_events e
         WHERE e.event_date < CURDATE()" . $q('e.event_date') . "
           AND (SELECT COUNT(*) FROM event_attendees a WHERE a.event_id = e.id AND a.user_id <> e.created_by) >= 2
         GROUP BY e.created_by"), 'organise');

    return $out;
}

function niv_points(array $act): int {
    $p = 0;
    foreach (NIV_SOURCES as $k => [, $w]) $p += ($act[$k] ?? 0) * $w;
    return $p;
}
function niv_niveau(int $points, array $seuils): int {
    $n = 1;
    foreach ($seuils as $i => $s) if ($points >= $s) $n = $i + 1;
    return $n;
}

if (defined('NIV_TEST')) return;   // banc de test local : seules les fonctions sont chargées

/* ── Accès admin ─────────────────────────────────────────────────────────── */
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../api/auth_helpers.php';
start_persistent_session();
$me = isset($_SESSION['user_id']) ? db_fetch_one('SELECT role FROM users WHERE id = ?', [$_SESSION['user_id']]) : null;
if (!$me || !in_array($me['role'], ['admin', 'superadmin'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Accès refusé : connectez-vous avec un compte admin.\n");
}

/* ── Seuils (modifiables par le formulaire) ──────────────────────────────── */
$seuils = NIV_SEUILS_DEFAUT;
if (isset($_GET['seuils'])) {
    $lu = array_map('intval', explode(',', (string)$_GET['seuils']));
    $croissant = count($lu) === 10 && $lu[0] === 0;
    for ($i = 1; $croissant && $i < 10; $i++) $croissant = $lu[$i] > $lu[$i - 1];
    if ($croissant) $seuils = $lu;
}

$pdo   = getPDO();
$depuis = date('Y-m-d H:i:s', strtotime('-30 days'));
$total = niv_activite($pdo, null);
$mois  = niv_activite($pdo, $depuis);
$users = db_fetch_all('SELECT id, username, role, created_at FROM users WHERE COALESCE(is_anonymized, 0) = 0');

$rows = [];
$parNiveau = array_fill(1, 10, 0);
$parSource = array_fill_keys(array_keys(NIV_SOURCES), 0);
foreach ($users as $u) {
    $act  = $total[$u['id']] ?? [];
    $pts  = NIV_DEPART + niv_points($act);
    $pm   = niv_points($mois[$u['id']] ?? []);
    $niv  = niv_niveau($pts, $seuils);
    $next = $seuils[$niv] ?? null;   // seuil du niveau suivant
    $parNiveau[$niv]++;
    foreach (NIV_SOURCES as $k => [, $w]) $parSource[$k] += ($act[$k] ?? 0) * $w;
    $rows[] = [
        'name' => $u['username'] ?: '(sans pseudo)', 'pts' => $pts, 'mois' => $pm, 'niv' => $niv, 'act' => $act,
        'suite' => $next === null ? 'max' : ($pm > 0 ? (int)ceil(($next - $pts) / $pm * 30) . ' j' : 'à l\'arrêt'),
    ];
}
usort($rows, fn($a, $b) => $b['pts'] <=> $a['pts']);
$sommeSources = max(1, array_sum($parSource));
$maxNiv = max(1, max($parNiveau));
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex">
<title>Niveaux de séquence, simulation</title>
<style>
    body { background: #0b0d11; color: #e6e6e6; font: 14px/1.5 system-ui, sans-serif; margin: 0; padding: 32px; }
    h1 { font-size: 1.3rem; margin: 0 0 4px; } h2 { font-size: 1rem; margin: 32px 0 10px; color: #A7C7E7; }
    p.sub { color: #8a93a3; margin: 0 0 20px; }
    table { border-collapse: collapse; width: 100%; max-width: 1100px; }
    th, td { text-align: left; padding: 6px 10px; border-bottom: 1px solid #1f2430; vertical-align: top; }
    th { color: #8a93a3; font-weight: 600; font-size: 12px; }
    td.num { font-variant-numeric: tabular-nums; text-align: right; }
    .bar { height: 10px; background: #B8A7E7; border-radius: 3px; min-width: 2px; }
    .muted { color: #6b7280; } .lvl { color: #B8A7E7; font-weight: 700; }
    form { margin-top: 12px; } input[type=text] { width: 420px; background: #141821; color: #e6e6e6; border: 1px solid #2a3140; border-radius: 6px; padding: 6px 8px; font: 13px ui-monospace, monospace; }
    button { background: #B8A7E7; color: #0b0d11; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: 700; cursor: pointer; }
    small { color: #8a93a3; }
</style>
</head>
<body>
<h1>Niveaux de séquence, simulation sur les données réelles</h1>
<p class="sub">Lecture seule, rien n'est enregistré. <?= count($users) ?> membres, <?= NIV_DEPART ?> points offerts au départ. « 30 j » : points gagnés ces 30 derniers jours, qui servent à estimer le temps avant le niveau suivant.</p>

<h2>Répartition par niveau</h2>
<table>
    <tr><th>Niv.</th><th>Nom</th><th class="num">Seuil</th><th class="num">Membres</th><th style="width:30%"></th><th>Débloque</th></tr>
    <?php foreach ($seuils as $i => $s): $n = $i + 1; ?>
    <tr>
        <td class="lvl"><?= $n ?></td><td><?= $h(NIV_NOMS[$i]) ?></td><td class="num"><?= $s ?></td>
        <td class="num"><?= $parNiveau[$n] ?></td>
        <td><div class="bar" style="width:<?= round($parNiveau[$n] / $maxNiv * 100) ?>%"></div></td>
        <td class="muted"><?= $h(NIV_DEBLOQUE[$i]) ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<h2>D'où viennent les points (tous membres)</h2>
<table>
    <tr><th>Source</th><th class="num">Points</th><th class="num">Part</th><th style="width:40%"></th></tr>
    <?php foreach (NIV_SOURCES as $k => [$label, $w]): ?>
    <tr><td><?= $h($label) ?> <small>(<?= $w ?> pt)</small></td><td class="num"><?= $parSource[$k] ?></td>
        <td class="num"><?= round($parSource[$k] / $sommeSources * 100) ?> %</td>
        <td><div class="bar" style="width:<?= round($parSource[$k] / $sommeSources * 100) ?>%"></div></td></tr>
    <?php endforeach; ?>
</table>

<h2>Membres</h2>
<table>
    <tr><th>Membre</th><th class="num">Points</th><th>Niveau</th><th class="num">30 j</th><th class="num">Niveau suivant</th>
        <?php foreach (NIV_SOURCES as [$label]): ?><th class="num"><?= $h($label) ?></th><?php endforeach; ?></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><?= $h($r['name']) ?></td><td class="num"><?= $r['pts'] ?></td>
        <td><span class="lvl"><?= $r['niv'] ?></span> <?= $h(NIV_NOMS[$r['niv'] - 1]) ?></td>
        <td class="num"><?= $r['mois'] ?></td><td class="num muted"><?= $h($r['suite']) ?></td>
        <?php foreach (NIV_SOURCES as $k => $_): ?><td class="num<?= empty($r['act'][$k]) ? ' muted' : '' ?>"><?= (int)($r['act'][$k] ?? 0) ?></td><?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
</table>
<p><small>Colonnes de droite : nombre d'actions comptées (plafonds appliqués), pas des points.</small></p>

<h2>Tester d'autres seuils</h2>
<form method="get">
    <input type="text" name="seuils" value="<?= $h(implode(',', $seuils)) ?>" aria-label="Seuils des 10 niveaux, séparés par des virgules">
    <button type="submit">Recalculer</button>
    <div><small>10 valeurs croissantes, la première à 0. Par défaut : <?= implode(',', NIV_SEUILS_DEFAUT) ?></small></div>
</form>
</body>
</html>
