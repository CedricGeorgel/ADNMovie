<?php
/**
 * TEMP/nuit_tmdb.php — Script de nuit : recalcul TMDB + import des providers.
 *
 * Étapes, dans l'ordre (chacune reprend là où elle s'est arrêtée si le script est relancé) :
 *   1. Tous les FILMS de la BDD   : métadonnées, affiche manquante, saga, providers FR, note Oracle.
 *   2. Toutes les SÉRIES de la BDD : idem (+ saisons, statut).
 *   3. Pour chaque provider (Apple TV+, Netflix, Prime Video, Disney+, Canal+), l'un après l'autre :
 *        a. « Import Provider — Séries » (TMDB Discover, région FR)
 *        b. « Import Provider — Films »  (TMDB Discover, région FR)
 *      Seuls les contenus ABSENTS de la BDD sont importés (fiche complète + Oracle + providers_data) :
 *      les autres viennent d'être rafraîchis aux étapes 1-2, inutile de les refaire.
 *
 * Règles d'Oracle (identiques au cron) :
 *   - jamais recréé sur un contenu qui a déjà ≥ 5 votes humains (le cron l'avait retiré exprès) ;
 *   - ne touche jamais aux votes humains : seule la ligne IA-ORACLE-001 est modifiée.
 *   - films : like_score recalculé depuis les votes TMDB (50 % = 0 chez nous) ;
 *     séries : like_score de la ligne d'ensemble, depuis la note globale TMDB de la série.
 *   - Les scores ADN d'Oracle ne sont créés que s'ils manquent (jamais recalculés au hasard).
 *
 * Limites TMDB : ~14 requêtes/s max (le plafond TMDB est ~50/s), pause + nouvelle tentative sur 429,
 * erreurs réseau et 5xx (attentes croissantes jusqu'à ~3 min), pause de 10 min si 30 échecs d'affilée.
 *
 * LANCER (depuis la racine du projet, sur la machine qui a config/secrets.php) :
 *   nohup php TEMP/nuit_tmdb.php --supervise >> TEMP/nuit_tmdb.log 2>&1 &
 *   (sur Mac : caffeinate -i nohup php TEMP/nuit_tmdb.php --supervise >> TEMP/nuit_tmdb.log 2>&1 &)
 *   Le bouton de l'admin lance exactement cela.
 * SUIVRE :   tail -f TEMP/nuit_tmdb.log
 * ARRÊTER :  php TEMP/nuit_tmdb.php --stop   — la reprise se fait en relançant la même commande.
 *
 * RELANCE AUTOMATIQUE
 *   --supervise : un processus léger surveille le script et le relance (reprise là où il en était) s'il s'arrête
 *                 sur une erreur, est tué, ou perd la BDD / TMDB. Il abandonne seulement après 10 relances
 *                 d'affilée sans la moindre progression, ou sur --stop / fin normale.
 *   --watchdog  : à mettre en cron (ex. toutes les 5 min : php /chemin/TEMP/nuit_tmdb.php --watchdog).
 *                 Si un recalcul était demandé et que tout a été tué par l'hébergeur, le relance. Sans effet sinon.
 *
 * OPTIONS
 *   --dry-run       Compte le travail à faire et estime la durée. N'écrit rien en BDD.
 *   --limit=N       Essai : N éléments max par étape (sans mémoriser la progression).
 *   --only=refresh  Étapes 1-2 seulement   |   --only=providers  Étape 3 seulement
 *   --max-hours=N   S'arrête proprement après N heures (reprise possible ensuite).
 *   --reset         Oublie la progression et repart de zéro.
 *   --supervise | --stop | --watchdog   voir « RELANCE AUTOMATIQUE » (--child : usage interne).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement'); }

set_time_limit(0);
ini_set('memory_limit', '512M');
ini_set('default_socket_timeout', '30');

require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/api_tmdb.php';
require_once __DIR__ . '/../api/api_oracle.php';
require_once __DIR__ . '/../functions/ratings_logic.php';
require_once __DIR__ . '/../functions/similarity_logic.php';

const ROOT_DIR          = __DIR__ . '/..';
const STATE_FILE        = __DIR__ . '/nuit_tmdb_state.json';
const LOCK_FILE         = __DIR__ . '/nuit_tmdb.lock';
const PID_FILE          = __DIR__ . '/nuit_tmdb.pid';
const STATUS_FILE       = __DIR__ . '/nuit_tmdb_status.json';   // lu par l'admin (avancement, ETA)
const SUP_LOCK_FILE     = __DIR__ . '/nuit_tmdb_sup.lock';      // verrou du superviseur
const WANT_FILE         = __DIR__ . '/nuit_tmdb.want';          // présent = un recalcul est demandé (le watchdog le relance)
const STOP_FILE         = __DIR__ . '/nuit_tmdb.stop';          // présent = arrêt voulu : ne pas relancer
const LOG_FILE          = __DIR__ . '/nuit_tmdb.log';
const SUP_MAX_FAILS     = 10;     // relances d'affilée sans progression avant d'abandonner

/** Clé API refusée : inutile de réessayer. Les erreurs SQL (PDOException est une RuntimeException !) ne passent PAS par là. */
class TmdbFatal extends RuntimeException {}
const TMDB_MIN_INTERVAL = 0.07;   // s entre deux requêtes TMDB (~14 req/s)
const SAVE_EVERY        = 20;     // éléments entre deux sauvegardes de progression
const PROVIDERS = [350 => 'Apple TV+', 8 => 'Netflix', 119 => 'Prime Video', 337 => 'Disney+', 190 => 'Canal+'];

