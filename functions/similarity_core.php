<?php
/**
 * SIMILARITY_CORE.PHP
 * Moteur de similarité « Dans le même genre » — fonctions PURES (aucun accès BDD/réseau),
 * donc testables en CLI sur des données synthétiques (voir TEMP/test_similarity.php).
 *
 * Un contenu est décrit par :
 *   dna        : [criterio => avg_score]            échelle [-10, +10]
 *   samples    : [criterio => sample_size]          (optionnel, confiance statistique)
 *   genres     : [string]                           (noms bruts TMDB, normalisés ici)
 *   people     : string|null                        (réalisateur / créateur)
 *   year       : int|null
 *   votes      : int                                (total_votes, prior de popularité)
 *   collection_id : int|null                        (saga TMDB, >0 si appartient à une saga)
 */

// ── Pondérations du score hybride (somme = 1.0) ──────────────────────────────
const SIM_W_DNA      = 0.52;  // proximité ADN émotionnel (cœur du site)
const SIM_W_GENRE    = 0.27;  // genres communs — avant : totalement ignorés
const SIM_W_PEOPLE   = 0.08;  // même réalisateur / créateur
const SIM_W_ERA      = 0.08;  // même époque
const SIM_W_POPULAR  = 0.05;  // prior de confiance (contenu bien documenté)

const SIM_DNA_SIGMA     = 3.0;   // écart RMS (en points) à partir duquel la proximité ADN chute
const SIM_MIN_CRITERIA  = 4;     // critères communs minimum pour comparer deux ADN
const SIM_MIN_SCORE     = 0.32;  // en dessous : on préfère ne rien proposer
const SIM_CROSS_TYPE    = 0.93;  // léger malus film ↔ série (genres/ADN moins comparables)
const SIM_PER_COLLECTION_CAP = 2; // anti-« 6 Star Wars d'affilée » dans le carrousel générique

/**
 * Normalise une liste de genres (strings, [{name}], JSON string…) en slugs comparables,
 * en réconciliant le vocabulaire TMDB films ↔ séries.
 */
function sim_normalize_genres($raw): array {
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        $raw = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($raw)) return [];

    // Les séries TMDB regroupent des genres (« Action & Adventure »…) : on les éclate
    $expand = [
        'action & adventure' => ['action', 'aventure'],
        'sci-fi & fantasy'   => ['science-fiction', 'fantastique'],
        'war & politics'     => ['guerre'],
        'kids'               => ['familial'],
        'famille'            => ['familial'],
    ];

    $out = [];
    foreach ($raw as $g) {
        $name = is_array($g) ? ($g['name'] ?? '') : $g;
        $name = mb_strtolower(trim((string)$name));
        if ($name === '') continue;
        foreach ($expand[$name] ?? [$name] as $slug) $out[$slug] = true;
    }
    return array_keys($out);
}

/**
 * Similarité de genres : mélange Jaccard (exigeant) et coefficient de recouvrement
 * (tolérant quand un contenu a peu de genres). Retourne [0..1] ; null si l'un n'a aucun genre.
 */
function sim_genre_similarity(array $a, array $b): ?float {
    if (empty($a) || empty($b)) return null;
    $inter = count(array_intersect($a, $b));
    if ($inter === 0) return 0.0;
    $union   = count($a) + count($b) - $inter;
    $jaccard = $inter / $union;
    $overlap = $inter / min(count($a), count($b));
    return 0.5 * $jaccard + 0.5 * $overlap;
}

/**
 * Proximité ADN sur les critères COMMUNS uniquement (avant : un critère manquant comptait 0).
 * Distance RMS passée dans une gaussienne, pondérée par la confiance du candidat.
 * Retourne [0..1] ; null si pas assez de critères communs.
 */
function sim_dna_similarity(array $ref, array $cand, array $candSamples = []): ?float {
    $sumSq = 0.0;
    $n     = 0;
    $confSum = 0.0;
    foreach ($ref as $k => $rv) {
        if (!isset($cand[$k])) continue;
        $d = (float)$rv - (float)$cand[$k];
        $sumSq += $d * $d;
        $n++;
        $s = (float)($candSamples[$k] ?? 3);
        $confSum += $s / ($s + 2.0);   // 1 vote ≈ 0.33, 3 votes = 0.6, 10 votes ≈ 0.83
    }
    if ($n < SIM_MIN_CRITERIA) return null;

    $rms       = sqrt($sumSq / $n);
    $proximity = exp(-($rms * $rms) / (2 * SIM_DNA_SIGMA * SIM_DNA_SIGMA));

    // Un ADN issu d'un seul vote est bruité : on atténue (jusqu'à -35%) sans l'exclure
    $confidence = $confSum / $n;
    return $proximity * (0.65 + 0.35 * $confidence);
}

