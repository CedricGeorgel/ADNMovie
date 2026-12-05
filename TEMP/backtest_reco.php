<?php
/**
 * TEMP/backtest_reco.php — Le Séquenceur tombe-t-il juste sur les contenus DÉJÀ notés ?  (lecture seule)
 *
 * Pour chaque spécimen et chaque contenu qu'il a noté : on fait comme s'il ne l'avait pas vu
 * (« leave-one-out »), on prédit son appréciation avec les AUTRES contenus notés, puis on compare
 * à sa vraie note. Rien n'est écrit en base.
 *
 *   AUC  : probabilité qu'un contenu aimé (like > 0) soit mieux classé qu'un contenu détesté (like < 0).
 *          0.5 = hasard, 1.0 = parfait.
 *   P@6  : parmi les 6 contenus que le moteur aurait mis en tête, part réellement aimée.
 *   Faux pas : parmi les contenus que le nouveau moteur aurait RECOMMANDÉS (score ≥ seuil), part détestée.
 *
 * L'ancien moteur est avantagé : son ADN membre contient déjà la note testée (pas de recalcul sans elle).
 *
 * Usage terminal :  php TEMP/backtest_reco.php
 *                   php TEMP/backtest_reco.php --user=<id> [--titre=shrek]    (détail d'un spécimen)
 * Usage web (admin ou superadmin) — TEMP/ est interdit au web par TEMP/.htaccess, on passe donc par :
 *                   /api/api_admin_backtest_reco.php   ou   ?user=<id>&titre=shrek
 */
$isCli = (php_sapi_name() === 'cli');
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/recommendation_logic.php';

if (!$isCli) {
    require_once __DIR__ . '/../api/auth_helpers.php';
    require_once __DIR__ . '/../functions/auth_role_helper.php';
    start_persistent_session();
    if (!isset($_SESSION['user_id']) || !has_role('admin')) { http_response_code(403); exit("Accès refusé.\n"); }
    header('Content-Type: text/plain; charset=utf-8');
    $onlyUser = $_GET['user']  ?? null;
    $titre    = $_GET['titre'] ?? null;
} else {
    $opts     = getopt('', ['user:', 'titre:']);
    $onlyUser = $opts['user']  ?? null;
    $titre    = $opts['titre'] ?? null;
}
set_time_limit(0);

$pool = _reco_pool_index();
echo "Pool : " . count($pool) . " contenus avec ADN.\n\n";

// ── Notes des spécimens (l'Oracle n'est pas un vrai spécimen) ─────────────────
$byUser = [];
foreach (db_fetch_all("SELECT user_id, movie_id, like_score FROM ratings WHERE like_score IS NOT NULL AND user_id <> 'IA-ORACLE-001'") as $r) {
    if (isset($pool['movie:' . (int)$r['movie_id']])) $byUser[$r['user_id']][] = $pool['movie:' . (int)$r['movie_id']] + ['like' => (int)$r['like_score']];
}
foreach (db_fetch_all("SELECT user_id, series_id, like_score FROM series_ratings WHERE like_score IS NOT NULL AND user_id <> 'IA-ORACLE-001'") as $r) {
    if (isset($pool['tv:' . (int)$r['series_id']])) $byUser[$r['user_id']][] = $pool['tv:' . (int)$r['series_id']] + ['like' => (int)$r['like_score']];
}
$byUser = array_filter($byUser, fn($items) => count($items) >= 5);
if ($onlyUser !== null) $byUser = array_intersect_key($byUser, [$onlyUser => true]);
if (!$byUser) exit("Aucun spécimen avec au moins 5 contenus notés (et présents dans le pool).\n");

// ── Ancien moteur (profil moyen) ──────────────────────────────────────────────
function old_score(array $userDna, array $item): ?float {
    if (!$userDna) return null;
    $dna = [];
    foreach ($item['dna'] as $c => $v) $dna[$c] = ['avg' => $v, 'sample_size' => $item['samples'][$c] ?? 3];
    return calculateSimilarityWithReasons($userDna, $dna)['score'];
}

// ── Métriques ─────────────────────────────────────────────────────────────────
function auc(array $pairs): ?float {           // [[score, like], ...]
    $pos = array_column(array_filter($pairs, fn($p) => $p[1] > 0), 0);
    $neg = array_column(array_filter($pairs, fn($p) => $p[1] < 0), 0);
    if (!$pos || !$neg) return null;
    $win = 0.0;
    foreach ($pos as $a) foreach ($neg as $b) $win += $a > $b ? 1 : ($a == $b ? 0.5 : 0);
    return $win / (count($pos) * count($neg));
}
function p_at(array $pairs, int $n = 6): float {
    usort($pairs, fn($x, $y) => $y[0] <=> $x[0]);
    $top = array_slice($pairs, 0, $n);
    return count(array_filter($top, fn($p) => $p[1] > 0)) / max(1, count($top));
}