// ── Options ──────────────────────────────────────────────────────────────────
$opt = ['dry' => false, 'limit' => 0, 'only' => null, 'maxh' => 0.0, 'reset' => false,
        'supervise' => false, 'child' => false, 'watchdog' => false, 'stop' => false];
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--dry-run')                              $opt['dry']   = true;
    elseif ($a === '--reset')                            $opt['reset'] = true;
    elseif ($a === '--supervise')                        $opt['supervise'] = true;
    elseif ($a === '--child')                            $opt['child'] = true;
    elseif ($a === '--watchdog')                         $opt['watchdog'] = true;
    elseif ($a === '--stop')                             $opt['stop'] = true;
    elseif (preg_match('/^--limit=(\d+)$/', $a, $m))     $opt['limit'] = (int)$m[1];
    elseif (preg_match('/^--max-hours=([\d.]+)$/', $a, $m)) $opt['maxh'] = (float)$m[1];
    elseif (preg_match('/^--only=(refresh|providers)$/', $a, $m)) $opt['only'] = $m[1];
    else { fwrite(STDERR, "Option inconnue : {$a}\n"); exit(1); }
}
$PERSIST  = !$opt['dry'] && $opt['limit'] === 0;
$DEADLINE = $opt['maxh'] > 0 ? time() + (int)($opt['maxh'] * 3600) : 0;

if (!defined('TMDB_API_KEY') || TMDB_API_KEY === '') { fwrite(STDERR, "TMDB_API_KEY manquante (config/secrets.php).\n"); exit(1); }

// ── Modes sans traitement : --stop, --watchdog, --supervise ──────────────────
if ($opt['stop'])      { cmd_stop(); exit(0); }
if ($opt['watchdog'])  { cmd_watchdog(); exit(0); }
if ($opt['supervise']) { run_supervisor($argv); exit(0); }

// ── Verrou anti double-lancement ─────────────────────────────────────────────
$lock = fopen(LOCK_FILE, 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { fwrite(STDERR, "Le script tourne déjà (verrou TEMP/nuit_tmdb.lock).\n"); exit(1); }
if (!$opt['dry'] && !$opt['child']) file_put_contents(PID_FILE, (string)getmypid());   // sous superviseur, c'est lui qui tient le pid

// Arrêt demandé (kill / bouton « Arrêter » de l'admin) : sortie propre, la progression est sauvegardée.
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    foreach ([SIGTERM, SIGINT] as $sig) {
        pcntl_signal($sig, function () { echo '[' . date('d/m H:i:s') . "] ⏹ Arrêt demandé — progression sauvegardée.\n"; exit(143); });   // ≠ 0 : un superviseur relance si ce n'est pas un arrêt voulu
    }
}

// ── Utilitaires ──────────────────────────────────────────────────────────────
function say(string $msg): void { echo '[' . date('d/m H:i:s') . '] ' . $msg . "\n"; }

// ── Superviseur : relance le script tant qu'il n'a pas fini ──────────────────
function sup_kill_pid(): void {
    $pid = (int)@file_get_contents(PID_FILE);
    if ($pid <= 0) return;
    // pid périmé (processus mort, numéro réattribué) : on ne tue que si c'est bien notre script
    $cmd = [];
    @exec('ps -p ' . $pid . ' -o command= 2>/dev/null', $cmd);
    if (!isset($cmd[0]) || !str_contains($cmd[0], 'nuit_tmdb.php')) return;
    if (function_exists('posix_kill')) @posix_kill($pid, 15);
    else @exec('kill ' . $pid . ' 2>/dev/null');
}

/** Arrêt voulu : le drapeau empêche toute relance (superviseur et watchdog). */
function cmd_stop(): void {
    @file_put_contents(STOP_FILE, (string)time());
    @unlink(WANT_FILE);
    sup_kill_pid();
    say('Arrêt demandé. La progression est conservée ; relancer la même commande pour reprendre.');
}

/** Pour le cron : si un recalcul est demandé et que plus rien ne tourne (tué par l'hébergeur…), on le relance. */
function cmd_watchdog(): void {
    if (!is_file(WANT_FILE) || is_file(STOP_FILE)) return;
    $l = @fopen(SUP_LOCK_FILE, 'c');
    if (!$l || !flock($l, LOCK_EX | LOCK_NB)) return;      // déjà en cours : rien à faire
    flock($l, LOCK_UN); fclose($l);
    if (!function_exists('exec')) { say('Watchdog : exec() indisponible, relance impossible.'); return; }
    @exec('nohup ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --supervise >> ' . escapeshellarg(LOG_FILE) . ' 2>&1 < /dev/null &');
    say('Watchdog : le recalcul était interrompu — superviseur relancé.');
}

function sup_state_hash(): string {
    clearstatcache();
    return is_file(STATE_FILE) ? (string)md5_file(STATE_FILE) : '';
}

