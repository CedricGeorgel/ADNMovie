<?php
/**
 * TEMP/migration_badges.php — Remet les badges en ordre après le tri de décembre 2026.
 * À exécuter UNE SEULE FOIS, après la mise en ligne, puis à supprimer
 * (avec le bloc <FilesMatch "^migration_badges..."> de TEMP/.htaccess).
 *
 * CE QUE FAIT LE SCRIPT :
 *  1. Paliers de volume : renomme les anciennes clés (NOVICE → VOL_1, ARCHIVIST → VOL_50,
 *     MASS_ANALYST → VOL_100, VOL_100_LIKES → VOL_150, VOL_200_SEEN → VOL_200). La date d'obtention est gardée.
 *  2. Premium (VIP) : supprimé, il faisait doublon avec le rôle VIP.
 *  3. Vision Trouble : la page Anomalie donnait un badge « ANOMALY » qui n'existait pas. Ces lignes sont
 *     supprimées et comptent pour 1 visite dans users.anomaly_visits (le badge tombe à la 3e).
 *  4. Influenceur (CONSENSUS) : retiré à ceux qui n'ont noté aucun film proposé dans une de LEURS séances.
 *  5. Passager Clandestin (STOWAWAY) : retiré à tous (ancienne règle injuste). La nouvelle règle
 *     (présent à une soirée sans avoir voté) l'attribuera de nouveau.
 *  6. Revérifie les badges de tous les membres avec les nouvelles règles (séries comptées,
 *     hiver complet, Résonance Parfaite…) : chacun reçoit ce qu'il mérite déjà.
 *
 * UTILISATION — dans le navigateur, connecté en admin :
 *   https://adnmovie.fr/TEMP/migration_badges.php
 *   La page fait d'abord une SIMULATION (tout est fait puis annulé) et montre l'avant/après.
 *   En bas : cocher « J'ai fait une sauvegarde » puis « Appliquer ». Une fois appliquée,
 *   la migration ne peut plus être relancée (témoin sessions_data/.migration_badges_v1).
 * En terminal (facultatif) : php TEMP/migration_badges.php [--apply --sauvegarde=ok]
 */

$isCli = (php_sapi_name() === 'cli');

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/badges.php';

const MIGRATION_BADGES_MARKER = __DIR__ . '/../sessions_data/.migration_badges_v1';

// ── Accès et choix simulation / application ─────────────────────────────────
if ($isCli) {
    $apply      = in_array('--apply', $argv ?? [], true);
    $sauvegarde = in_array('--sauvegarde=ok', $argv ?? [], true);
    $refus      = ($apply && !$sauvegarde) ? "Confirmez la sauvegarde de la base (--sauvegarde=ok) avant d'appliquer." : null;
} else {
    require_once __DIR__ . '/../api/auth_helpers.php';
    start_persistent_session();
    $me = isset($_SESSION['user_id'])
        ? db_fetch_one('SELECT role FROM users WHERE id = ?', [$_SESSION['user_id']])
        : null;
    if (!$me || !in_array($me['role'], ['admin', 'superadmin'], true)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit("Accès refusé : connectez-vous avec un compte admin.\n");
    }
    if (empty($_SESSION['migration_badges_token'])) $_SESSION['migration_badges_token'] = bin2hex(random_bytes(16));
    $token = $_SESSION['migration_badges_token'];

    $apply = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $refus = null;
    if ($apply) {
        if (!hash_equals($token, (string)($_POST['token'] ?? ''))) $refus = "Formulaire expiré : rechargez la page.";
        elseif (($_POST['sauvegarde'] ?? '') !== 'ok')           $refus = "Cochez « J'ai fait une sauvegarde » avant d'appliquer.";
    }
}

$dejaFaite = is_file(MIGRATION_BADGES_MARKER);
if ($apply && !$refus && $dejaFaite) $refus = "La migration a déjà été appliquée le " . trim((string)@file_get_contents(MIGRATION_BADGES_MARKER)) . ".";
if ($refus) $apply = false;

set_time_limit(0);
$pdo = getPDO();

$countByBadge = fn(): array => array_column(
    db_fetch_all('SELECT badge_id, COUNT(*) AS cnt FROM user_badges GROUP BY badge_id'),
    'cnt', 'badge_id'
);

