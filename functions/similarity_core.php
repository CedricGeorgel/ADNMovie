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
function sim_dna_similarity(array $ref, array $cand, array $candSamples = [], float $sigma = SIM_DNA_SIGMA): ?float {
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
    $proximity = exp(-($rms * $rms) / (2 * $sigma * $sigma));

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
// RECOMMANDATIONS PERSONNELLES — « voisins notés »
// ─────────────────────────────────────────────────────────────────────────────
// Un contenu est recommandé s'il remplit DEUX conditions :
//   1. il ressemble (ADN complet + réalisateur) à des contenus que le spécimen a notés ET aimés ;
//   2. il est en accord avec TOUT l'ADN du spécimen (son radar), pas seulement avec un film isolé :
//      avoir aimé un Ghibli ne doit pas transformer les résonances en catalogue d'animation.
// Les genres (« étiquettes ») ne comptent pas dans la ressemblance : la promesse du site est l'ADN.
// Avant, on comparait le contenu au profil moyen critère par critère avec un écart plafonné : un film
// opposé sur le malaise ne perdait qu'1/8 du score (Shrek chez un fan d'horreur). Ici l'écart est
// mesuré sur le vecteur complet.

const RECO_W_DNA       = 0.65;  // proximité ADN (vecteur complet)
const RECO_W_GENRE     = 0.0;   // genres : hors calcul (promesse « pas d'étiquettes ») ; testé à 0.27 dans le backtest
const RECO_W_PEOPLE    = 0.08;  // même réalisateur / créateur
const RECO_K           = 8;     // nombre de voisins notés consultés
const RECO_CLOSE_N     = 3;     // il faut plusieurs voisins proches, pas une coïncidence isolée
const RECO_MIN_SCORE   = 0.20;  // en dessous : pas recommandé (mieux vaut moins de cartes que des cartes fausses)
const RECO_CROSS_TYPE  = 0.85;  // un film comparé à une série notée compte un peu moins
const RECO_DNA_SIGMA   = 2.0;   // plus exigeant que « Dans le même genre » (3.0) : il faut vraiment ressembler.
                                // Backtest du 05/12/2026 (9 spécimens, 188 notes) : meilleure AUC (0.707 ;
                                // ancien moteur 0.352), P@6 94 %, 3 % de faux pas — voir TEMP/backtest_reco.php
const RECO_SHARPNESS   = 4;     // poids d'un voisin = proximité^4 : les plus proches décident du goût
const RECO_PROFILE_SPREAD = 2.0; // tolérance minimale (points) autour de chaque moyenne du radar
const RECO_PROFILE_POWER  = 2.0; // score final = ressemblance × accord_profil^POWER (2 : un Ghibli isolé ne suffit pas)

/**
 * Accord d'un contenu avec TOUT l'ADN du spécimen (radar : moyenne + variance par critère) dans [0..1].
 * Écart de chaque critère rapporté à la dispersion du spécimen (goûts larges = plus tolérant),
 * puis moyenne quadratique : un critère franchement opposé pèse lourd, il ne sature pas.
 *
 * @param array $profile [criterio => ['avg' => float, 'var' => float]]
 * @return float|null null si moins de SIM_MIN_CRITERIA critères communs
 */
function reco_profile_fit(array $candDna, array $profile): ?float {
    $sumZ = 0.0; $n = 0;
    foreach ($profile as $c => $p) {
        if (!isset($candDna[$c])) continue;
        $z = ((float)$candDna[$c] - (float)$p['avg']) / sqrt(max(0.0, (float)$p['var']) + RECO_PROFILE_SPREAD ** 2);
        $sumZ += $z * $z;
        $n++;
    }
    if ($n < SIM_MIN_CRITERIA) return null;
    return exp(-($sumZ / $n) / 2);
}

/**
 * Proximité de deux contenus dans [0..1] (0 si leurs ADN ne sont pas comparables).
 * $cand est le contenu évalué (sa confiance ADN atténue la proximité), $other un contenu noté.
 */
function reco_item_similarity(array $cand, array $other, array $opt = []): float {
    $wGenre = $opt['w_genre'] ?? RECO_W_GENRE;

    $dna = sim_dna_similarity($other['dna'] ?? [], $cand['dna'] ?? [], $cand['samples'] ?? [], $opt['sigma'] ?? RECO_DNA_SIGMA);
    if ($dna === null) return 0.0;

    $total = $dna * RECO_W_DNA;
    $wSum  = RECO_W_DNA;

    if ($wGenre > 0) {
        $genre = sim_genre_similarity($cand['genres'] ?? [], $other['genres'] ?? []);
        if ($genre !== null) { $total += $genre * $wGenre; $wSum += $wGenre; }
    }

    $p1 = sim_normalize_people($cand['people'] ?? null);
    $p2 = sim_normalize_people($other['people'] ?? null);
    if ($p1 !== '' && $p2 !== '') { $total += ($p1 === $p2 ? 1.0 : 0.0) * RECO_W_PEOPLE; $wSum += RECO_W_PEOPLE; }

    $sim = $total / $wSum;
    if (($cand['type'] ?? '') !== ($other['type'] ?? '')) $sim *= RECO_CROSS_TYPE;
    return $sim;
}

/**
 * Prédit l'appréciation d'un contenu par le membre à partir de ses contenus notés.
 *
 *   goût      = moyenne des appréciations (like/10 ∈ [-1,+1]) des K voisins les plus proches,
 *               pondérée par proximité^RECO_SHARPNESS → « les contenus de ce type, il les aime ou pas ? »
 *               (la puissance sépare deux sous-genres voisins : surnaturel aimé / gore détesté)
 *   proximité = moyenne des RECO_CLOSE_N meilleures proximités → « ressemble-t-il vraiment à ce qu'il a vu ? »
 *   accord    = reco_profile_fit() avec le radar du spécimen ($opt['profile']), 1 si inconnu
 *   score     = goût × proximité × accord^RECO_PROFILE_POWER ∈ [-1, +1]
 *
 * Un contenu éloigné de tout ce que le membre a vu a donc un score proche de 0, même si ses voisins
 * lointains sont aimés : c'est ce qui empêche Shrek de sortir chez un fan d'horreur.
 *
 * @param array $neighbours [['dna','samples','genres','people','type','like' => -10..10, ...], ...]
 * @return array|null ['score', 'taste', 'closeness', 'fit', 'anchor' => index du voisin aimé le plus proche, ou null]
 */
function reco_predict(array $cand, array $neighbours, array $opt = []): ?array {
    $k      = $opt['k']         ?? RECO_K;
    $closeN = $opt['close_n']   ?? RECO_CLOSE_N;
    $sharp  = $opt['sharpness'] ?? RECO_SHARPNESS;

    $sims = [];
    foreach ($neighbours as $i => $n) {
        $s = reco_item_similarity($cand, $n, $opt);
        if ($s > 0) $sims[$i] = $s;
    }
    if (!$sims) return null;
    arsort($sims);
    $top = array_slice($sims, 0, $k, true);

    $sum = 0.0; $sumW = 0.0; $anchor = null;
    foreach ($top as $i => $s) {
        $w  = max(-10, min(10, (float)$neighbours[$i]['like'])) / 10.0;
        $ws = $s ** $sharp;
        $sum  += $ws;
        $sumW += $ws * $w;
        if ($anchor === null && $w >= 0.3) $anchor = $i;   // $top est trié : premier voisin franchement aimé
    }
    $taste     = $sum > 0 ? $sumW / $sum : 0.0;
    $closeness = array_sum(array_slice($top, 0, $closeN)) / $closeN;
    $fit       = !empty($opt['profile']) ? (reco_profile_fit($cand['dna'] ?? [], $opt['profile']) ?? 1.0) : 1.0;
    $power     = $opt['profile_power'] ?? RECO_PROFILE_POWER;

    return ['score' => $taste * $closeness * ($fit ** $power), 'taste' => $taste, 'closeness' => $closeness,
            'fit' => $fit, 'anchor' => $anchor];
}

/**
 * Classe les candidats pour un membre : seuil minimum, max SIM_PER_COLLECTION_CAP par saga.
 * @return array candidats triés, enrichis de 'reco' (sortie de reco_predict)
 */
function reco_rank(array $candidates, array $neighbours, int $limit, array $opt = []): array {
    $minScore = $opt['min_score'] ?? RECO_MIN_SCORE;
    $scored = [];
    foreach ($candidates as $c) {
        $p = reco_predict($c, $neighbours, $opt);
        if ($p === null || $p['score'] < $minScore) continue;
        $c['reco'] = $p;
        $scored[] = $c;
    }
    usort($scored, fn($a, $b) => $b['reco']['score'] <=> $a['reco']['score']);

    $out = []; $perCollection = [];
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
// EXPLORATION — « cheval de Troie » (jamais signalée au spécimen)
// ─────────────────────────────────────────────────────────────────────────────
// Un contenu d'un genre que le spécimen n'a jamais noté, mais dont l'ADN ressemble à ce qu'il aime :
// l'expérience qu'il recherche, dans un emballage nouveau. Il n'est pas signalé comme tel (le dire
// casserait le principe) : il apparaît parmi les autres résonances, avec son pourcentage.
// L'ancienne version prenait le contenu le plus EXTRÊME sur les critères où le spécimen n'a pas d'avis,
// sans regarder s'il ressemblait à quoi que ce soit d'aimé → Shrek chez un fan d'horreur.

const RECO_EXPLORE_NOVELTY = 0.6;   // genres du contenu majoritairement jamais notés (Horreur+Crime ≠ exploration pour un fan d'horreur)

/**
 * Meilleurs contenus « d'exploration » : genres nouveaux, ADN proche de contenus aimés.
 * La ressemblance ignore les genres (sinon un genre nouveau serait mécaniquement pénalisé) ;
 * le seuil RECO_MIN_SCORE s'applique comme pour les résonances classiques.
 *
 * @param array $taken contenus déjà retenus (résonances classiques) : exclus, et comptés pour le
 *                     plafond SIM_PER_COLLECTION_CAP par saga
 * @return array candidats triés, enrichis de 'reco' (sortie de reco_predict) et 'novelty'
 */
function reco_explore(array $candidates, array $neighbours, int $limit, array $taken = [], array $opt = []): array {
    if ($limit <= 0 || !$neighbours) return [];
    $minScore = $opt['min_score'] ?? RECO_MIN_SCORE;

    $known = [];
    foreach ($neighbours as $n) foreach ($n['genres'] ?? [] as $g) $known[$g] = true;
    $exclude = array_flip(array_column($taken, 'key'));
    $perCollection = [];
    foreach ($taken as $t) {
        $cid = (int)($t['collection_id'] ?? 0);
        if ($cid > 0) $perCollection[$cid] = ($perCollection[$cid] ?? 0) + 1;
    }

    $scored = [];
    foreach ($candidates as $c) {
        if (isset($exclude[$c['key'] ?? ''])) continue;
        $genres = $c['genres'] ?? [];
        if (!$genres) continue;
        $novelty = count(array_filter($genres, fn($g) => !isset($known[$g]))) / count($genres);
        if ($novelty < RECO_EXPLORE_NOVELTY) continue;

        $p = reco_predict($c, $neighbours, ['w_genre' => 0.0] + $opt);
        if ($p === null || $p['score'] < $minScore) continue;
        $c['reco']    = $p;
        $c['novelty'] = $novelty;
        $scored[] = $c;
    }
    usort($scored, fn($a, $b) => $b['reco']['score'] <=> $a['reco']['score']);

    $out = [];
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