function run_supervisor(array $argv): void {
    $lock = fopen(SUP_LOCK_FILE, 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { fwrite(STDERR, "Un superviseur tourne déjà.\n"); exit(1); }
    file_put_contents(PID_FILE, (string)getmypid());
    @unlink(STOP_FILE);
    file_put_contents(WANT_FILE, (string)time());

    $stopping = false; $child = null;
    if (function_exists('pcntl_async_signals')) {
        pcntl_async_signals(true);
        foreach ([SIGTERM, SIGINT] as $sig) {
            pcntl_signal($sig, function () use (&$stopping, &$child) {
                $stopping = true;
                if (is_resource($child)) @proc_terminate($child, SIGTERM);
            });
        }
    }

    $args  = array_values(array_filter(array_slice($argv, 1), fn($a) => $a !== '--supervise'));
    $args[] = '--child';
    $fails = 0; $restarts = 0; $reason = null;
    say('═══ Superviseur démarré (pid ' . getmypid() . ') ═══');

    while (!$stopping && !is_file(STOP_FILE)) {
        $before = sup_state_hash();
        $env    = ['NT_SUP_PID' => (string)getmypid(), 'NT_RESTARTS' => (string)$restarts] + getenv();
        $child  = @proc_open([PHP_BINARY, __FILE__, ...$args], [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, null, $env);
        if (!is_resource($child)) { say('✗ Impossible de lancer le script.'); $reason = 'abandon'; break; }

        $code = -1;
        while (true) {
            $s = proc_get_status($child);
            if (!$s['running']) { $code = !empty($s['signaled']) ? 128 + (int)$s['termsig'] : (int)$s['exitcode']; break; }
            usleep(500000);
        }
        proc_close($child); $child = null;

        if ($stopping || is_file(STOP_FILE)) break;
        if ($code === 0) { $reason = 'fini'; break; }
        if ($code === 1) { say('✗ Erreur de configuration (voir ci-dessus) — pas de relance.'); $reason = 'abandon'; break; }

        $progress = sup_state_hash() !== $before;
        $fails    = $progress ? 0 : $fails + 1;
        if ($fails >= SUP_MAX_FAILS) {
            say('✗ ' . SUP_MAX_FAILS . ' relances d\'affilée sans progression — abandon. Relancer à la main une fois le problème réglé.');
            $reason = 'abandon'; break;
        }
        $restarts++;
        $wait = $progress ? 15 : min(600, 30 * (2 ** ($fails - 1)));
        say("↻ Le script s'est arrêté (code {$code}) — relance n°{$restarts} dans {$wait} s" . ($progress ? '' : " (aucune progression : {$fails}/" . SUP_MAX_FAILS . ')'));
        for ($i = 0; $i < $wait && !$stopping && !is_file(STOP_FILE); $i++) sleep(1);
    }

    // Tué de l'extérieur (SIGTERM sans notre drapeau) : on garde « WANT » pour que le watchdog puisse relancer.
    if ($reason !== null || is_file(STOP_FILE)) @unlink(WANT_FILE);
    @unlink(PID_FILE);
    say($reason === 'fini' ? '═══ Superviseur : terminé ═══' : '═══ Superviseur arrêté ═══');
}

function fmt_duration(float $s): string {
    $s = (int)round($s);
    return $s >= 3600 ? sprintf('%dh%02d', intdiv($s, 3600), intdiv($s % 3600, 60)) : ($s >= 60 ? intdiv($s, 60) . ' min' : $s . ' s');
}

/** GET TMDB avec limitation de débit et nouvelles tentatives. ['status'=>int, 'json'=>?array] */
function tmdb_get(string $path, array $params = []): array {
    static $last = 0.0;
    $url    = 'https://api.themoviedb.org/3' . $path . '?' . http_build_query($params + ['api_key' => TMDB_API_KEY]);
    $delays = [2, 5, 15, 45, 120];
    $status = 0;
    for ($try = 0; $try <= count($delays); $try++) {
        $wait = TMDB_MIN_INTERVAL - (microtime(true) - $last);
        if ($wait > 0) usleep((int)($wait * 1e6));
        $last = microtime(true);

        $retryAfter = 0;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT      => 'AdnMovie-Nuit/1.0',
            CURLOPT_HEADERFUNCTION => function ($ch, $h) use (&$retryAfter) {
                if (stripos($h, 'retry-after:') === 0) $retryAfter = (int)trim(substr($h, 12));
                return strlen($h);
            },
        ]);
        $body   = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($status === 200 && is_string($body)) {
            $json = json_decode($body, true);
            if (is_array($json)) return ['status' => 200, 'json' => $json];
        }
        if ($status === 404) return ['status' => 404, 'json' => null];
        if ($status === 401) throw new TmdbFatal('TMDB a refusé la clé API (401) — arrêt.');
        if ($status >= 400 && $status < 500 && $status !== 429) return ['status' => $status, 'json' => null];

        if ($try < count($delays)) {
            $sleep = ($status === 429 && $retryAfter > 0) ? min($retryAfter + 1, 60) : $delays[$try];
            say("  ⚠ TMDB HTTP {$status} sur {$path} — nouvel essai dans {$sleep}s (" . ($try + 1) . '/' . count($delays) . ')');
            sleep($sleep);
        }
    }
    return ['status' => $status, 'json' => null];
}

function http_download(string $url): ?string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => 'AdnMovie-Nuit/1.0']);
    $data = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return ($code === 200 && is_string($data) && strlen($data) > 1000) ? $data : null;
}

/**
 * Affiche : chemin local si présent (ou téléchargé), sinon null (= on garde la valeur de la BDD).
 * Repli sur l'URL TMDB seulement si la BDD n'a rien d'utilisable.
 */
function resolve_poster(string $kind, int $id, ?string $remote, ?string $current): ?string {
    $local = "assets/{$kind}_posters/{$id}.jpg";
    $file  = ROOT_DIR . '/' . $local;
    if (is_file($file)) return $local;

    if ($remote) {
        $data = http_download($remote);
        if ($data !== null) {
            $dir = dirname($file);
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            if (@file_put_contents($file, $data) !== false) return $local;
        }
    }
    $currentOk = $current && (str_starts_with($current, 'http') || is_file(ROOT_DIR . '/' . $current));
    if ($currentOk) return null;
    return $remote ?: 'assets/no-poster.svg';
}

function tmdb_year(?string $date): ?int { return $date ? ((int)substr($date, 0, 4) ?: null) : null; }

function normalize_cast(array $d): array {
    $cast = [];
    foreach (array_slice($d['credits']['cast'] ?? [], 0, 10) as $a) {
        $cast[] = ['name' => $a['name'], 'character' => $a['character'], 'profile_path' => $a['profile_path'] ?? null];
    }
    return $cast;
}

/** null si vide : le COALESCE SQL garde alors la valeur existante. */
function json_or_null(array $v): ?string { return $v ? json_encode($v, JSON_UNESCAPED_UNICODE) : null; }
function str_or_null(?string $v, array $placeholders = []): ?string {
    $v = trim((string)$v);
    return ($v === '' || in_array($v, $placeholders, true)) ? null : $v;
}

function human_votes(string $table, string $col, int $id): int {
    return (int)db_fetch_one(
        "SELECT COUNT(DISTINCT user_id) AS c FROM {$table} WHERE {$col} = ? AND user_id != ? AND scores IS NOT NULL",
        [$id, ORACLE_USER_ID]
    )['c'];
}

// ── Providers ────────────────────────────────────────────────────────────────
function store_providers(string $table, int $tmdbId, $fr): void {
    db_execute(
        "UPDATE {$table} SET providers_data = ?, providers_updated_at = NOW() WHERE tmdb_id = ?",
        [json_encode($fr ?: [], JSON_UNESCAPED_UNICODE), $tmdbId]
    );
}

/** Rafraîchit seulement providers_data (1 requête). */
function refresh_providers_only(string $type, int $id): string {
    $r = tmdb_get("/{$type}/{$id}/watch/providers");
    if ($r['status'] === 404) return 'gone';
    if (!$r['json']) return 'error';
    store_providers($type === 'movie' ? 'movies' : 'series', $id, $r['json']['results']['FR'] ?? []);
    return 'ok';
}

