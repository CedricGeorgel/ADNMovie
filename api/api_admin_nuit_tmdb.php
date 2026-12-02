<?php
/**
 * API_ADMIN_NUIT_TMDB.PHP
 * Lance, arrête et suit le script de nuit TEMP/nuit_tmdb.php (recalcul TMDB + import providers).
 * Le script tourne en tâche de fond côté serveur : fermer la page n'arrête rien.
 *
 * POST JSON : { action: 'status' | 'start' | 'stop', reset?: bool }
 * Admin uniquement.
 */
require_once __DIR__ . '/../functions/utils.php';

header('Content-Type: application/json; charset=utf-8');
require_role('admin');
session_write_close(); // ne pas bloquer les autres requêtes de la session pendant le polling

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

const NT_SCRIPT = __DIR__ . '/../TEMP/nuit_tmdb.php';
const NT_STATUS = __DIR__ . '/../TEMP/nuit_tmdb_status.json';
const NT_PID    = __DIR__ . '/../TEMP/nuit_tmdb.pid';
const NT_LOG    = __DIR__ . '/../TEMP/nuit_tmdb.log';
const NT_STOP   = __DIR__ . '/../TEMP/nuit_tmdb.stop';   // arrêt voulu : le superviseur ne relance pas
const NT_WANT   = __DIR__ . '/../TEMP/nuit_tmdb.want';   // recalcul demandé : le watchdog (cron) peut relancer

function nt_exec_ok(): bool {
    if (!function_exists('exec')) return false;
    $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    return !in_array('exec', $disabled, true);
}

function nt_pid(): ?int {
    $pid = is_file(NT_PID) ? (int)trim((string)file_get_contents(NT_PID)) : 0;
    return $pid > 0 ? $pid : null;
}

/** Vrai seulement si le pid existe ET que c'est bien notre script (pas un pid recyclé). */
function nt_running(): bool {
    $pid = nt_pid();
    if (!$pid) return false;
    if (nt_exec_ok()) {
        $out = [];
        @exec('ps -p ' . (int)$pid . ' -o command= 2>/dev/null', $out);
        return isset($out[0]) && str_contains($out[0], 'nuit_tmdb.php');
    }
    // Sans exec(), on se rabat sur la fraîcheur du fichier d'état
    $st = is_file(NT_STATUS) ? json_decode((string)file_get_contents(NT_STATUS), true) : null;
    return is_array($st) && !empty($st['running']) && time() - (int)($st['updated_at'] ?? 0) < 1200;
}

function nt_tail(int $lines = 14): array {
    if (!is_file(NT_LOG)) return [];
    $size = filesize(NT_LOG);
    $fh   = fopen(NT_LOG, 'r');
    if (!$fh) return [];
    $from = max(0, $size - 12000);
    fseek($fh, $from);
    $chunk = (string)fread($fh, 12000);
    fclose($fh);
    $arr = preg_split('/\R/', rtrim($chunk));
    if ($from > 0) array_shift($arr);   // première ligne probablement coupée
    $arr = array_values(array_filter($arr, fn($l) => $l !== '' && !str_contains($l, 'Deprecated')));
    return array_slice($arr, -$lines);
}

/** Cherche un binaire PHP en ligne de commande (PHP_BINARY est php-fpm / apache côté web). */
function nt_php_bin(): ?string {
    $cands = [];
    if (basename(PHP_BINARY) === 'php') $cands[] = PHP_BINARY;
    $cands[] = PHP_BINDIR . '/php';
    $cands[] = '/usr/local/bin/php';
    $cands[] = '/usr/bin/php';
    $cands[] = 'php';
    foreach (array_unique($cands) as $bin) {
        $out = [];
        @exec(escapeshellarg($bin) . ' -r ' . escapeshellarg('echo PHP_SAPI;') . ' 2>/dev/null', $out);
        if (($out[0] ?? '') === 'cli') return $bin;
    }
    return null;
}