/** Proximité d'époque : 1 la même année, ~0.37 à 15 ans d'écart, → 0. */
function sim_era_similarity(?int $a, ?int $b): float {
    if (!$a || !$b) return 0.0;
    return exp(-abs($a - $b) / 15.0);
}

/** Prior de popularité : log-saturé, 1.0 à ~40 votes. */
function sim_popularity_prior(int $votes): float {
    return min(1.0, log(1 + max(0, $votes)) / log(41));
}

function sim_normalize_people(?string $p): string {
    $p = mb_strtolower(trim((string)$p));
    return in_array($p, ['', 'inconnu', 'unknown'], true) ? '' : $p;
}

/**
 * Score hybride ref ↔ cand dans [0..1] (+ détail pour le debug).
 * Les composantes indisponibles (pas de genres, pas d'ADN) sont ignorées et le poids
 * est redistribué — un contenu sans genre n'est donc pas mécaniquement pénalisé.
 */
function sim_score(array $ref, array $cand): array {
    $parts = [];   // composante => [valeur, poids]

    $dna = sim_dna_similarity($ref['dna'] ?? [], $cand['dna'] ?? [], $cand['samples'] ?? []);
    if ($dna !== null) $parts['dna'] = [$dna, SIM_W_DNA];

    $genre = sim_genre_similarity($ref['genres'] ?? [], $cand['genres'] ?? []);
    if ($genre !== null) $parts['genre'] = [$genre, SIM_W_GENRE];

    $refPeople  = sim_normalize_people($ref['people']  ?? null);
    $candPeople = sim_normalize_people($cand['people'] ?? null);
    if ($refPeople !== '' && $candPeople !== '') {
        $parts['people'] = [$refPeople === $candPeople ? 1.0 : 0.0, SIM_W_PEOPLE];
    }

    if (!empty($ref['year']) && !empty($cand['year'])) {
        $parts['era'] = [sim_era_similarity((int)$ref['year'], (int)$cand['year']), SIM_W_ERA];
    }

    $parts['popular'] = [sim_popularity_prior((int)($cand['votes'] ?? 0)), SIM_W_POPULAR];

    // Sans ADN comparable, la similarité n'a pas de socle : on s'abstient.
    if (!isset($parts['dna'])) return ['score' => 0.0, 'parts' => $parts];

    $wSum = 0.0; $total = 0.0;
    foreach ($parts as [$value, $weight]) { $total += $value * $weight; $wSum += $weight; }
    $score = $wSum > 0 ? $total / $wSum : 0.0;

    if (($ref['type'] ?? '') !== '' && ($cand['type'] ?? '') !== '' && $ref['type'] !== $cand['type']) {
        $score *= SIM_CROSS_TYPE;
    }
    return ['score' => $score, 'parts' => $parts];
}

/**
 * Classe les candidats et applique : seuil minimum, exclusion de la saga de référence
 * (affichée à part), plafond par saga (diversité).
 *
 * @param array $ref        description du contenu de référence (+ 'collection_id')
 * @param array $candidates liste de candidats (clé 'key' unique, + champs du contrat ci-dessus)
 * @return array candidats triés, enrichis de 'sim_score'
 */
function sim_rank(array $ref, array $candidates, int $limit = 12): array {
    $refCollection = (int)($ref['collection_id'] ?? 0);
    $scored = [];
    foreach ($candidates as $c) {
        $cCollection = (int)($c['collection_id'] ?? 0);
        if ($refCollection > 0 && $cCollection === $refCollection) continue; // montré dans « La saga »
        $r = sim_score($ref, $c);
        if ($r['score'] < SIM_MIN_SCORE) continue;
        $c['sim_score'] = $r['score'];
        $scored[] = $c;
    }
    usort($scored, fn($a, $b) => $b['sim_score'] <=> $a['sim_score']);

    $out = [];
    $perCollection = [];
    foreach ($scored as $c) {
        $cid = (int)($c['collection_id'] ?? 0);
        if ($cid > 0) {
            if (($perCollection[$cid] ?? 0) >= SIM_PER_COLLECTION_CAP) continue;
            $perCollection[$cid] = ($perCollection[$cid] ?? 0) + 1;
        }
        $out[] = $c;
        if (count($out) >= $limit) break;
    }
    return $out;
}

