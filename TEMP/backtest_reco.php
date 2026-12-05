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
 *   Accord   : accord moyen (0..1) des contenus recommandés avec TOUT l'ADN du spécimen (reco_profile_fit).
 *
 * Le radar (ADN) du spécimen est recalculé SANS le film testé (compute_user_dna_stats), pour ne pas tricher.
 *
 * L'ancien moteur (profil moyen) a été retiré du code ; son dernier résultat (05/12/2026) : AUC 0.352, P@6 85 %.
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
foreach ([2.0, 2.5] as $sigma)
foreach ([0.0, 0.27] as $wg)
foreach ([0.0, 1.0, 2.0, 3.0] as $pw) {
    $variants[sprintf('σ=%.1f genres=%s profil^%d', $sigma, $wg > 0 ? 'oui' : 'non', $pw)]
        = ['sigma' => $sigma, 'w_genre' => $wg, 'profile_power' => $pw];
}
$current = sprintf('σ=%.1f genres=%s profil^%d', RECO_DNA_SIGMA, RECO_W_GENRE > 0 ? 'oui' : 'non', RECO_PROFILE_POWER);

// Notes complètes (pour recalculer le radar sans le film testé)
$ratingRows = [];
foreach (db_fetch_all("SELECT user_id, movie_id, scores, rated_at, like_score, prefs FROM ratings WHERE scores IS NOT NULL AND user_id <> 'IA-ORACLE-001'") as $r) {
    $ratingRows[$r['user_id']][(int)$r['movie_id']] = $r;
}
$toProfile = fn(array $stats) => count($stats) >= SIM_MIN_CRITERIA
    ? array_map(fn($st) => ['avg' => $st['avg'], 'var' => $st['var']], $stats) : [];

$res = [];
foreach ($variants as $name => $_) $res[$name] = ['auc' => [], 'p6' => [], 'rec' => 0, 'bad' => 0, 'fit' => []];

foreach ($byUser as $uid => $items) {
    $pairs = [];
    $fullProfile = $toProfile(compute_user_dna_stats(array_values($ratingRows[$uid] ?? [])));
    foreach ($items as $i => $item) {
        $others = $items; unset($others[$i]); $others = array_values($others);
        if ($item['type'] === 'movie' && isset($ratingRows[$uid][$item['id']])) {
            $rows = $ratingRows[$uid]; unset($rows[$item['id']]);
            $profile = $toProfile(compute_user_dna_stats(array_values($rows)));
        } else {
            $profile = $fullProfile;
        }
        $fit = $profile ? (reco_profile_fit($item['dna'], $profile) ?? 1.0) : 1.0;
        foreach ($variants as $name => $opt) {
            $p = reco_predict($item, $others, $opt + ['profile' => $profile]);
            $score = $p['score'] ?? 0.0;
            $pairs[$name][] = [$score, $item['like']];
            if ($score >= RECO_MIN_SCORE) {
                $res[$name]['rec']++;
                $res[$name]['fit'][] = $fit;
                if ($item['like'] < 0) $res[$name]['bad']++;
            }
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
printf("%-30s %6s %6s %11s %7s\n", 'Variante', 'AUC', 'P@6', 'Faux pas', 'Accord');
foreach ($res as $name => $r) {
    printf("%-30s %6s %6s %11s %7s%s\n", $name,
        $r['auc'] ? number_format($avg($r['auc']), 3) : '  —',
        $r['p6']  ? round(100 * $avg($r['p6'])) . '%' : '—',
        $r['rec'] ? round(100 * $r['bad'] / $r['rec']) . "% /{$r['rec']}" : '0 reco',
        $r['fit'] ? number_format($avg($r['fit']), 2) : '—',
        $name === $current ? '   ← réglage actuel' : '');
}
echo "\n(AUC « — » : aucun spécimen n'a à la fois des contenus aimés et détestés.)\n";

// ── Détail d'un spécimen : ses vraies résonances + où tombe un titre donné ────
if ($onlyUser !== null) {
    $uid = $onlyUser;
    $neighbours = reco_neighbours((string)$uid);
    echo "\n── Spécimen {$uid} : " . count($neighbours) . " contenus notés ──\n";
    $g = [];
    foreach ($neighbours as $n) foreach ($n['genres'] as $x) $g[$x] = ($g[$x] ?? 0) + 1;
    arsort($g);
    echo "Genres notés : " . implode(', ', array_map(fn($k, $v) => "{$k}×{$v}", array_keys($g), $g)) . "\n";

    $seen = array_flip(array_column($neighbours, 'key'));
    $cands = array_filter($pool, fn($c) => $c['type'] === 'movie' && !isset($seen[$c['key']]));
    $opt = ['profile' => reco_profile((string)$uid)];
    echo "\nTop 10 films recommandés (score ≥ " . RECO_MIN_SCORE . ", réglages actuels) :\n";
    foreach (reco_rank($cands, $neighbours, 10, $opt) as $c) {
        $a = $c['reco']['anchor'] !== null ? $neighbours[$c['reco']['anchor']]['title'] : '—';
        printf("  %5.2f  accord %.2f  %-40s [%s]  ← %s\n", $c['reco']['score'], $c['reco']['fit'], mb_substr($c['title'], 0, 40), implode('/', $c['genres']), $a);
    }
    echo "\nExploration (invisible pour le spécimen) :\n";
    foreach (reco_explore($cands, $neighbours, 3, [], $opt) as $c) {
        printf("  %5.2f  accord %.2f  %-40s [%s]\n", $c['reco']['score'], $c['reco']['fit'], mb_substr($c['title'], 0, 40), implode('/', $c['genres']));
    }

    if ($titre) {
        echo "\nOù tombe « {$titre} » ?\n";
        foreach ($pool as $c) {
            if (mb_stripos($c['title'], $titre) === false) continue;
            $p = reco_predict($c, $neighbours, $opt);
            printf("  %-40s score=%5.2f (goût %+.2f × proximité %.2f × accord %.2f^%d) %s\n", mb_substr($c['title'], 0, 40),
                $p['score'] ?? 0, $p['taste'] ?? 0, $p['closeness'] ?? 0, $p['fit'] ?? 1, RECO_PROFILE_POWER,
                ($p['score'] ?? 0) >= RECO_MIN_SCORE ? 'RECOMMANDÉ' : 'écarté');
        }
    }
}