$variants = [];
foreach ([2.0, 2.5, 3.0] as $sigma)
foreach ([1, 4] as $sharp)
foreach ([0.0, RECO_W_GENRE] as $wg)
foreach ([1, 3] as $cn) {
    $variants[sprintf('σ=%.1f puiss=%d genres=%s proches=%d', $sigma, $sharp, $wg > 0 ? 'oui' : 'non', $cn)]
        = ['sigma' => $sigma, 'sharpness' => $sharp, 'w_genre' => $wg, 'close_n' => $cn];
}
$current = sprintf('σ=%.1f puiss=%d genres=%s proches=%d', RECO_DNA_SIGMA, RECO_SHARPNESS, RECO_W_GENRE > 0 ? 'oui' : 'non', RECO_CLOSE_N);

$res = ['ancien moteur' => ['auc' => [], 'p6' => [], 'rec' => 0, 'bad' => 0]];
foreach ($variants as $name => $_) $res[$name] = ['auc' => [], 'p6' => [], 'rec' => 0, 'bad' => 0];

foreach ($byUser as $uid => $items) {
    $userDnaFilm   = buildDnaFromTable((string)$uid, 'user_dna');
    $userDnaSeries = buildDnaFromTable((string)$uid, 'user_series_dna');
    $pairs = ['ancien moteur' => []];
    foreach ($items as $i => $item) {
        $o = old_score($item['type'] === 'movie' ? ($userDnaFilm ?: $userDnaSeries) : ($userDnaSeries ?: $userDnaFilm), $item);
        if ($o !== null) $pairs['ancien moteur'][] = [$o, $item['like']];

        $others = $items; unset($others[$i]); $others = array_values($others);
        foreach ($variants as $name => $opt) {
            $p = reco_predict($item, $others, $opt);
            $score = $p['score'] ?? 0.0;
            $pairs[$name][] = [$score, $item['like']];
            if ($score >= RECO_MIN_SCORE) { $res[$name]['rec']++; if ($item['like'] < 0) $res[$name]['bad']++; }
        }
    }
    foreach ($pairs as $name => $pp) {
        if (!$pp) continue;
        $a = auc($pp); if ($a !== null) $res[$name]['auc'][] = $a;
        $res[$name]['p6'][] = p_at($pp);
    }
}

$liked = 0; $total = 0;
foreach ($byUser as $items) foreach ($items as $it) { $total++; if ($it['like'] > 0) $liked++; }
printf("%d spécimen(s), %d contenus notés, dont %d%% aimés (= P@6 d'un tirage au hasard).\n\n", count($byUser), $total, round(100 * $liked / max(1, $total)));

$avg = fn($a) => $a ? array_sum($a) / count($a) : null;
uasort($res, fn($x, $y) => ($avg($y['auc']) ?? 0) <=> ($avg($x['auc']) ?? 0));
printf("%-42s %6s %6s %11s\n", 'Variante', 'AUC', 'P@6', 'Faux pas');
foreach ($res as $name => $r) {
    printf("%-42s %6s %6s %11s%s\n", $name,
        $r['auc'] ? number_format($avg($r['auc']), 3) : '  —',
        $r['p6']  ? round(100 * $avg($r['p6'])) . '%' : '—',
        $name === 'ancien moteur' ? '—' : ($r['rec'] ? round(100 * $r['bad'] / $r['rec']) . "% /{$r['rec']}" : '0 reco'),
        $name === $current ? '   ← réglage actuel' : '');
}
echo "\n(AUC « — » : aucun spécimen n'a à la fois des contenus aimés et détestés.)\n";

// ── Détail d'un spécimen : ses vraies résonances + où tombe un titre donné ────
if ($onlyUser !== null) {
    $uid = $onlyUser;
    $neighbours = _reco_neighbours((string)$uid);
    echo "\n── Spécimen {$uid} : " . count($neighbours) . " contenus notés ──\n";
    $g = [];
    foreach ($neighbours as $n) foreach ($n['genres'] as $x) $g[$x] = ($g[$x] ?? 0) + 1;
    arsort($g);
    echo "Genres notés : " . implode(', ', array_map(fn($k, $v) => "{$k}×{$v}", array_keys($g), $g)) . "\n";

    $seen = array_flip(array_column($neighbours, 'key'));
    $cands = array_filter($pool, fn($c) => $c['type'] === 'movie' && !isset($seen[$c['key']]));
    echo "\nTop 10 films recommandés (score ≥ " . RECO_MIN_SCORE . ") :\n";
    foreach (reco_rank($cands, $neighbours, 10) as $c) {
        $a = $c['reco']['anchor'] !== null ? $neighbours[$c['reco']['anchor']]['title'] : '—';
        printf("  %5.2f  %-40s [%s]  ← %s\n", $c['reco']['score'], mb_substr($c['title'], 0, 40), implode('/', $c['genres']), $a);
    }

    if ($titre) {
        echo "\nOù tombe « {$titre} » ?\n";
        foreach ($pool as $c) {
            if (mb_stripos($c['title'], $titre) === false) continue;
            $p = reco_predict($c, $neighbours);
            printf("  %-40s score=%5.2f (goût %+.2f × proximité %.2f) %s\n", mb_substr($c['title'], 0, 40),
                $p['score'] ?? 0, $p['taste'] ?? 0, $p['closeness'] ?? 0,
                ($p['score'] ?? 0) >= RECO_MIN_SCORE ? 'RECOMMANDÉ' : 'écarté');
        }
    }
}
