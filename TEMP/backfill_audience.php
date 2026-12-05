<?php
/**
 * TEMP/backfill_audience.php — Remplit l'audience TMDB (note, nombre de votes, date de sortie) des films et
 * séries déjà en base, pour le Séquenceur (qualité, notoriété, films pas encore sortis).
 *
 * Reprend là où il s'est arrêté : ne traite que les lignes sans audience (tmdb_vote_count IS NULL).
 * 1 requête TMDB par contenu, ~12 par seconde (sous la limite TMDB) : ~45 min pour ~33 000 contenus.
 * Ne pas lancer en même temps que TEMP/nuit_tmdb.php (qui remplit aussi ces colonnes, en plus lent).
 *
 * LANCER (depuis la racine du projet, sur la machine qui a config/secrets.php) :
 *   php TEMP/backfill_audience.php                 → films puis séries
 *   php TEMP/backfill_audience.php --limit=200     → essai sur 200 contenus
 * Peut être interrompu (Ctrl+C) et relancé sans risque.
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit("Terminal uniquement.\n"); }

require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/../functions/api_tmdb.php';
require_once __DIR__ . '/../functions/similarity_logic.php';

set_time_limit(0);

// Une seule copie à la fois (verrou tenu tant que le script tourne, libéré même en cas de plantage)
$lock = fopen(__DIR__ . '/backfill_audience.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) exit("Un rattrapage est déjà en cours : rien à faire.\n");
$limit = (int)(getopt('', ['limit:'])['limit'] ?? 0);

if (!sim_has_audience_columns()) {
    exit("Colonnes d'audience absentes : ouvrez une page du site une fois (migration v8), puis relancez.\n");
}
if (!defined('TMDB_API_KEY') || TMDB_API_KEY === '') exit("TMDB_API_KEY manquante dans config/secrets.php.\n");

/** GET TMDB avec pause entre requêtes et nouvelle tentative sur 429 / erreur réseau. */
function tmdb_light(string $path): ?array {
    static $last = 0.0;
    $url = 'https://api.themoviedb.org/3' . $path . '?api_key=' . TMDB_API_KEY;
    foreach ([0, 2, 10, 30] as $retry) {
        if ($retry) sleep($retry);
        $wait = 0.085 - (microtime(true) - $last);          // ~12 requêtes / s
        if ($wait > 0) usleep((int)($wait * 1e6));
        $last = microtime(true);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => 'AdnMovie-Audience/1.0']);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && is_string($body)) return json_decode($body, true) ?: null;
        if ($code === 404) return ['_gone' => true];
        if ($code !== 429 && $code < 500 && $code !== 0) return null;
    }
    return null;
}

$done = 0;
foreach ([['movie', 'movies', 'tmdb_id', '/movie/', 'release_date'], ['tv', 'series', 'tmdb_id', '/tv/', 'first_air_date']] as [$type, $table, $col, $path, $dateField]) {
    $ids = array_column(db_fetch_all("SELECT {$col} FROM {$table} WHERE tmdb_vote_count IS NULL AND {$col} > 0 ORDER BY {$col}"), $col);
    $n = count($ids); $ok = $gone = $err = 0; $t0 = microtime(true);
    echo "\n{$table} : {$n} sans audience.\n";
    foreach ($ids as $k => $id) {
        if ($limit && $done >= $limit) break;
        $d = tmdb_light($path . (int)$id);
        if ($d === null) { $err++; }
        elseif (!empty($d['_gone'])) {
            $gone++;   // supprimé de TMDB : 0 vote → jamais recommandé
            db_execute("UPDATE {$table} SET tmdb_vote_count = 0 WHERE {$col} = ?", [$id]);
        } else {
            tmdb_store_audience($type, (int)$id, isset($d['vote_average']) ? (float)$d['vote_average'] : null,
                                (int)($d['vote_count'] ?? 0), $d[$dateField] ?? null);
            $ok++;
        }
        $done++;
        if (($k + 1) % 250 === 0 || $k + 1 === $n) {
            $rate = ($k + 1) / max(1, microtime(true) - $t0);
            printf("  %d / %d  (%d ok, %d disparus, %d erreurs)  ~%d min restantes\n", $k + 1, $n, $ok, $gone, $err, ($n - $k - 1) / max(1, $rate) / 60);
        }
    }
    printf("%s : %d ok, %d disparus de TMDB, %d erreurs (relancer pour réessayer).\n", $table, $ok, $gone, $err);
}
// Résonances recalculées pour tout le monde à la prochaine visite (le catalogue en cache expire sous 10 min)
if (!$limit) db_execute("UPDATE recommendation_feedback SET is_active = 0 WHERE is_active = 1 AND outcome = 'pending'");
@unlink(sys_get_temp_dir() . '/adnmovie_sim_pool_v2.json');
echo "\nTerminé." . ($limit ? '' : " Les résonances de chacun seront recalculées à sa prochaine visite.") . "\n";
