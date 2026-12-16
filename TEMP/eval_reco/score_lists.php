<?php
/**
 * TEMP/eval_reco/score_lists.php — Note des listes de recos externes (Claude, Gemini…) avec le goût caché
 * des profils fictifs, et les compare au Séquenceur. COPIE LOCALE UNIQUEMENT.
 *
 * Usage : php TEMP/eval_reco/score_lists.php --out=<dossier> --list=<fichier.json> --name=Gemini
 * Le fichier : {"EVAL-PERSONA-01": {"movie": ["Titre (année)", ...], "tv": [...]}, ...}
 * Un titre absent du catalogue est signalé et ignoré (le Séquenceur, lui, ne peut proposer que le catalogue).
 */
if (php_sapi_name() !== 'cli') exit("CLI uniquement.\n");
require_once __DIR__ . '/../../config/settings.php';
require_once __DIR__ . '/../../functions/core_db.php';
require_once __DIR__ . '/../../functions/recommendation_logic.php';
require_once __DIR__ . '/lib.php';

$o = getopt('', ['out:', 'list:', 'name:']);
$out = $o['out'] ?? exit("--out requis\n");
$name = $o['name'] ?? 'Liste';
if (DB_NAME !== 'adnmovie_eval') exit("Refus : pas la copie d'évaluation.\n");
$pool    = reco_pool_index();
$truth   = json_decode(file_get_contents("$out/truth.json"), true);
$results = json_decode(file_get_contents("$out/results.json"), true);
$lists   = json_decode(file_get_contents($o['list'] ?? exit("--list requis\n")), true) ?: exit("JSON illisible\n");

$norm = function (string $s): string {
    $s = mb_strtolower(trim($s));
    $s = strtr($s, ['œ' => 'oe', 'æ' => 'ae', '’' => "'", '‎' => '']);
    $s = strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','å'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
                    'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ñ'=>'n','ó'=>'o','ò'=>'o','ô'=>'o','ö'=>'o','õ'=>'o','ø'=>'o',
                    'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ý'=>'y','ÿ'=>'y','ō'=>'o','ū'=>'u']);
    return preg_replace('/[^a-z0-9]+/', '', $s);
};
$index = [];
foreach ($pool as $k => $c) $index[$c['type']][$norm($c['title'])][] = $k;

$scored = [];
foreach ($lists as $uid => $byType) {
    if (!isset($truth[$uid])) { echo "Profil inconnu : $uid\n"; continue; }
    $seen = [];
    foreach (db_fetch_all('SELECT movie_id FROM ratings WHERE user_id = ?', [$uid]) as $r) $seen['movie:' . $r['movie_id']] = true;
    foreach (db_fetch_all('SELECT series_id FROM series_ratings WHERE user_id = ?', [$uid]) as $r) $seen['tv:' . $r['series_id']] = true;
    foreach ($byType as $type => $titles) {
        $keys = [];
        foreach ($titles as $t) {
            $year = preg_match('/\((\d{4})\)\s*$/', $t, $m) ? (int)$m[1] : null;
            $title = trim(preg_replace('/\(\d{4}\)\s*$/', '', $t));
            $cands = $index[$type][$norm($title)] ?? [];
            if ($year) {
                $exact = array_values(array_filter($cands, fn($k) => abs((int)$pool[$k]['year'] - $year) <= 1));
                if ($exact) $cands = $exact;
            }
            usort($cands, fn($a, $b) => (int)($pool[$b]['tmdb_votes'] ?? 0) <=> (int)($pool[$a]['tmdb_votes'] ?? 0));
            if (!$cands) { echo "  [$uid] introuvable : $t\n"; continue; }
            if (isset($seen[$cands[0]])) { echo "  [$uid] déjà noté par le profil (ignoré) : $t\n"; continue; }
            $keys[] = $cands[0];
        }
        $scored[$uid][$type] = eval_score_list($keys, $truth[$uid], $seen, $type, $pool);
    }
}
file_put_contents("$out/scored_" . preg_replace('/\W+/', '_', mb_strtolower($name)) . ".json", json_encode($scored, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

foreach (['movie' => 'FILMS', 'tv' => 'SÉRIES'] as $type => $label) {
    $rows = array_filter($scored, fn($s) => isset($s[$type]) && $s[$type]['n']);
    if (!$rows) continue;
    echo "\n── $label : z ; centile ; dans son top 50 ──\n";
    printf("%-24s %-22s %-22s\n", 'Profil', $name, 'Séquenceur');
    $a = $b = [];
    foreach ($rows as $uid => $s) {
        $x = $s[$type]; $y = $results[$uid][$type]['sequenceur'];
        printf("%-24s %-22s %-22s\n", mb_substr($results[$uid]['name'], 0, 24),
            sprintf('%+.2f ; %4.1f ; %d/%d', $x['z'], $x['pct'], $x['hits'], $x['n']),
            sprintf('%+.2f ; %4.1f ; %d/%d', $y['z'], $y['pct'], $y['hits'], $y['n']));
        $a[] = [$x['z'], $x['pct'], $x['hits']]; $b[] = [$y['z'], $y['pct'], $y['hits']];
    }
    $m = fn($arr, $i) => array_sum(array_column($arr, $i)) / count($arr);
    printf("%-24s %-22s %-22s\n", 'MOYENNE', sprintf('%+.2f ; %4.1f ; %.1f', $m($a, 0), $m($a, 1), $m($a, 2)), sprintf('%+.2f ; %4.1f ; %.1f', $m($b, 0), $m($b, 1), $m($b, 2)));
}
