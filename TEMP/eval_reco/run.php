<?php
/**
 * TEMP/eval_reco/run.php — Résonances du Séquenceur pour chaque profil fictif, comparées à deux références
 * naïves, et notées d'après le goût caché. COPIE LOCALE UNIQUEMENT (lit les profils créés par personas.php).
 *
 * Usage : php TEMP/eval_reco/run.php --out=<dossier>   → <out>/results.json + tableau à l'écran
 */
if (php_sapi_name() !== 'cli') exit("CLI uniquement.\n");
require_once __DIR__ . '/../../config/settings.php';
require_once __DIR__ . '/../../functions/core_db.php';
require_once __DIR__ . '/../../functions/recommendation_logic.php';
require_once __DIR__ . '/../../functions/ratings_logic.php';
require_once __DIR__ . '/lib.php';

$out = getopt('', ['out:'])['out'] ?? exit("--out=<dossier> requis\n");
if (DB_NAME !== 'adnmovie_eval') exit("Refus : pas la copie d'évaluation.\n");
$pool  = reco_pool_index();
$truth = json_decode(file_get_contents("$out/truth.json"), true);
$N = RECO_LIMIT;   // 6 cartes, comme sur le site

// Référence « top qualité » : les mieux notés de TMDB parmi les titres connus (même liste pour tous)
$topQuality = ['movie' => [], 'tv' => []];
foreach ($pool as $k => $c) if ((int)($c['tmdb_votes'] ?? 0) >= 2000) $topQuality[$c['type']][$k] = (float)$c['tmdb_avg'];
foreach ($topQuality as &$t) arsort($t);
unset($t);

mt_srand(42);
$results = [];
foreach ($truth as $uid => $tr) {
    $p = $tr['persona'];
    $seen = [];
    foreach (db_fetch_all('SELECT movie_id FROM ratings WHERE user_id = ?', [$uid]) as $r) $seen['movie:' . $r['movie_id']] = true;
    foreach (db_fetch_all('SELECT series_id FROM series_ratings WHERE user_id = ?', [$uid]) as $r) $seen['tv:' . $r['series_id']] = true;
    db_execute('DELETE FROM recommendation_feedback WHERE user_id = ?', [$uid]);

    foreach (['movie', 'tv'] as $type) {
        $algo = _reco_select($uid, $type, $N);
        $algoKeys = array_map(fn($r) => $type === 'movie' ? 'movie:' . $r['id'] : eval_tv_key($pool, $r['id']), $algo);
        $flags = array_map(fn($r) => $r['is_exploration'] ? 'exploration' : (!empty($r['is_serie_b']) ? 'série B' : ''), $algo);
        $qual = array_slice(array_keys(array_diff_key($topQuality[$type], $seen)), 0, $N);
        $pop = array_keys(array_filter($pool, fn($c) => $c['type'] === $type && (int)($c['tmdb_votes'] ?? 0) >= 1000 && !isset($seen[$c['key']])));
        shuffle($pop);
        $rand = array_slice($pop, 0, $N);
        $results[$uid][$type] = [
            'sequenceur' => eval_score_list($algoKeys, $tr, $seen, $type, $pool) + ['flags' => $flags],
            'top_qualite' => eval_score_list($qual, $tr, $seen, $type, $pool),
            'hasard_connu' => eval_score_list($rand, $tr, $seen, $type, $pool),
        ];
    }
    $results[$uid]['name'] = $p['name'];
}
file_put_contents("$out/results.json", json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

foreach (['movie' => 'FILMS', 'tv' => 'SÉRIES'] as $type => $label) {
    echo "\n── $label : utilité cachée moyenne des $N recos (z ; centile ; dans son top 50) ──\n";
    printf("%-24s %-22s %-22s %-22s\n", 'Profil', 'Séquenceur', 'Top qualité TMDB', 'Hasard (titres connus)');
    $agg = [];
    foreach ($results as $uid => $r) {
        $cells = [];
        foreach (['sequenceur', 'top_qualite', 'hasard_connu'] as $m) {
            $s = $r[$type][$m];
            $cells[] = $s['n'] ? sprintf('%+.2f ; %4.1f ; %d/%d', $s['z'], $s['pct'], $s['hits'], $s['n']) : '—';
            if ($s['n']) { $agg[$m]['z'][] = $s['z']; $agg[$m]['pct'][] = $s['pct']; $agg[$m]['hits'][] = $s['hits']; }
        }
        printf("%-24s %-22s %-22s %-22s\n", mb_substr($r['name'], 0, 24), ...$cells);
    }
    $cells = [];
    foreach (['sequenceur', 'top_qualite', 'hasard_connu'] as $m) {
        $a = $agg[$m] ?? null;
        $cells[] = $a ? sprintf('%+.2f ; %4.1f ; %.1f', array_sum($a['z']) / count($a['z']), array_sum($a['pct']) / count($a['pct']), array_sum($a['hits']) / count($a['hits'])) : '—';
    }
    printf("%-24s %-22s %-22s %-22s\n", 'MOYENNE', ...$cells);
}

function eval_tv_key(array $pool, int $tmdbId): string {
    static $map = null;
    if ($map === null) { $map = []; foreach ($pool as $k => $c) if ($c['type'] === 'tv') $map[$c['id']] = $k; }
    return $map[$tmdbId] ?? 'tv:?';
}