// ── FILM ─────────────────────────────────────────────────────────────────────
/** Retourne 'new' | 'ok' | 'gone' | 'error' */
function process_movie(int $id, array &$st): string {
    $r = tmdb_get("/movie/{$id}", ['language' => 'fr-FR', 'append_to_response' => 'credits,watch/providers']);
    if ($r['status'] === 404) return 'gone';
    $d = $r['json'];
    if (!$d || empty($d['id'])) return 'error';

    $director = null;
    foreach ($d['credits']['crew'] ?? [] as $c) { if (($c['job'] ?? '') === 'Director') { $director = $c['name']; break; } }
    $genres   = array_values(array_filter(array_column($d['genres'] ?? [], 'name')));
    $voteAvg  = isset($d['vote_average']) ? (float)$d['vote_average'] : null;
    $voteCnt  = (int)($d['vote_count'] ?? 0);

    $existing = db_fetch_one('SELECT poster FROM movies WHERE tmdb_id = ?', [$id]);
    $isNew    = $existing === null;
    $remote   = !empty($d['poster_path']) ? 'https://image.tmdb.org/t/p/w500' . $d['poster_path'] : null;
    $poster   = resolve_poster('movie', $id, $remote, $existing['poster'] ?? null);
    if ($isNew && $poster === null) $poster = 'assets/no-poster.svg';

    db_execute(
        'INSERT INTO movies (tmdb_id, title, poster, year, director, runtime, synopsis, genres, cast_data, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
             title     = COALESCE(VALUES(title),     title),
             poster    = COALESCE(VALUES(poster),    poster),
             year      = COALESCE(VALUES(year),      year),
             director  = COALESCE(VALUES(director),  director),
             runtime   = COALESCE(VALUES(runtime),   runtime),
             synopsis  = COALESCE(VALUES(synopsis),  synopsis),
             genres    = COALESCE(VALUES(genres),    genres),
             cast_data = COALESCE(VALUES(cast_data), cast_data)',
        [
            $id,
            str_or_null($d['title'] ?? null),
            $poster,
            tmdb_year($d['release_date'] ?? null),
            str_or_null($director) ?? ($isNew ? 'Inconnu' : null),
            !empty($d['runtime']) ? (int)$d['runtime'] : ($isNew ? 0 : null),
            str_or_null($d['overview'] ?? null) ?? ($isNew ? 'Aucun résumé disponible.' : null),
            json_or_null($genres),
            json_or_null(normalize_cast($d)),
        ]
    );
    tmdb_store_audience('movie', $id, $voteAvg, $voteCnt, $d['release_date'] ?? null);   // qualité / notoriété / sortie

    try {   // saga TMDB
        $col = !empty($d['belongs_to_collection']['id'])
            ? ['id' => (int)$d['belongs_to_collection']['id'], 'name' => (string)($d['belongs_to_collection']['name'] ?? '')]
            : null;
        saga_store($id, $col);
    } catch (Throwable $e) { error_log('nuit_tmdb saga_store #' . $id . ' : ' . $e->getMessage()); }

    if (array_key_exists('watch/providers', $d)) store_providers('movies', $id, $d['watch/providers']['results']['FR'] ?? []);

    try { oracle_movie($id, $genres, $voteAvg, $voteCnt, $st); }
    catch (Throwable $e) { $st['oracle_err']++; error_log('nuit_tmdb oracle film #' . $id . ' : ' . $e->getMessage()); }

    return $isNew ? 'new' : 'ok';
}

function oracle_movie(int $id, array $genres, ?float $voteAvg, int $voteCnt, array &$st): void {
    $humans = human_votes('ratings', 'movie_id', $id);
    if ($humans >= 5) { $st['oracle_skip_humans']++; return; }   // Oracle volontairement retiré par le cron

    $row = db_fetch_one('SELECT scores FROM ratings WHERE user_id = ? AND movie_id = ?', [ORACLE_USER_ID, $id]);
    if (!$row || $row['scores'] === null) {
        if (!apply_oracle_judgment($id, $genres, $voteAvg, $voteCnt)) { $st['oracle_err']++; return; }
        if ($humans > 0) update_movie_dna($id);                   // apply_oracle écrase movie_dna : on rétablit l'ADN pondéré
        $st['oracle_created']++;
    }
    $like = _oracle_vote_to_like_score($voteAvg, $voteCnt);
    if ($like !== null) {
        db_execute(
            'UPDATE ratings SET like_score = ?, is_liked = ? WHERE user_id = ? AND movie_id = ?',
            [$like, $like > 0 ? 1 : 0, ORACLE_USER_ID, $id]
        );
        $st['oracle_like']++;
    }
}

