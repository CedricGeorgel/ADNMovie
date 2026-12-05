<?php
/**
 * API_ADMIN_BACKFILL_AUDIENCE.PHP — Lance TEMP/backfill_audience.php en tâche de fond SUR LE SERVEUR
 * (là où sont les secrets) et affiche sa progression. Admin / superadmin.
 *
 *   /api/api_admin_backfill_audience.php           → démarre si rien ne tourne, puis affiche le journal
 *   /api/api_admin_backfill_audience.php?voir=1    → affiche seulement le journal (rafraîchi toutes les 10 s)
 *
 * Fermer la page n'arrête rien. Le script reprend là où il s'est arrêté s'il est relancé.
 */
require_once __DIR__ . '/../functions/utils.php';
require_role('admin');
session_write_close();
header('Content-Type: text/html; charset=utf-8');

const BA_SCRIPT = __DIR__ . '/../TEMP/backfill_audience.php';
const BA_LOG    = __DIR__ . '/../TEMP/backfill_audience.log';
const BA_PID    = __DIR__ . '/../TEMP/backfill_audience.pid';
const BA_LOCK   = __DIR__ . '/../TEMP/backfill_audience.lock';

function ba_exec_ok(): bool {
    if (!function_exists('exec')) return false;
    return !in_array('exec', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true);
}
/** En cours si le verrou du script est tenu (fiable même quand « ps » est indisponible). */
function ba_running(): bool {
    $fh = @fopen(BA_LOCK, 'c');
    if (!$fh) return false;
    $free = flock($fh, LOCK_EX | LOCK_NB);
    if ($free) flock($fh, LOCK_UN);
    fclose($fh);
    return !$free;
}
/** Binaire PHP en ligne de commande (PHP_BINARY est php-fpm côté web). */
function ba_php_bin(): ?string {
    $cands = [];
    if (basename(PHP_BINARY) === 'php') $cands[] = PHP_BINARY;
    array_push($cands, PHP_BINDIR . '/php', '/usr/local/bin/php', '/usr/bin/php', 'php');
    foreach (array_unique($cands) as $bin) {
        $out = [];
        @exec(escapeshellarg($bin) . ' -r ' . escapeshellarg('echo PHP_SAPI;') . ' < /dev/null 2>/dev/null', $out);
        if (($out[0] ?? '') === 'cli') return $bin;
    }
    return null;
}

$msg = '';
if (!ba_exec_ok()) {
    $msg = "Le serveur interdit de lancer un script depuis le site (exec désactivé).";
} elseif (!is_file(BA_SCRIPT)) {
    $msg = "TEMP/backfill_audience.php absent du serveur : déployer d'abord.";
} elseif (ba_running()) {
    $msg = "Rattrapage en cours.";
} elseif (empty($_GET['voir'])) {
    $php = ba_php_bin();
    if (!$php) {
        $msg = "PHP en ligne de commande introuvable sur le serveur.";
    } else {
        $cmd = 'cd ' . escapeshellarg(dirname(__DIR__)) . ' && nohup ' . escapeshellarg($php) . ' TEMP/backfill_audience.php'
             . ' < /dev/null >> ' . escapeshellarg(BA_LOG) . ' 2>&1 & echo $!';
        $out = [];
        @exec($cmd, $out);
        $pid = (int)($out[0] ?? 0);
        if ($pid > 0) { file_put_contents(BA_PID, (string)$pid); $msg = "Rattrapage lancé (processus {$pid})."; }
        else $msg = "Échec du lancement.";
    }
} else {
    $msg = "Rien ne tourne.";
}

$log = is_file(BA_LOG) ? array_slice(array_filter(preg_split('/\R/', (string)file_get_contents(BA_LOG)),
        fn($l) => $l !== '' && !str_contains($l, 'Deprecated')), -25) : [];
?>
<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="10;url=?voir=1">
<title>Rattrapage audience</title>
<body style="font-family:monospace;background:#0a0a0f;color:#ddd;padding:24px">
<h3>Rattrapage audience TMDB</h3>
<p><?= h($msg) ?> — page rafraîchie toutes les 10 s.</p>
<pre style="background:#111;padding:12px;border-radius:8px;white-space:pre-wrap"><?= h(implode("\n", $log) ?: '(journal vide)') ?></pre>
</body>
