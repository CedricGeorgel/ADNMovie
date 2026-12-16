<?php
/**
 * TEMP/eval_reco/lib.php — Fonctions communes de l'évaluation du Séquenceur (profils fictifs).
 * Le « goût caché » d'un profil donne une utilité à chaque contenu ; on la standardise (z) sur les
 * contenus qu'il pourrait raisonnablement voir (assez de votes TMDB).
 */

/** Acteurs principaux de chaque film : [tmdb_id => [nom, ...]] (5 premiers). */
function eval_load_cast(): array {
    $out = [];
    foreach (db_fetch_all("SELECT tmdb_id, cast_data FROM movies WHERE cast_data IS NOT NULL AND cast_data <> ''") as $r) {
        $c = json_decode((string)$r['cast_data'], true);
        if (is_array($c)) $out[(int)$r['tmdb_id']] = array_slice(array_column($c, 'name'), 0, 5);
    }
    return $out;
}

/** Utilité brute d'un contenu pour un profil (goût caché). */
function eval_utility(array $item, array $p, array $cast): float {
    $u = 0.0;
    $g = 0.0;
    foreach ($item['genres'] ?? [] as $genre) $g += $p['genres'][$genre] ?? 0.0;
    $u += max(-3.0, min(3.0, $g));
    foreach ($p['dna'] ?? [] as $c => [$target, $w]) {
        if (isset($item['dna'][$c])) $u += $w * (1 - abs((float)$item['dna'][$c] - $target) / 10);
    }
    $votes = (int)($item['tmdb_votes'] ?? 0);
    $u += ($p['pop'] ?? 0) * (log10($votes + 1) - 3);
    if (isset($item['tmdb_avg']) && $item['tmdb_avg'] > 0) $u += ($p['quality'] ?? 0) * ((float)$item['tmdb_avg'] - 6.8);
    if (!empty($p['era']) && !empty($item['year'])) {
        [$y, $w] = $p['era'];
        $before = $y < 0;
        $y = abs($y);
        $u += ($before ? $item['year'] <= $y : $item['year'] >= $y) ? $w : -0.3 * $w;
    }
    foreach ($p['people'] ?? [] as $name => $w) {
        if (!empty($item['people']) && mb_stripos($item['people'], $name) !== false) $u += $w;
    }
    if ($item['type'] === 'movie') {
        foreach ($p['actors'] ?? [] as $name => $w) {
            if (in_array($name, $cast[$item['id']] ?? [], true)) $u += $w;
        }
    }
    return $u;
}

/** Utilités standardisées : ['movie' => [key => z], 'tv' => [key => z]]. */
function eval_utilities(array $pool, array $p, array $cast): array {
    $raw = ['movie' => [], 'tv' => []];
    foreach ($pool as $k => $item) $raw[$item['type']][$k] = eval_utility($item, $p, $cast);
    $out = [];
    foreach ($raw as $type => $us) {
        $ref = [];
        foreach ($us as $k => $u) if ((int)($pool[$k]['tmdb_votes'] ?? 0) >= max(30, $p['min_votes'])) $ref[] = $u;
        if (count($ref) < 10) $ref = array_values($us);
        $mean = array_sum($ref) / count($ref);
        $sd = sqrt(array_sum(array_map(fn($u) => ($u - $mean) ** 2, $ref)) / count($ref)) ?: 1.0;
        foreach ($us as $k => $u) $out[$type][$k] = round(($u - $mean) / $sd, 4);
    }
    return $out;
}

/** Clés du pool du type du profil, triées par utilité décroissante (parmi les contenus assez connus). */
function eval_rank_pool(array $pool, array $p, array $cast): array {
    $type = $p['type'] ?? 'movie';
    $u = [];
    foreach ($pool as $k => $item) {
        if ($item['type'] !== $type || (int)($item['tmdb_votes'] ?? 0) < max(30, $p['min_votes'])) continue;
        $u[$k] = eval_utility($item, $p, $cast);
    }
    arsort($u);
    return array_keys($u);
}

/** Tirage pondéré sans remise. */
function eval_weighted_sample(array $weights, int $n): array {
    $out = [];
    for ($i = 0; $i < $n && $weights; $i++) {
        $total = array_sum($weights);
        $r = mt_rand() / mt_getrandmax() * $total;
        foreach ($weights as $k => $w) {
            $r -= $w;
            if ($r <= 0) { $out[] = $k; unset($weights[$k]); break; }
        }
    }
    return $out;
}

/** Loi normale centrée réduite (Box-Muller). */
function eval_gauss(): float {
    $u1 = max(1e-9, mt_rand() / mt_getrandmax());
    $u2 = mt_rand() / mt_getrandmax();
    return sqrt(-2 * log($u1)) * cos(2 * M_PI * $u2);
}

/**
 * Note une liste de recos d'après le goût caché d'un profil.
 * Contenus de référence : ceux du type demandé, non notés par le profil, assez connus (min_votes).
 * @return array{n:int, z:float, pct:float, hits:int, items:array}
 *   z    : utilité moyenne (0 = contenu moyen, 1 = un écart-type au-dessus)
 *   pct  : rang centile moyen (100 = le meilleur contenu possible pour lui)
 *   hits : nombre de recos parmi SES 50 meilleurs contenus non vus
 */
function eval_score_list(array $keys, array $truth, array $seenKeys, string $type, array $pool): array {
    $p = $truth['persona'];
    $ref = [];
    foreach ($truth['z'][$type] as $k => $z) {
        if (isset($seenKeys[$k]) || (int)($pool[$k]['tmdb_votes'] ?? 0) < max(30, $p['min_votes'])) continue;
        $ref[$k] = $z;
    }
    arsort($ref);
    $sorted = array_values($ref);
    $top50 = array_flip(array_slice(array_keys($ref), 0, 50));
    $n = count($sorted);
    $items = [];
    foreach ($keys as $k) {
        $z = $truth['z'][$type][$k] ?? null;
        if ($z === null) continue;
        $below = 0;   // part des contenus de référence moins bons
        $lo = 0; $hi = $n;
        while ($lo < $hi) { $mid = intdiv($lo + $hi, 2); if ($sorted[$mid] > $z) $lo = $mid + 1; else $hi = $mid; }
        $pct = $n ? 100 * (1 - $lo / $n) : 0;
        $items[] = ['key' => $k, 'title' => $pool[$k]['title'], 'year' => $pool[$k]['year'], 'z' => $z, 'pct' => round($pct, 1), 'top50' => isset($top50[$k])];
    }
    $m = count($items);
    return [
        'n'    => $m,
        'z'    => $m ? round(array_sum(array_column($items, 'z')) / $m, 2) : null,
        'pct'  => $m ? round(array_sum(array_column($items, 'pct')) / $m, 1) : null,
        'hits' => count(array_filter($items, fn($i) => $i['top50'])),
        'items' => $items,
        'ideal' => array_map(fn($k) => ['title' => $pool[$k]['title'], 'year' => $pool[$k]['year'], 'z' => $ref[$k]], array_slice(array_keys($ref), 0, 10)),
    ];
}