// ─────────────────────────────────────────────────────────────────────────────
// AFFINITÉS UTILISATEUR (recommandations personnalisées)
// ─────────────────────────────────────────────────────────────────────────────
// L'ADN seul voit « l'ambiance » ; il ignore que l'utilisateur a adoré les 3 premiers
// Nolan, qu'il fuit l'horreur, ou qu'il a aimé « Harry Potter 1 » et n'a pas vu la suite.

const AFFINITY_GENRE_MAX  = 0.12;  // ±12 % max sur le score selon l'appétence pour les genres
const AFFINITY_PEOPLE_MAX = 0.10;  // ±10 % max : réalisateur / créateur apprécié ou fui
const AFFINITY_SAGA_MAX   = 0.30;  // +30 % max : suite d'une saga aimée (le plus fort des signaux)

/**
 * Construit le profil d'affinités depuis les notes de l'utilisateur.
 * Chaque note pèse like_score/10 ∈ [-1,+1] ; la moyenne est lissée par un a priori
 * (peu de votes → affinité faible), donc un seul film aimé ne pèse pas comme dix.
 *
 * @param array $rows [['like' => int, 'genres' => mixed, 'people' => ?string,
 *                      'collection_id' => ?int, 'collection_name' => ?string], ...]
 */
function affinity_build(array $rows): array {
    $g = $p = $c = [];       // [clé => [somme, n]]
    $names = [];
    foreach ($rows as $r) {
        $w = max(-10, min(10, (int)$r['like'])) / 10.0;
        foreach (sim_normalize_genres($r['genres'] ?? []) as $slug) {
            $g[$slug][0] = ($g[$slug][0] ?? 0) + $w; $g[$slug][1] = ($g[$slug][1] ?? 0) + 1;
        }
        $pp = sim_normalize_people($r['people'] ?? null);
        if ($pp !== '') {
            $p[$pp][0] = ($p[$pp][0] ?? 0) + $w; $p[$pp][1] = ($p[$pp][1] ?? 0) + 1;
        }
        $cid = (int)($r['collection_id'] ?? 0);
        if ($cid > 0) {
            $c[$cid][0] = ($c[$cid][0] ?? 0) + $w; $c[$cid][1] = ($c[$cid][1] ?? 0) + 1;
            if (!empty($r['collection_name'])) $names[$cid] = $r['collection_name'];
        }
    }
    $shrink = fn(array $m, float $prior) => array_map(fn($x) => $x[0] / ($x[1] + $prior), $m);
    return [
        'genres'      => $shrink($g, 3.0),
        'people'      => $shrink($p, 1.5),
        'collections' => $shrink($c, 0.5),
        'names'       => $names,
    ];
}

/**
 * Bonus/malus multiplicatif pour un candidat (0 = neutre).
 * @return array ['boost' => float, 'saga' => float, 'saga_name' => ?string]
 */
function affinity_boost(array $cand, array $aff): array {
    $clamp = fn(float $v) => max(-1.0, min(1.0, $v));

    $vals = [];
    foreach (sim_normalize_genres($cand['genres'] ?? []) as $slug) {
        if (isset($aff['genres'][$slug])) $vals[] = $aff['genres'][$slug];
    }
    $genre = $vals ? $clamp(array_sum($vals) / count($vals) * 1.5) * AFFINITY_GENRE_MAX : 0.0;

    $people = 0.0;
    $pp = sim_normalize_people($cand['people'] ?? null);
    if ($pp !== '' && isset($aff['people'][$pp])) {
        $people = $clamp($aff['people'][$pp] * 1.5) * AFFINITY_PEOPLE_MAX;
    }

    $saga = 0.0; $sagaName = null;
    $cid = (int)($cand['collection_id'] ?? 0);
    if ($cid > 0 && isset($aff['collections'][$cid])) {
        $saga = $clamp($aff['collections'][$cid] * 1.5) * AFFINITY_SAGA_MAX;
        $sagaName = $aff['names'][$cid] ?? null;
    }

    return ['boost' => $genre + $people + $saga, 'saga' => $saga, 'saga_name' => $sagaName];
}