// Peut modifier la structure de la table users (ALTER = validation implicite) : à faire hors transaction.
ensure_identity_flags();

// ── Migration (dans une transaction, annulée si simulation) ─────────────────
$before = $countByBadge();
$after  = $before;
$steps  = [];
$error  = null;
$saved  = false;

$pdo->beginTransaction();
try {
    // Déjà appliquée : on ne refait rien, on montre seulement l'état actuel
    if ($dejaFaite) throw new RuntimeException('__deja_faite__');

    // 1. Clés des paliers de volume (UPDATE IGNORE : si la nouvelle clé existe déjà, l'ancienne ligne est supprimée ensuite)
    $renames = ['NOVICE' => 'VOL_1', 'ARCHIVIST' => 'VOL_50', 'MASS_ANALYST' => 'VOL_100', 'VOL_100_LIKES' => 'VOL_150', 'VOL_200_SEEN' => 'VOL_200'];
    foreach ($renames as $old => $new) {
        $n = db_execute('UPDATE IGNORE user_badges SET badge_id = ? WHERE badge_id = ?', [$new, $old]);
        db_execute('DELETE FROM user_badges WHERE badge_id = ?', [$old]);
        $steps[] = "Volume : {$old} → {$new} : {$n} ligne(s)";
    }

    // 2. Premium
    $n = db_execute("DELETE FROM user_badges WHERE badge_id = 'VIP'");
    $steps[] = "Premium (VIP) supprimé : {$n} ligne(s)";

    // 3. Badge fantôme ANOMALY → 1 visite
    $n = db_execute(
        "UPDATE users SET anomaly_visits = GREATEST(COALESCE(anomaly_visits, 0), 1)
         WHERE id IN (SELECT user_id FROM (SELECT user_id FROM user_badges WHERE badge_id = 'ANOMALY') t)"
    );
    $d = db_execute("DELETE FROM user_badges WHERE badge_id = 'ANOMALY'");
    $steps[] = "Badge fantôme ANOMALY : {$d} ligne(s) supprimée(s), {$n} compteur(s) de visites mis à 1";

    // 4. Influenceur obtenu par hasard
    $n = db_execute(
        "DELETE ub FROM user_badges ub
         WHERE ub.badge_id = 'CONSENSUS'
           AND NOT EXISTS (
               SELECT 1 FROM ratings r
               JOIN room_proposals rp ON rp.movie_id = r.movie_id
               JOIN room_members rm ON rm.room_id = rp.room_id AND rm.user_id = r.user_id AND rm.is_banned = 0
               WHERE r.user_id = ub.user_id
           )"
    );
    $steps[] = "Influenceur retiré (obtenu par hasard) : {$n} ligne(s)";

    // 5. Passager Clandestin, ancienne règle
    $n = db_execute("DELETE FROM user_badges WHERE badge_id = 'STOWAWAY'");
    $steps[] = "Passager Clandestin retiré (ancienne règle) : {$n} ligne(s)";

    // 6. Revérification de tous les membres
    $users = array_column(db_fetch_all(
        "SELECT id FROM users WHERE COALESCE(is_anonymized, 0) = 0 AND id <> 'IA-ORACLE-001' ORDER BY id"
    ), 'id');
    $awarded = [];
    foreach ($users as $uid) {
        foreach (check_and_award_badges($uid) as $badgeId) $awarded[$badgeId] = ($awarded[$badgeId] ?? 0) + 1;
    }
    $n = award_stowaway_badges();
    if ($n) $awarded['STOWAWAY'] = ($awarded['STOWAWAY'] ?? 0) + $n;
    ksort($awarded);
    $steps[] = count($users) . " membre(s) revérifié(s), badges gagnés : "
        . ($awarded ? implode(', ', array_map(fn($k, $v) => "{$k} ×{$v}", array_keys($awarded), $awarded)) : 'aucun');

    $after = $countByBadge();

    if ($apply) {
        $pdo->commit();
        $saved = true;
        $dir = dirname(MIGRATION_BADGES_MARKER);
        if (!is_dir($dir)) @mkdir($dir, 0700, true);
        @file_put_contents(MIGRATION_BADGES_MARKER, date('d/m/Y à H:i') . "\n");
        $dejaFaite = true;
    } else {
        $pdo->rollBack();
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getMessage() !== '__deja_faite__') $error = $e->getMessage();
}

