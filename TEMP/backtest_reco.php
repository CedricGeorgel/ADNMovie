<?php
/**
 * TEMP/backtest_reco.php — Le Séquenceur tombe-t-il juste sur les contenus DÉJÀ notés ?  (lecture seule)
 *
 * Pour chaque spécimen et chaque contenu qu'il a noté : on fait comme s'il ne l'avait pas vu
 * (« leave-one-out »), on prédit son appréciation avec les AUTRES contenus notés (goût appris et radar
 * recalculés sans lui), puis on compare à sa vraie note. Rien n'est écrit en base.
 *
 * Mesures RELATIVES à chaque spécimen (sa médiane, ses quartiles) : quelqu'un qui note autour de 4 a
 * des « 3 » décevants ; les comparer à « note > 0 » rendait la mesure trop flatteuse.
 *   AUC méd.  : un contenu noté au-dessus de SA médiane passe-t-il devant un contenu noté en dessous ?
 *   AUC pics  : ses coups de cœur (quart supérieur) passent-ils devant ses ratés (quart inférieur) ?
 *               0.5 = hasard, 1.0 = parfait. C'est la mesure qui compte le plus.
 *   P@6       : parmi les 6 contenus mis en tête, part notée au-dessus de sa médiane.
 *
 * Résultats précédents (05/12/2026) : ancien moteur « profil moyen » AUC 0.352 (mesure « > 0 »).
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
require_once __DIR__ . '/../functions/ratings_logic.php';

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

$pool = reco_pool_index();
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

// ── Mesures relatives ─────────────────────────────────────────────────────────
function quantile(array $v, float $q): float { sort($v); $i = ($q * (count($v) - 1)); $lo = (int)floor($i); return $v[$lo] + ($v[min($lo + 1, count($v) - 1)] - $v[$lo]) * ($i - $lo); }
function auc_split(array $pairs, float $hi, float $lo): ?float {      // [[score, like], ...] : like > hi contre like < lo
    $pos = array_column(array_filter($pairs, fn($p) => $p[1] > $hi), 0);
    $neg = array_column(array_filter($pairs, fn($p) => $p[1] < $lo), 0);
    if (!$pos || !$neg) return null;
    $win = 0.0;
    foreach ($pos as $a) foreach ($neg as $b) $win += $a > $b ? 1 : ($a == $b ? 0.5 : 0);
    return $win / (count($pos) * count($neg));
}
function p_at_rel(array $pairs, float $median, int $n = 6): float {
    usort($pairs, fn($x, $y) => $y[0] <=> $x[0]);
    $top = array_slice($pairs, 0, $n);
    return count(array_filter($top, fn($p) => $p[1] > $median)) / max(1, count($top));
}

// ── Variantes ─────────────────────────────────────────────────────────────────
// « en ligne avant » = moteur déployé juste avant le goût appris (note absolue, radar affiché ^2).
// « actuel » = goût appris + direction + sagas + qualité × notoriété + axe caché « notoriété » + genres 0.15 (comme en production).
$variants = [
    'en ligne avant (absolu, radar^2)'  => ['absolute' => true, 'w_genre' => 0.0, 'profile_power' => 2.0, 'audience' => false],
    'actuel'                            => ['sagas_on' => true,  'audience' => true],
    'actuel sans axe caché (notoriété)' => ['sagas_on' => true,  'audience' => true, 'no_fame_axis' => true],
    'actuel sans genres'                => ['sagas_on' => true,  'audience' => true, 'w_genre' => 0.0],
    'actuel, genres 0.27'               => ['sagas_on' => true,  'audience' => true, 'w_genre' => 0.27],
    'axe caché SANS plafond'            => ['sagas_on' => true,  'audience' => true, 'fame_uncapped' => true],
    'avec exigence de contraste'        => ['sagas_on' => true,  'audience' => true, 'contrast' => true],
    'actuel sans qualité/notoriété'     => ['sagas_on' => true,  'audience' => false],
    'actuel sans sagas'                 => ['sagas_on' => false, 'audience' => true],
    'goût seul (ni sagas ni audience)'  => ['sagas_on' => false, 'audience' => false],
    'actuel, direction 0.15'            => ['sagas_on' => true,  'audience' => true, 'direction_weight' => 0.15],
];
$current = 'actuel';

// Notes complètes (radar recalculé sans le film testé)
$ratingRows = [];
foreach (db_fetch_all("SELECT user_id, movie_id, scores, rated_at, like_score, prefs FROM ratings WHERE scores IS NOT NULL AND user_id <> 'IA-ORACLE-001'") as $r) {
    $ratingRows[$r['user_id']][(int)$r['movie_id']] = $r;
}
$toProfile = fn(array $stats) => count($stats) >= SIM_MIN_CRITERIA
    ? array_map(fn($st) => ['avg' => $st['avg'], 'var' => $st['var'], 'n' => $st['n']], $stats) : [];

$res = [];
foreach ($variants as $name => $_) $res[$name] = ['med' => [], 'pics' => [], 'p6' => []];
$base = [];

foreach ($byUser as $uid => $items) {
    $likes  = array_column($items, 'like');
    $median = quantile($likes, 0.5);
    $q1     = quantile($likes, 0.25);
    $q3     = quantile($likes, 0.75);
    $base[] = count(array_filter($likes, fn($l) => $l > $median)) / count($likes);
    $fullProfile = $toProfile(compute_user_dna_stats(array_values($ratingRows[$uid] ?? [])));

    $pairs = [];
    foreach ($items as $i => $item) {
        $others = $items; unset($others[$i]); $others = array_values($others);
        $relOthers = reco_relative_likes($others);
        if ($item['type'] === 'movie' && isset($ratingRows[$uid][$item['id']])) {
            $rows = $ratingRows[$uid]; unset($rows[$item['id']]);
            $profile = $toProfile(compute_user_dna_stats(array_values($rows)));
        } else {
            $profile = $fullProfile;
        }
        $userOpt = reco_options_from_neighbours($relOthers);   // goût appris SANS le contenu testé
        // Même chose sans le critère caché « notoriété » (pour mesurer ce qu'il apporte)
        $strip    = function (array $x) { unset($x['dna'][RECO_FAME_KEY]); return $x; };
        $relNoFame = array_map($strip, $relOthers);
        $itemNoFame = $strip($item);
        $optNoFame  = reco_options_from_neighbours($relNoFame);
        $optUncap   = reco_options_from_neighbours($relOthers, false);
        $optContr   = reco_options_from_neighbours($relOthers, true, true);
        foreach ($variants as $name => $v) {
            if (!empty($v['absolute'])) {
                $p = reco_predict($item, $others, $v + ['profile' => $profile, 'direction_weight' => 0.0]);
            } else {
                $noFame = !empty($v['no_fame_axis']);
                $o = $noFame ? $optNoFame : (!empty($v['fame_uncapped']) ? $optUncap : (!empty($v['contrast']) ? $optContr : $userOpt));
                if (empty($v['sagas_on'])) $o['sagas'] = [];
                $p = reco_predict($noFame ? $itemNoFame : $item, $noFame ? $relNoFame : $relOthers, $v + $o);
                if ($p && $p['score'] > 0 && $v['audience']) $p['score'] *= reco_audience_factor($item);
            }
            $pairs[$name][] = [$p['score'] ?? 0.0, $item['like']];
        }
    }
    foreach ($pairs as $name => $pp) {
        if (($a = auc_split($pp, $median, $median)) !== null) $res[$name]['med'][] = $a;
        if ($q1 < $q3 && ($a = auc_split($pp, $q3 - 1e-9, $q1 + 1e-9)) !== null) $res[$name]['pics'][] = $a;
        $res[$name]['p6'][] = p_at_rel($pp, $median);
    }
}

$total = array_sum(array_map('count', $byUser));
$avg = fn($a) => $a ? array_sum($a) / count($a) : null;
printf("%d spécimen(s), %d contenus notés. P@6 d'un tirage au hasard : %d %%.\n\n", count($byUser), $total, round(100 * $avg($base)));
uasort($res, fn($x, $y) => ($avg($y['pics']) ?? 0) <=> ($avg($x['pics']) ?? 0));
printf("%-40s %9s %9s %6s\n", 'Variante', 'AUC pics', 'AUC méd.', 'P@6');
foreach ($res as $name => $r) {
    printf("%-40s %9s %9s %6s%s\n", $name,
        $r['pics'] ? number_format($avg($r['pics']), 3) : '—',
        $r['med']  ? number_format($avg($r['med']), 3) : '—',
        $r['p6']   ? round(100 * $avg($r['p6'])) . '%' : '—',
        $name === $current ? '   ← réglage actuel' : '');
}
echo "\n(AUC pics : coups de cœur contre ratés de chaque spécimen ; « — » si ses notes sont toutes identiques.)\n";

// ── Détail d'un spécimen : ses vraies résonances + où tombe un titre donné ────
if ($onlyUser !== null) {
    $uid = (string)$onlyUser;
    $neighbours = reco_neighbours($uid);
    $opt = reco_user_options($uid, $neighbours);
    echo "\n── Spécimen {$uid} : " . count($neighbours) . " contenus notés ──\n";
    $cf = $opt['confidence'];
    printf("Confiance dans le goût appris : %.2f (%d notes, %d « moins aimés » sous sa médiane %s ; exigence de contraste %s)\n",
        $cf['alpha'], $cf['n'], $cf['low'], $cf['median'], RECO_CONTRAST_ENABLED ? 'activée, il en faut ' . RECO_CONTRAST_MIN : 'désactivée');
    echo "Goût appris (importance des critères, 1 = moyenne) et sens :\n";
    if (!$opt['weights']) echo "  rien à apprendre (notes trop peu nombreuses ou trop uniformes) : tous les critères à égalité\n";
    foreach ($opt['weights'] as $c => $w) {
        $r = $opt['taste_model'][$c]['r'] ?? 0;
        printf("  %-14s %4.2f  %s\n", $c, $w, abs($r) < 0.05 ? 'indifférent' : ($r > 0 ? 'plus il y en a, plus il aime' : 'moins il y en a, plus il aime'));
    }

    $seen  = array_flip(array_column($neighbours, 'key'));
    $cands = array_filter($pool, fn($c) => $c['type'] === 'movie' && !isset($seen[$c['key']]));
    $scoredAll = reco_score_candidates($cands, $neighbours, $opt);
    $ranked    = reco_rank_scored($scoredAll, 10, $opt);
    $best   = $ranked[0]['reco']['score'] ?? 0;
    echo "\nTop 10 films recommandés (réglages actuels) :\n";
    foreach ($ranked as $c) {
        printf("  %3d%%  %-40s %4s [%s]  goût %+.2f × proximité %.2f, direction %+.2f, saga %+.2f, audience %.2f (%s votes TMDB)\n",
            reco_match_percent($best > 0 ? $c['reco']['score'] / $best : 0), mb_substr($c['title'], 0, 40), $c['year'] ?? '?',
            implode('/', $c['genres']), $c['reco']['taste'], $c['reco']['closeness'], $c['reco']['direction'], $c['reco']['saga'],
            $c['reco']['audience'] ?? 1, $c['tmdb_votes'] ?? '?');
    }
    $b = reco_pick_serie_b($scoredAll, array_slice($ranked, 0, 4));
    echo "\nSérie B (invisible pour le spécimen) : " . ($b
        ? sprintf("%s %s — résonance brute %.2f, qualité × notoriété %.2f (%s votes TMDB)", $b['title'], $b['year'] ?? '?', $b['reco']['raw'], $b['reco']['audience'], $b['tmdb_votes'] ?? '?')
        : 'aucune ne résonne assez') . "\n";
    $core = reco_explore_core($neighbours, $opt['weights']);
    echo "\nExploration (invisible pour le spécimen) — " . ($core
        ? 'même cœur (' . implode(', ', $core[0]) . '), autre emballage (' . implode(', ', $core[1]) . ') :'
        : sprintf('aucune : cœur pas encore fiable (%d notes, il en faut %d avec des critères nettement tranchés)', count($neighbours), RECO_EXPLORE_MIN_NOTES)) . "\n";
    foreach (reco_explore($cands, $neighbours, 3, array_slice($ranked, 0, 5), $opt + ['min_score' => $best * RECO_EXPLORE_MIN_RATIO]) as $c) {
        printf("  %-40s %4s [%s]  fidélité %.2f × nouveauté %.2f\n", mb_substr($c['title'], 0, 40), $c['year'] ?? '?',
            implode('/', $c['genres']), $c['reco']['score'], $c['novelty']);
    }

    if ($titre) {
        echo "\nOù tombe « {$titre} » ?\n";
        $all = [];
        foreach ($cands as $k => $c) { $p = reco_predict($c, $neighbours, $opt); if ($p) $all[$k] = $p['score']; }
        arsort($all);
        $rankOf = array_flip(array_keys($all));
        foreach ($pool as $k => $c) {
            if (mb_stripos($c['title'], $titre) === false) continue;
            $p = reco_predict($c, $neighbours, $opt);
            printf("  %-40s score %+.2f (goût %+.2f × proximité %.2f, direction %+.2f) — rang %s / %d\n", mb_substr($c['title'], 0, 40),
                $p['score'] ?? 0, $p['taste'] ?? 0, $p['closeness'] ?? 0, $p['direction'] ?? 0,
                isset($rankOf[$k]) ? $rankOf[$k] + 1 : 'déjà noté', count($all));
        }
    }
}