// ── SÉRIE ────────────────────────────────────────────────────────────────────
function process_series(int $tmdbId, array &$st): string {
    $r = tmdb_get("/tv/{$tmdbId}", ['language' => 'fr-FR', 'append_to_response' => 'credits,watch/providers']);
    if ($r['status'] === 404) return 'gone';
    $d = $r['json'];
    if (!$d || empty($d['id'])) return 'error';

    $genres  = array_values(array_filter(array_column($d['genres'] ?? [], 'name')));
    $voteAvg = isset($d['vote_average']) ? (float)$d['vote_average'] : null;
    $voteCnt = (int)($d['vote_count'] ?? 0);

    $existing = db_fetch_one('SELECT poster FROM series WHERE tmdb_id = ?', [$tmdbId]);
    $isNew    = $existing === null;
    $remote   = !empty($d['poster_path']) ? 'https://image.tmdb.org/t/p/w500' . $d['poster_path'] : null;
    $poster   = resolve_poster('series', $tmdbId, $remote, $existing['poster'] ?? null);
    if ($isNew && $poster === null) $poster = 'assets/no-poster.svg';

    db_execute(
        'INSERT INTO series (tmdb_id, title, poster, year, total_seasons, status, synopsis, creator, genres, cast_data, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
             title         = COALESCE(NULLIF(VALUES(title), \'\'), title),
             poster        = COALESCE(VALUES(poster),    poster),
             year          = COALESCE(VALUES(year),      year),
             total_seasons = IF(VALUES(total_seasons) > 0, VALUES(total_seasons), total_seasons),
             status        = COALESCE(VALUES(status),    status),
             synopsis      = COALESCE(VALUES(synopsis),  synopsis),
             creator       = COALESCE(VALUES(creator),   creator),
             genres        = COALESCE(VALUES(genres),    genres),
             cast_data     = COALESCE(VALUES(cast_data), cast_data)',
        [
            $tmdbId,
            (string)($d['name'] ?? ''),
            $poster,
            tmdb_year($d['first_air_date'] ?? null),
            (int)($d['number_of_seasons'] ?? 0),
            str_or_null($d['status'] ?? null),
            str_or_null($d['overview'] ?? null) ?? ($isNew ? 'Aucun résumé disponible.' : null),
            str_or_null($d['created_by'][0]['name'] ?? null) ?? ($isNew ? 'Inconnu' : null),
            json_or_null($genres),
            json_or_null(normalize_cast($d)),
        ]
    );

    tmdb_store_audience('tv', $tmdbId, $voteAvg, $voteCnt, $d['first_air_date'] ?? null);   // qualité / notoriété / sortie
    if (array_key_exists('watch/providers', $d)) store_providers('series', $tmdbId, $d['watch/providers']['results']['FR'] ?? []);

    try { oracle_series($tmdbId, $genres, $voteAvg, $voteCnt, $st); }
    catch (Throwable $e) { $st['oracle_err']++; error_log('nuit_tmdb oracle série #' . $tmdbId . ' : ' . $e->getMessage()); }

    return $isNew ? 'new' : 'ok';
}

function oracle_series(int $tmdbId, array $genres, ?float $voteAvg, int $voteCnt, array &$st): void {
    $s = db_fetch_one('SELECT id, total_seasons FROM series WHERE tmdb_id = ?', [$tmdbId]);
    if (!$s) return;
    $sid = (int)$s['id'];

    if (human_votes('series_ratings', 'series_id', $sid) >= 5) { $st['oracle_skip_humans']++; return; }

    // Saisons notées par Oracle (INSERT IGNORE côté API : n'écrase jamais un vote humain)
    $have = (int)db_fetch_one('SELECT COUNT(*) AS c FROM season_ratings WHERE user_id = ? AND series_id = ?', [ORACLE_USER_ID, $sid])['c'];
    if ((int)$s['total_seasons'] > 0 && $have < (int)$s['total_seasons']) {
        if (apply_oracle_judgment_series($tmdbId, $genres)) $st['oracle_created']++; else $st['oracle_err']++;
    }

    // like_score de la ligne d'ensemble depuis la note globale TMDB de la série
    $like = _oracle_vote_to_like_score($voteAvg, $voteCnt);
    if ($like !== null) {
        $n = db_execute(
            'UPDATE series_ratings SET like_score = ?, is_liked = ? WHERE user_id = ? AND series_id = ?',
            [$like, $like > 0 ? 1 : 0, ORACLE_USER_ID, $sid]
        );
        if ($n > 0) $st['oracle_like']++;
    }
}

// ── Progression ──────────────────────────────────────────────────────────────
function load_state(): array {
    $s = is_file(STATE_FILE) ? json_decode((string)file_get_contents(STATE_FILE), true) : null;
    return is_array($s) ? $s : [];
}
function save_state(): void {
    global $STATE, $PERSIST;
    if (!$PERSIST || !$STATE) return;
    file_put_contents(STATE_FILE, json_encode($STATE, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function check_deadline(): void {
    global $DEADLINE;
    if ($DEADLINE && time() >= $DEADLINE) {
        save_state();
        say('⏱ Limite --max-hours atteinte : arrêt propre. Relancer la même commande pour reprendre.');
        exit(0);
    }
}
function new_stats(): array {
    return ['done' => 0, 'new' => 0, 'ok' => 0, 'gone' => 0, 'error' => 0, 'prov_only' => 0, 'skipped' => 0,
            'oracle_created' => 0, 'oracle_like' => 0, 'oracle_skip_humans' => 0, 'oracle_err' => 0];
}
function stats_line(array $st): string {
    $p = [];
    foreach (['new' => 'nouveaux', 'ok' => 'mis à jour', 'prov_only' => 'providers seuls', 'skipped' => 'déjà à jour',
              'gone' => 'absents TMDB', 'error' => 'échecs', 'oracle_created' => 'Oracle créés', 'oracle_like' => 'like Oracle',
              'oracle_skip_humans' => 'Oracle ignoré (≥5 votes)', 'oracle_err' => 'erreurs Oracle'] as $k => $label) {
        if (!empty($st[$k])) $p[] = "{$st[$k]} {$label}";
    }
    return $p ? implode(' · ', $p) : '—';
}

/** Compte les échecs consécutifs : pause de 10 min à 30, abandon après 6 pauses. */
function track_failure(bool $failed): void {
    static $consecutive = 0, $pauses = 0;
    if (!$failed) { $consecutive = 0; return; }
    if (++$consecutive < 30) return;
    if (++$pauses > 6) { save_state(); say('✗ Trop d\'échecs consécutifs (TMDB ou BDD indisponible) — arrêt. Relancer la même commande pour reprendre.'); exit(2); }
    say("⚠ 30 échecs d'affilée — pause de 10 min ({$pauses}/6)");
    save_state();
    sleep(600);
    $consecutive = 0;
}

function db_session_init(): void {
    try { getPDO()->exec('SET SESSION wait_timeout = 86400'); } catch (Throwable $e) { /* non bloquant */ }
}

/** Connexion coupée par le serveur (timeout, redémarrage, trop de connexions…). */
function db_conn_lost(Throwable $e): bool {
    $m = $e->getMessage();
    foreach (['gone away', 'Lost connection', 'Connection refused', 'Too many connections', 'SQLSTATE[HY000] [2002]', 'SQLSTATE[HY000] [2006]', 'SQLSTATE[HY000] [2013]'] as $needle) {
        if (str_contains($m, $needle)) return true;
    }
    return false;
}
/** Deadlock / délai de verrou dépassé : ça passe presque toujours au deuxième essai. */
function db_transient(Throwable $e): bool {
    $m = $e->getMessage();
    return str_contains($m, 'Deadlock') || str_contains($m, 'Lock wait timeout');
}

/** Rouvre la connexion BDD, avec des attentes croissantes (jusqu'à ~8 min au total). */
function db_reconnect(): bool {
    foreach ([0, 5, 15, 45, 120, 300] as $wait) {
        if ($wait) { say("  ⚠ BDD injoignable — nouvel essai dans {$wait}s"); sleep($wait); }
        try { getPDO(true)->query('SELECT 1'); db_session_init(); if ($wait) say('  ✔ BDD de nouveau joignable'); return true; }
        catch (Throwable $e) { /* on réessaie */ }
    }
    return false;
}

function db_alive(): void {
    try { getPDO()->query('SELECT 1'); return; } catch (Throwable $e) { /* on tente de rouvrir */ }
    if (!db_reconnect()) { save_state(); say('✗ Connexion BDD perdue — arrêt (le superviseur réessaiera).'); exit(2); }
}

/**
 * Traite UN élément sans jamais faire tomber le script : une erreur SQL ou réseau compte comme « échec » de cet
 * élément et on passe au suivant. Deadlock ou connexion coupée : un second essai (après reconnexion).
 * Seule TmdbFatal (clé refusée) remonte.
 */
function call_item(callable $fn, string $what): string {
    for ($attempt = 1; ; $attempt++) {
        try { return $fn(); }
        catch (TmdbFatal $e) { throw $e; }
        catch (Throwable $e) {
            say("  ✗ {$what} : " . $e->getMessage());
            if ($attempt === 1 && db_conn_lost($e)) {
                if (!db_reconnect()) { save_state(); say('✗ Connexion BDD perdue — arrêt (le superviseur réessaiera).'); exit(2); }
                continue;
            }
            if ($attempt === 1 && db_transient($e)) { sleep(3); continue; }
            return 'error';
        }
    }
}

// ── Étapes ───────────────────────────────────────────────────────────────────
// ── Avancement (fichier lu par l'admin : barre, étape en cours, temps restant) ──
$PROG = ['steps' => [], 'cur' => null, 'page_sum' => 0.0, 'page_n' => 0, 'last_write' => 0.0, 'started' => time()];

function prog_init(array $plan): void {
    global $PROG, $STATE, $opt;
    $i = 0;
    foreach ($plan as [$key, $label]) {
        $fin = !empty($STATE['steps'][$key]['done']);
        $cur = (int)($STATE['steps'][$key]['cursor'] ?? 0);
        $st  = ['label' => $label, 'index' => ++$i, 'finished' => $fin, 'rate' => null];
        if ($key === 'movies' || $key === 'series') {
            $col = $key === 'movies' ? 'tmdb_id' : 'id';
            $st['unit']  = 'éléments';
            $st['total'] = (int)db_fetch_one("SELECT COUNT(*) AS c FROM {$key}")['c'];
            $st['done']  = $fin ? $st['total'] : (int)db_fetch_one("SELECT COUNT(*) AS c FROM {$key} WHERE {$col} <= ?", [$cur])['c'];
        } else {
            $st['unit']  = 'pages';
            $st['total'] = null;
            $st['done']  = $fin ? null : max(0, $cur - 1);
        }
        $PROG['steps'][$key] = $st;
    }
    // Nombre de pages Discover des étapes provider restantes (1 requête chacune) → permet d'estimer la durée
    if (!$opt['limit']) {
        foreach ($PROG['steps'] as $key => $st) {
            if ($st['unit'] !== 'pages' || $st['finished']) continue;
            try {
                [, $pid, $type] = explode(':', $key);
                $r = tmdb_get("/discover/{$type}", ['with_watch_providers' => $pid, 'watch_region' => 'FR', 'sort_by' => 'popularity.desc', 'page' => 1]);
                if ($r['json']) $PROG['steps'][$key]['total'] = min((int)($r['json']['total_pages'] ?? 1), 500);
            } catch (Throwable $e) { /* estimation moins précise, sans conséquence */ }
        }
    }
    prog_write(true);
}

function prog_begin(string $key): int {
    global $PROG;
    $PROG['cur'] = $key;
    prog_write(true);
    return (int)($PROG['steps'][$key]['done'] ?? 0);
}
function prog_item(string $key, int $done, int $n, float $t0): void {
    global $PROG;
    $PROG['steps'][$key]['done'] = $done;
    if ($n >= 20) $PROG['steps'][$key]['rate'] = $n / max(1.0, microtime(true) - $t0);
    prog_tick();
}
function prog_page(string $key, int $donePages, int $totalPages, float $secs): void {
    global $PROG;
    $PROG['steps'][$key]['done']  = $donePages;
    $PROG['steps'][$key]['total'] = $totalPages;
    $PROG['page_sum'] += $secs; $PROG['page_n']++;
    prog_write(true);
}
function prog_end(string $key): void {
    global $PROG, $opt;
    if ($opt['limit']) return;
    $PROG['steps'][$key]['finished'] = true;
    if ($PROG['steps'][$key]['unit'] === 'éléments') $PROG['steps'][$key]['done'] = $PROG['steps'][$key]['total'];
    prog_write(true);
}
function prog_tick(): void {
    global $PROG;
    if (microtime(true) - $PROG['last_write'] >= 3) prog_write(true);
}

/** Temps restant : étapes films/séries au débit mesuré ; étapes provider = pages restantes × durée moyenne d'une page. */
function prog_estimate(): array {
    global $PROG;
    $rates    = array_filter(array_column($PROG['steps'], 'rate'));
    $defRate  = $rates ? array_sum($rates) / count($rates) : 4.0;
    $pageSecs = $PROG['page_n'] >= 3 ? $PROG['page_sum'] / $PROG['page_n'] : 4.0;
    $total = 0.0; $rem = 0.0; $approx = false;
    foreach ($PROG['steps'] as $st) {
        if ($st['unit'] === 'éléments') {
            $rate = $st['rate'] ?: $defRate;
            $w    = $st['total'] / $rate;
            $r    = $st['finished'] ? 0 : max(0, $st['total'] - $st['done']) / $rate;
        } else {
            $pages = $st['total'] ?? 20;
            $w     = $pages * $pageSecs;
            $r     = $st['finished'] ? 0 : max(0, $pages - (int)$st['done']) * $pageSecs;
            if (!$st['finished']) $approx = true;   // dépend du nombre de nouveautés à importer
        }
        $total += $w; $rem += $r;
    }
    return ['eta' => (int)round($rem), 'pct' => $total > 0 ? round(100 * (1 - $rem / $total), 1) : 0.0, 'approx' => $approx];
}

function prog_write(bool $running, ?bool $finished = null): void {
    global $PROG, $PERSIST;
    $PROG['last_write'] = microtime(true);
    if (!$PERSIST) return;
    $est = prog_estimate();
    $cur = $PROG['cur'] ? ($PROG['steps'][$PROG['cur']] ?? null) : null;
    $data = [
        'running' => $running, 'finished' => (bool)$finished, 'pid' => (int)(getenv('NT_SUP_PID') ?: getmypid()), 'restarts' => (int)getenv('NT_RESTARTS'),
        'started_at' => $PROG['started'], 'updated_at' => time(),
        'step_index' => $cur['index'] ?? 0, 'step_count' => count($PROG['steps']), 'step_label' => $cur['label'] ?? '',
        'step_done' => $cur['done'] ?? null, 'step_total' => $cur['total'] ?? null, 'step_unit' => $cur['unit'] ?? '',
        'eta_seconds' => $finished ? 0 : $est['eta'], 'eta_approx' => $finished ? false : $est['approx'],
        'pct' => $finished ? 100.0 : min(99.9, $est['pct']),
    ];
    if ($finished) $data['finished_at'] = time();
    $tmp = STATUS_FILE . '.tmp';
    if (@file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE)) !== false) @rename($tmp, STATUS_FILE);
}

function prog_shutdown(): void {
    global $PROG, $opt;
    $all = $PROG['steps'] && !$opt['limit'] && !array_filter($PROG['steps'], fn($st) => !$st['finished']);
    prog_write(false, $all);
    if (!$opt['child']) @unlink(PID_FILE);
}

/** Rafraîchit tous les films ou séries de la BDD (curseur = dernier id traité). */
function step_refresh(string $key, string $label, string $table, string $idCol, callable $fn): void {
    global $STATE, $opt, $PERSIST;
    $cursor = (int)($STATE['steps'][$key]['cursor'] ?? 0);
    $st     = $STATE['steps'][$key]['stats'] ?? new_stats();

    $total = (int)db_fetch_one("SELECT COUNT(*) AS c FROM {$table} WHERE {$idCol} > ?", [$cursor])['c'];
    if ($opt['limit']) $total = min($total, $opt['limit']);
    say("▶ {$label} : {$total} à traiter" . ($cursor ? " (reprise après #{$cursor})" : ''));

    $t0 = microtime(true); $n = 0;
    $base = prog_begin($key);
    while (true) {
        $rows = db_fetch_all("SELECT {$idCol} AS cid, tmdb_id FROM {$table} WHERE {$idCol} > ? ORDER BY {$idCol} LIMIT 200", [$cursor]);
        if (!$rows) break;
        foreach ($rows as $row) {
            check_deadline();
            if ($opt['limit'] && $n >= $opt['limit']) break 2;

            try { $res = call_item(function () use ($fn, $row, &$st) { return $fn((int)$row['tmdb_id'], $st); }, "{$label} #{$row['tmdb_id']}"); }
            catch (TmdbFatal $e) { save_state(); say('✗ ' . $e->getMessage()); exit(1); }
            $st[$res === 'new' ? 'new' : $res]++;
            track_failure($res === 'error');

            $cursor = (int)$row['cid'];
            $n++;
            prog_item($key, $base + $n, $n, $t0);
            if ($n % SAVE_EVERY === 0) { $STATE['steps'][$key] = ['done' => false, 'cursor' => $cursor, 'stats' => $st]; save_state(); }
            if ($n % 200 === 0) {
                $rate = $n / max(1, microtime(true) - $t0);
                say(sprintf('  %s %d/%d (%d%%) — %.1f/s — reste ~%s — %s', $label, $n, $total, 100 * $n / max(1, $total), $rate, fmt_duration(($total - $n) / max(0.01, $rate)), stats_line($st)));
                db_alive();
            }
        }
    }
    $STATE['steps'][$key] = ['done' => !$opt['limit'], 'cursor' => $cursor, 'stats' => $st];
    save_state();
    prog_end($key);
    say("✔ {$label} terminé en " . fmt_duration(microtime(true) - $t0) . " — {$n} traités — " . stats_line($st));
}

/** Import Provider (Discover FR) : n'importe que ce qui manque, rafraîchit les providers des autres si besoin. */
function step_provider(string $key, int $pid, string $type): void {
    global $STATE, $opt;
    $isTv   = $type === 'tv';
    $table  = $isTv ? 'series' : 'movies';
    $label  = PROVIDERS[$pid] . ($isTv ? ' — séries' : ' — films');
    $page   = (int)($STATE['steps'][$key]['cursor'] ?? 1) ?: 1;
    $st     = $STATE['steps'][$key]['stats'] ?? new_stats();
    $started = $STATE['db_started'];

    say("▶ Import Provider {$label}" . ($page > 1 ? " (reprise page {$page})" : ''));
    $t0 = microtime(true); $totalPages = 1; $n = 0;
    prog_begin($key);
    $pageT = microtime(true);

    while ($page <= $totalPages) {
        check_deadline();
        $r = tmdb_get("/discover/{$type}", ['with_watch_providers' => $pid, 'watch_region' => 'FR', 'sort_by' => 'popularity.desc', 'page' => $page]);
        if (!$r['json']) {
            save_state();
            throw new RuntimeException("Discover page {$page} : échec ({$r['status']}) — TMDB indisponible ?");
        }
        $totalPages = min((int)($r['json']['total_pages'] ?? 1), 500);   // plafond TMDB
        if ($opt['limit']) $totalPages = min($totalPages, max(1, (int)ceil($opt['limit'] / 20)));
        $pageNew = 0;

        foreach ($r['json']['results'] ?? [] as $item) {
            $id = (int)($item['id'] ?? 0);
            if (!$id) continue;
            if ($opt['limit'] && $n >= $opt['limit']) break;
            $n++;

            try {
                $res = call_item(function () use ($table, $started, $id, $isTv, $type, &$st) {
                    $row = db_fetch_one(
                        "SELECT (providers_updated_at IS NULL OR providers_updated_at < ?) AS stale, " . ($isTv ? '0' : MOVIE_LIGHT_SQL) . " AS light FROM {$table} WHERE tmdb_id = ?",
                        [$started, $id]
                    );
                    // Fiche légère (saga, similaires) = contenu pas encore importé pour de bon
                    if (!$row || $row['light']) return $isTv ? process_series($id, $st) : process_movie($id, $st);
                    if ($row['stale'])     { $r = refresh_providers_only($type, $id); return $r === 'ok' ? 'prov_only' : $r; }
                    return 'skipped';
                }, "{$label} #{$id}");
            } catch (TmdbFatal $e) { save_state(); say('✗ ' . $e->getMessage()); exit(1); }
            $st[$res]++;
            track_failure($res === 'error');
            prog_tick();
            if ($res === 'new') { $pageNew++; say('    + ' . ($item['title'] ?? $item['name'] ?? "#{$id}")); }
        }

        say(sprintf('  %s page %d/%d — %d nouveau(x) — %s', $label, $page, $totalPages, $pageNew, stats_line($st)));
        $page++;
        prog_page($key, $page - 1, $totalPages, microtime(true) - $pageT);
        $pageT = microtime(true);
        $STATE['steps'][$key] = ['done' => false, 'cursor' => $page, 'stats' => $st];
        save_state();
        if ($opt['limit'] && $n >= $opt['limit']) break;
    }
    $STATE['steps'][$key] = ['done' => !$opt['limit'], 'cursor' => $page, 'stats' => $st];
    save_state();
    prog_end($key);
    say("✔ Import Provider {$label} terminé en " . fmt_duration(microtime(true) - $t0) . ' — ' . stats_line($st));
}

// ── DRY-RUN : estimation seulement ───────────────────────────────────────────
if ($opt['dry']) {
    $m = (int)db_fetch_one('SELECT COUNT(*) AS c FROM movies')['c'];
    $s = (int)db_fetch_one('SELECT COUNT(*) AS c FROM series')['c'];
    say("Films en BDD : {$m} — Séries en BDD : {$s}");
    say(sprintf('Étapes 1-2 (≈ 1 requête + écritures / contenu) : ~%s', fmt_duration(($m + $s) * 0.4)));
    $maxNew = 0;
    foreach (PROVIDERS as $pid => $name) {
        foreach (['tv' => 'séries', 'movie' => 'films'] as $type => $lbl) {
            $r = tmdb_get("/discover/{$type}", ['with_watch_providers' => $pid, 'watch_region' => 'FR', 'sort_by' => 'popularity.desc', 'page' => 1]);
            $tot = (int)($r['json']['total_results'] ?? 0); $pg = min((int)($r['json']['total_pages'] ?? 0), 500);
            say(sprintf('  %-11s %-7s : %5d résultats TMDB FR (%d pages%s)', $name, $lbl, $tot, $pg, $pg === 500 ? ', plafonné à 10 000' : ''));
            $maxNew += min($tot, 10000);
        }
    }
    say(sprintf('Étape 3 : au pire %d contenus à importer (pire cas ~%s ; bien moins en pratique, car la plupart sont déjà en BDD).', $maxNew, fmt_duration($maxNew * 1.2)));
    exit(0);
}

// ── Lancement ────────────────────────────────────────────────────────────────
if ($opt['reset'] && is_file(STATE_FILE)) { unlink(STATE_FILE); say('Progression effacée (--reset).'); }

db_session_init();
$STATE = $PERSIST ? load_state() : [];
if (empty($STATE['db_started'])) {
    $STATE = ['started_at' => date('Y-m-d H:i:s'), 'db_started' => db_fetch_one('SELECT NOW() AS n')['n'], 'steps' => []];
} else {
    say('↻ Reprise de la progression du ' . ($STATE['started_at'] ?? '?'));
}
register_shutdown_function('save_state');

$plan = [];
if ($opt['only'] !== 'providers') {
    $plan[] = ['movies', 'Films',   fn() => step_refresh('movies', 'Films',   'movies', 'tmdb_id', 'process_movie')];
    $plan[] = ['series', 'Séries',  fn() => step_refresh('series', 'Séries',  'series', 'id',      'process_series')];
}
if ($opt['only'] !== 'refresh') {
    foreach (PROVIDERS as $pid => $name) {
        $plan[] = ["p:{$pid}:tv",    "{$name} séries", fn() => step_provider("p:{$pid}:tv",    $pid, 'tv')];
        $plan[] = ["p:{$pid}:movie", "{$name} films",  fn() => step_provider("p:{$pid}:movie", $pid, 'movie')];
    }
}

try { prog_init($plan); } catch (Throwable $e) { say('⚠ Avancement indisponible : ' . $e->getMessage()); }
register_shutdown_function('prog_shutdown');

say('═══ Début — ' . count($plan) . ' étape(s)' . ($opt['limit'] ? " (ESSAI : {$opt['limit']} éléments max/étape, progression non mémorisée)" : '') . ' ═══');
$tAll = microtime(true);
try {
    foreach ($plan as [$key, $label, $run]) {
        if (!empty($STATE['steps'][$key]['done'])) { say("⏭ {$label} : déjà terminé"); continue; }
        $run();
    }
} catch (TmdbFatal $e) {
    save_state();
    say('✗ ' . $e->getMessage());
    exit(1);
} catch (Throwable $e) {
    save_state();
    say('✗ Arrêt sur erreur : ' . $e->getMessage() . ' — ' . ($opt['child'] ? 'le superviseur relance.' : 'relancer la même commande pour reprendre.'));
    exit(2);
}

say('═══ TERMINÉ en ' . fmt_duration(microtime(true) - $tAll) . ' ═══');
foreach ($STATE['steps'] as $k => $s) say(sprintf('  %-12s %s', $k, stats_line($s['stats'] ?? [])));
if ($PERSIST) say('Pour tout refaire depuis zéro : php TEMP/nuit_tmdb.php --reset');
if (!$opt['child']) @unlink(PID_FILE);