// ── Tableau avant / après ───────────────────────────────────────────────────
$library = get_badge_library();
$keys = array_unique(array_merge(array_keys($before), array_keys($after)));
sort($keys);
$rows = array_map(fn($k) => [
    'label'  => $library[$k]['label'] ?? '(supprimé)',
    'key'    => $k,
    'before' => (int)($before[$k] ?? 0),
    'after'  => (int)($after[$k] ?? 0),
], $keys);

if ($error)     $status = "ERREUR : {$error} — tout a été ANNULÉ.";
elseif ($saved) $status = "Modifications ENREGISTRÉES.";
elseif ($dejaFaite) $status = "Migration déjà appliquée le " . trim((string)@file_get_contents(MIGRATION_BADGES_MARKER)) . " : rien n'a été refait.";
else            $status = "Simulation : tout a été fait puis ANNULÉ, rien n'est enregistré.";

// ── Sortie terminal ─────────────────────────────────────────────────────────
if ($isCli) {
    echo "=== Migration des badges ===\n\n";
    if ($refus) echo "REFUSÉ : {$refus}\n\n";
    foreach ($steps as $s) echo "- {$s}\n";
    echo "\n{$status}\n\n";
    foreach ($rows as $r) printf("%-28s %-18s %6d %6d\n", $r['label'], $r['key'], $r['before'], $r['after']);
    exit($error ? 1 : 0);
}

// ── Sortie navigateur ───────────────────────────────────────────────────────
$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Migration des badges</title>
<style>
    body { font-family: system-ui, sans-serif; background: #0f0f14; color: #e6e6ee; max-width: 760px; margin: 32px auto; padding: 0 16px; line-height: 1.5; }
    h1 { font-size: 1.3rem; margin-bottom: 4px; }
    .sub { color: #9a9aab; font-size: 0.9rem; margin-top: 0; }
    .box { border: 1px solid #2a2a36; border-radius: 10px; padding: 14px 16px; margin: 16px 0; }
    .ok { border-color: #3c7a4f; background: #13261a; }
    .warn { border-color: #8a6d2c; background: #261f10; }
    .err { border-color: #8a2c2c; background: #261010; }
    ul { padding-left: 20px; margin: 0; }
    table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    th, td { text-align: left; padding: 6px 8px; border-bottom: 1px solid #22222c; }
    td.n { text-align: right; font-variant-numeric: tabular-nums; }
    tr.changed td { color: #ffd27a; }
    code { color: #9a9aab; font-size: 0.8rem; }
    button { background: #c0392b; color: #fff; border: 0; border-radius: 8px; padding: 10px 18px; font-size: 1rem; cursor: pointer; }
    label { display: block; margin-bottom: 12px; }
</style>
</head>
<body>
<h1>Migration des badges</h1>
<p class="sub">Tri des badges de décembre 2026 : clés de volume, Premium, Vision Trouble, Influenceur, Passager Clandestin, revérification de tous les membres.</p>

<?php if ($refus): ?>
    <div class="box warn"><?= $e($refus) ?></div>
<?php endif; ?>

<div class="box <?= $error ? 'err' : ($saved ? 'ok' : 'warn') ?>"><strong><?= $e($status) ?></strong></div>

<?php if ($steps): ?>
<div class="box">
    <ul><?php foreach ($steps as $s): ?><li><?= $e($s) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="box">
    <table>
        <tr><th>Badge</th><th>Clé</th><th class="n">Avant</th><th class="n">Après</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['before'] !== $r['after'] ? 'changed' : '' ?>">
            <td><?= $e($r['label']) ?></td><td><code><?= $e($r['key']) ?></code></td>
            <td class="n"><?= $r['before'] ?></td><td class="n"><?= $r['after'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php if ($dejaFaite): ?>
    <div class="box ok">Migration appliquée. Vous pouvez supprimer <code>TEMP/migration_badges.php</code> et son bloc dans <code>TEMP/.htaccess</code>.</div>
<?php elseif (!$error): ?>
    <form method="post" class="box">
        <input type="hidden" name="token" value="<?= $e($token) ?>">
        <label><input type="checkbox" name="sauvegarde" value="ok"> J'ai fait une sauvegarde de la base</label>
        <button type="submit">Appliquer la migration</button>
    </form>
<?php endif; ?>
</body>
</html>
