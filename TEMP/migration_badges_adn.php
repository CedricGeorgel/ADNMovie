<?php
/**
 * TEMP/migration_badges_adn.php — Lot 5 : traits ADN (décembre 2026).
 * À exécuter UNE SEULE FOIS, après la mise en ligne, puis à supprimer
 * (avec le bloc <FilesMatch "^migration_badges_adn..."> de TEMP/.htaccess).
 *
 * CE QUE FAIT LE SCRIPT :
 *  1. Renomme les 16 clés des traits ADN en DNA_<CRITÈRE>_POS / _NEG (date d'obtention gardée).
 *  2. Retire les traits ADN qui ne respectent pas la nouvelle règle : goût moyen ≥ +6 ou ≤ −6
 *     sur au moins 10 notes du critère, films et séries réunis.
 *  3. Revérifie les badges de tous les membres : chacun reçoit les traits qu'il mérite déjà.
 *
 * UTILISATION — dans le navigateur, connecté en admin :
 *   https://adnmovie.fr/TEMP/migration_badges_adn
 *   La page fait d'abord une SIMULATION (tout est fait puis annulé) et montre l'avant/après.
 *   En bas : cocher « J'ai fait une sauvegarde » puis « Appliquer ». Une fois appliquée,
 *   la migration ne peut plus être relancée (témoin sessions_data/.migration_badges_adn_v1).
 * En terminal (facultatif) : php TEMP/migration_badges_adn.php [--apply --sauvegarde=ok]
 */

$isCli = (php_sapi_name() === 'cli');

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/badges.php';

const MIGRATION_BADGES_MARKER = __DIR__ . '/../sessions_data/.migration_badges_adn_v1';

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
    if (empty($_SESSION['migration_badges_adn_token'])) $_SESSION['migration_badges_adn_token'] = bin2hex(random_bytes(16));
    $token = $_SESSION['migration_badges_adn_token'];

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

    // 1. Nouvelles clés (UPDATE IGNORE : si la nouvelle clé existe déjà, l'ancienne ligne est supprimée ensuite)
    $renames = [
        'DNA_COMPLEX_HIGH' => 'DNA_COMPLEXITE_POS',    'DNA_COMPLEX_LOW' => 'DNA_COMPLEXITE_NEG',
        'DNA_SUSP_LOW'     => 'DNA_PREVISIBILITE_POS', 'DNA_SUSP_HIGH'   => 'DNA_PREVISIBILITE_NEG',
        'DNA_FEEL_HIGH'    => 'DNA_INTENSITE_POS',     'DNA_FEEL_LOW'    => 'DNA_INTENSITE_NEG',
        'DNA_FEAR_HIGH'    => 'DNA_MALAISE_POS',       'DNA_FEAR_LOW'    => 'DNA_MALAISE_NEG',
        'ESTHETE'          => 'DNA_STYLISATION_POS',   'DNA_AES_LOW'     => 'DNA_STYLISATION_NEG',
        'ADRENALINE'       => 'DNA_DYNAMIQUE_POS',     'DNA_PACE_LOW'    => 'DNA_DYNAMIQUE_NEG',
        'DNA_ADV_HIGH'     => 'DNA_DEPAYSEMENT_POS',   'DNA_ADV_LOW'     => 'DNA_DEPAYSEMENT_NEG',
        'DNA_REAL_HIGH'    => 'DNA_COHERENCE_POS',     'DNA_REAL_LOW'    => 'DNA_COHERENCE_NEG',
    ];
    $renamed = 0;
    foreach ($renames as $old => $new) {
        $renamed += db_execute('UPDATE IGNORE user_badges SET badge_id = ? WHERE badge_id = ?', [$new, $old]);
        db_execute('DELETE FROM user_badges WHERE badge_id = ?', [$old]);
    }
    $steps[] = "Clés renommées : {$renamed} ligne(s)";

    // 2. Traits qui ne respectent plus la règle (±6 sur 10 notes, films et séries)
    $holders = db_fetch_all("SELECT user_id, badge_id FROM user_badges WHERE badge_id LIKE 'DNA\\_%'");
    $deserved = [];
    $removed  = [];
    foreach ($holders as $h) {
        $uid = $h['user_id'];
        if (!isset($deserved[$uid])) $deserved[$uid] = badge_dna_traits($uid);
        if (in_array($h['badge_id'], $deserved[$uid], true)) continue;
        db_execute('DELETE FROM user_badges WHERE user_id = ? AND badge_id = ?', [$uid, $h['badge_id']]);
        $removed[$h['badge_id']] = ($removed[$h['badge_id']] ?? 0) + 1;
    }
    ksort($removed);
    $steps[] = "Traits retirés (nouvelle règle non remplie) : "
        . ($removed ? implode(', ', array_map(fn($k, $v) => "{$k} ×{$v}", array_keys($removed), $removed)) : 'aucun');

    // 3. Revérification de tous les membres
    $users = array_column(db_fetch_all(
        "SELECT id FROM users WHERE COALESCE(is_anonymized, 0) = 0 AND id <> 'IA-ORACLE-001' ORDER BY id"
    ), 'id');
    $awarded = [];
    foreach ($users as $uid) {
        foreach (check_and_award_badges($uid) as $badgeId) $awarded[$badgeId] = ($awarded[$badgeId] ?? 0) + 1;
    }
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
    echo "=== Migration des traits ADN ===\n\n";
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
<title>Migration des traits ADN</title>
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
<h1>Migration des traits ADN</h1>
<p class="sub">Lot 5 : nouvelles clés des 16 traits, retrait des traits obtenus avec l'ancienne règle (±9 après 5 analyses), revérification de tous les membres avec la nouvelle (±6 sur 10 notes du critère, films et séries).</p>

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
    <div class="box ok">Migration appliquée. Vous pouvez supprimer <code>TEMP/migration_badges_adn.php</code> et son bloc dans <code>TEMP/.htaccess</code>.</div>
<?php elseif (!$error): ?>
    <form method="post" class="box">
        <input type="hidden" name="token" value="<?= $e($token) ?>">
        <label><input type="checkbox" name="sauvegarde" value="ok"> J'ai fait une sauvegarde de la base</label>
        <button type="submit">Appliquer la migration</button>
    </form>
<?php endif; ?>
</body>
</html>