function nt_out(array $data): void {
    echo json_encode($data + ['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}
function nt_fail(string $msg, array $extra = []): void {
    echo json_encode(['ok' => false, 'error' => $msg] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = (string)($body['action'] ?? 'status');

// ── STATUS ───────────────────────────────────────────────────────────────────
if ($action === 'status') {
    $running = nt_running();
    $st      = is_file(NT_STATUS) ? json_decode((string)file_get_contents(NT_STATUS), true) : null;
    if (!is_array($st)) $st = null;

    // Fichier d'état d'un lancement précédent (pid différent) : on ne l'affiche pas comme avancement
    if ($running && $st && (int)($st['pid'] ?? 0) !== nt_pid()) $st = null;

    $state = $running ? 'running' : ($st ? (!empty($st['finished']) ? 'finished' : 'stopped') : 'idle');
    $now   = time();

    nt_out([
        'state'       => $state,
        'can_launch'  => nt_exec_ok(),
        'pct'         => $st['pct'] ?? null,
        'step_index'  => $st['step_index'] ?? null,
        'step_count'  => $st['step_count'] ?? null,
        'step_label'  => $st['step_label'] ?? null,
        'step_done'   => $st['step_done'] ?? null,
        'step_total'  => $st['step_total'] ?? null,
        'step_unit'   => $st['step_unit'] ?? null,
        'eta_seconds' => $running ? ($st['eta_seconds'] ?? null) : null,
        'eta_approx'  => (bool)($st['eta_approx'] ?? false),
        'restarts'    => (int)($st['restarts'] ?? 0),
        'elapsed'     => ($running && $st) ? $now - (int)$st['started_at'] : null,
        'idle_for'    => ($running && $st) ? $now - (int)$st['updated_at'] : null,
        'finished_at' => $st['finished_at'] ?? null,
        'updated_at'  => $st['updated_at'] ?? null,
        'log'         => nt_tail(),
        'now'         => $now,
    ]);
}

// ── START ────────────────────────────────────────────────────────────────────
if ($action === 'start') {
    if (nt_running()) nt_fail('Le recalcul est déjà en cours.');
    if (!nt_exec_ok()) nt_fail("Le serveur n'autorise pas le lancement de processus depuis le site. Lance en SSH : nohup php TEMP/nuit_tmdb.php --supervise >> TEMP/nuit_tmdb.log 2>&1 &");
    $script = realpath(NT_SCRIPT);
    if (!$script) nt_fail('Script TEMP/nuit_tmdb.php introuvable.');
    $bin = nt_php_bin();
    if (!$bin) nt_fail("PHP en ligne de commande introuvable sur le serveur. Lance en SSH : nohup php TEMP/nuit_tmdb.php --supervise >> TEMP/nuit_tmdb.log 2>&1 &");

    $cmd = 'nohup ' . escapeshellarg($bin) . ' ' . escapeshellarg($script) . ' --supervise'
         . (!empty($body['reset']) ? ' --reset' : '')
         . ' >> ' . escapeshellarg(NT_LOG) . ' 2>&1 < /dev/null & echo $!';
    $out = [];
    @exec($cmd, $out);
    $pid = (int)($out[0] ?? 0);
    if ($pid <= 0) nt_fail('Lancement impossible.');

    usleep(1500000);   // laisse au script le temps de démarrer (ou d'échouer : secrets, verrou…)
    if (!nt_running()) nt_fail("Le script s'est arrêté immédiatement.", ['log' => nt_tail(8)]);
    nt_out(['started' => true]);
}

// ── STOP ─────────────────────────────────────────────────────────────────────
if ($action === 'stop') {
    if (!nt_running()) nt_fail("Le recalcul n'est pas en cours.");
    $pid = (int)nt_pid();
    @file_put_contents(NT_STOP, (string)time());   // d'abord le drapeau : sans lui, le superviseur relancerait
    @unlink(NT_WANT);
    if (function_exists('posix_kill')) @posix_kill($pid, 15);
    elseif (nt_exec_ok())              @exec('kill ' . $pid . ' 2>/dev/null');
    nt_out(['stopping' => true]);
}

nt_fail('Action inconnue.');
