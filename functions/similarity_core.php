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
 * $weights (optionnel, [criterio => poids]) : importance de chaque critère (goût appris du spécimen).
 * Retourne [0..1] ; null si pas assez de critères communs.
 */
function sim_dna_similarity(array $ref, array $cand, array $candSamples = [], float $sigma = SIM_DNA_SIGMA, array $weights = []): ?float {
    $sumSq = 0.0;
    $wSum  = 0.0;
    $n     = 0;
    $confSum = 0.0;
    foreach ($ref as $k => $rv) {
        if (!isset($cand[$k])) continue;
        $d = (float)$rv - (float)$cand[$k];
        $w = (float)($weights[$k] ?? 1.0);
        $sumSq += $w * $d * $d;
        $wSum  += $w;
        $n++;
        $s = (float)($candSamples[$k] ?? 3);
        $confSum += $s / ($s + 2.0);   // 1 vote ≈ 0.33, 3 votes = 0.6, 10 votes ≈ 0.83
    }
    if ($n < SIM_MIN_CRITERIA || $wSum <= 0) return null;

    $rms       = sqrt($sumSq / $wSum);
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
//   1. il ressemble (ADN + réalisateur) à des contenus que le spécimen a notés ET aimés ;
//   2. il est en accord avec l'ADN du spécimen (son radar), pas seulement avec un film isolé.
// Les deux comparaisons sont pondérées par le GOÛT APPRIS (reco_learn_weights) : les critères qui font
// réellement monter ou baisser SES notes comptent, ceux qui le laissent indifférent ne contraignent rien.
// Ex. : rythme indifférent, imprévisibilité décisive → Mononoké (lent, imprévisible) passe, une comédie
// prévisible non. Les appréciations sont lues par rapport à SA médiane (reco_relative_likes) : pour qui
// note autour de 4, un 3 est un « bof », pas un « aimé ».
// Les genres (« étiquettes ») ne pèsent que peu dans la ressemblance (RECO_W_GENRE) : l'ADN décide, les genres
// départagent des films d'ADN proche. Ils ne sont jamais montrés au spécimen.

const RECO_W_DNA       = 0.65;  // proximité ADN (vecteur complet)
const RECO_W_GENRE     = 0.15;  // genres : petit poids, DÉPARTAGE seulement (anime vs comédie de même ADN, film adulte vs
                                // film pour enfants, horreur vs drame criminel). Jamais affichés, jamais un filtre.
const RECO_W_PEOPLE    = 0.08;  // même réalisateur / créateur
const RECO_K           = 8;     // nombre de voisins notés consultés
const RECO_CLOSE_N     = 3;     // il faut plusieurs voisins proches, pas une coïncidence isolée
const RECO_REL_FLOOR   = 0.35;  // pas de seuil absolu : on garde ce qui fait au moins 35 % du meilleur candidat
                                // (avant : 0.20 fixe → page vide pour un spécimen qui note autour de 4)
const RECO_CROSS_TYPE  = 0.85;  // un film comparé à une série notée compte un peu moins
const RECO_DNA_SIGMA   = 2.0;   // plus exigeant que « Dans le même genre » (3.0) : il faut vraiment ressembler.
                                // Backtest du 05/12/2026 (9 spécimens, 188 notes) : meilleure AUC (0.707 ;
                                // ancien moteur 0.352), P@6 94 %, 3 % de faux pas — voir TEMP/backtest_reco.php
const RECO_SHARPNESS   = 4;     // poids d'un voisin = proximité^4 : les plus proches décident du goût
const RECO_PROFILE_SPREAD = 2.0; // tolérance minimale (points) autour de chaque moyenne du radar
const RECO_PROFILE_POWER  = 0.0; // accord avec le radar AFFICHÉ : désactivé (0). Le radar est bâti sur 2-3 critères décrits par
                                 // film : il écrasait des coups de cœur (Mononoké 52e/63). Remplacé par la direction du goût.
const RECO_DIRECTION_WEIGHT = 0.30; // poids de la direction du goût (reco_taste_direction). Backtest serveur du 05/12/2026
                                    // (9 spécimens, 188 notes, mesures relatives) : 0 → 0.15 → 0.30 progresse à chaque
                                    // fois (AUC coups de cœur/ratés 0.600 → 0.648 → 0.655 ; moteur d'avant 0.616)
const RECO_PROFILE_PRIOR_VAR = 16.0; // variance « normale » d'un critère (écart-type 4) …
const RECO_PROFILE_PRIOR_N   = 5;    // … qui compte pour 5 films : un critère décrit sur 7 films n'est pas une certitude
const RECO_WEIGHTS_PRIOR_N   = 15;   // goût appris : sous ~15 notes, on reste proche de « tous les critères à égalité »
const RECO_WEIGHT_MIN        = 0.15; // un critère indifférent garde un poids minimal (jamais totalement ignoré)
const RECO_WEIGHTS_POWER     = 2.0;  // importance = |corrélation|^2 : les critères décisifs dominent nettement
                                    // (^1, ^2, ^3 à égalité aux 9 spécimens, à 0.01 près : ^2 est le compromis)

// ── Catalogue : ce qu'un humain recommanderait (sorti, long métrage, connu, bien noté) ──────────────
// Avant : 90 propositions sur 90 venaient de l'ADN estimé par l'Oracle, dont 12 pas encore sorties,
// 28 d'avant 1980 et des courts-métrages de 1900. La ressemblance ne disait rien de la qualité.
const RECO_HIDDEN_FAME     = true;  // critère caché « notoriété » ajouté à l'ADN côté moteur (jamais affiché)
const RECO_FAME_KEY        = 'notoriete';
const RECO_MIN_RUNTIME     = 60;    // minutes : en dessous, court-métrage (durée inconnue = 0 → accepté)
const RECO_MIN_TMDB_VOTES  = 20;    // votes TMDB : en dessous (si connu), trop confidentiel pour être recommandé
const RECO_MIN_TV_VOTES    = 50;    // séries : en dessous, trop confidentiel (éval. 16/12/2026 : 6 séries sur 6 sous 70 votes pour un amateur de documentaires)
const RECO_PER_COLLECTION_CAP = 1;  // résonances : une seule carte par saga (avant 2 : Scream 2 + Scream 4, After 1 + After 2)
const RECO_PER_ANCHOR_CAP  = 2;     // au plus 2 cartes rattachées au même contenu aimé (effet tunnel : 5 documentaires musicaux pour un seul « Ennio »)
const RECO_GENRE_CAP_MARGIN = 2;    // marge ajoutée à la part du genre dans ce qu'il aime (1 laissait 4 anime à un fan d'animation adulte, éval. jeu 4)
const RECO_GENRE_CAP_MIN   = 2;     // plafond par genre, proportionnel à la place du genre dans ce qu'il aime (jamais sous 2) :
                                    // un amateur de documentaires en garde 6, un éclectique qui en aime un peu en garde 3
const RECO_FAME_FULL       = 3000;  // votes TMDB à partir desquels un film est « connu » (notoriété maximale)
const RECO_FAME_FLOOR      = 0.7;   // facteur notoriété fixe ADOUCI (0,7 → 1) : simple garde-fou contre le confidentiel.
                                    // L'appétence de chacun pour le connu / le confidentiel est apprise par l'axe caché.
const RECO_FAME_UNKNOWN    = 0.85;  // notoriété inconnue : milieu de l'échelle adoucie
const RECO_QUALITY_UNKNOWN = 0.8;   // qualité inconnue
const RECO_SAGA_BONUS      = 0.25;  // suite / préquel d'un film noté : ± 0.25 × son appréciation relative

/**
 * Critère caché « notoriété » sur l'échelle de l'ADN (−10 confidentiel … +10 blockbuster), depuis les votes TMDB
 * (logarithme). Échelle propre à chaque type : une série très suivie a bien moins de votes qu'un film.
 * Films : 10 votes ≈ −9, 2 000 ≈ 0, 1 million ≈ +10. Séries : 10 votes ≈ −5, 200 ≈ 0, 30 000 ≈ +9.
 * null si inconnu (le critère est alors simplement absent de la comparaison).
 */
function reco_hidden_fame(array $c): ?float {
    if (!isset($c['tmdb_votes']) || $c['tmdb_votes'] === null) return null;
    $center = ($c['type'] ?? 'movie') === 'tv' ? 2.3 : 3.3;
    return max(-10.0, min(10.0, (log10(1 + max(0, (int)$c['tmdb_votes'])) - $center) * 4.0));
}

/** Ajoute le critère caché à l'ADN (moteur uniquement : le radar et les fiches n'en savent rien). */
function reco_with_hidden_fame(array $item): array {
    if (RECO_HIDDEN_FAME && ($f = reco_hidden_fame($item)) !== null) $item['dna'][RECO_FAME_KEY] = $f;
    return $item;
}

/** Sorti ? Date connue ≤ aujourd'hui, sinon année ≤ année en cours. Sans date ni année : non (souvent un projet). */
function reco_is_released(array $c, ?string $today = null): bool {
    $today = $today ?? date('Y-m-d');
    if (!empty($c['release'])) return (string)$c['release'] <= $today;
    return !empty($c['year']) && (int)$c['year'] <= (int)substr($today, 0, 4);
}

/** Recommandable : sorti, long métrage, pas confidentiel. */
function reco_is_eligible(array $c, ?string $today = null): bool {
    if (!reco_is_released($c, $today)) return false;
    $rt = (int)($c['runtime'] ?? 0);
    if ($rt > 0 && $rt < RECO_MIN_RUNTIME) return false;
    if (isset($c['tmdb_votes']) && $c['tmdb_votes'] !== null && (int)$c['tmdb_votes'] < RECO_MIN_TMDB_VOTES) return false;
    if (($c['type'] ?? '') === 'tv' && isset($c['tmdb_votes']) && $c['tmdb_votes'] !== null && (int)$c['tmdb_votes'] < RECO_MIN_TV_VOTES) return false;
    return true;
}

/**
 * Plafond de cartes par genre, calibré sur ce que le spécimen aime : [genre => nombre max sur RECO_LIMIT cartes].
 * Part du genre parmi ses contenus aimés (au-dessus de sa médiane), arrondie, + RECO_GENRE_CAP_MARGIN, jamais sous
 * RECO_GENRE_CAP_MIN. Un genre absent de la liste n'est pas plafonné au-delà du minimum.
 * L'appelant ne passe que les contenus du type recommandé : TMDB ne range pas films et séries dans les mêmes genres
 * (« Science-Fiction & Fantastique »), et un amateur d'anime qui note surtout des films n'aurait plus droit qu'à 2 anime.
 */
function reco_genre_caps(array $neighbours, int $limit = 6): array {
    $liked = array_filter($neighbours, fn($n) => ($n['w'] ?? ((float)$n['like'] / 10)) > 0);
    if (!$liked) return [];
    $count = [];
    foreach ($liked as $n) foreach (array_unique($n['genres'] ?? []) as $g) $count[$g] = ($count[$g] ?? 0) + 1;
    $caps = [];
    foreach ($count as $g => $k) $caps[$g] = max(RECO_GENRE_CAP_MIN, (int)round($limit * $k / count($liked)) + RECO_GENRE_CAP_MARGIN);
    return $caps;
}

/**
 * Garde-fou de diversité commun aux résonances, à la série B et à l'exploration : une carte par saga, pas deux
 * contenus de même titre (remake, version US d'une série). En plus : au plus RECO_PER_ANCHOR_CAP cartes
 * rattachées au même contenu aimé si $anchors est vrai, et le plafond par genre si $caps est fourni (voir
 * reco_genre_caps). $state est mis à jour si la carte est acceptée.
 */
function reco_diversity_take(array $c, array &$state, bool $anchors = true, ?array $caps = null): bool {
    $cid    = (int)($c['collection_id'] ?? 0);
    $title  = preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string)($c['title'] ?? '')));
    $anc    = $anchors ? ($c['reco']['anchor'] ?? null) : null;
    $genres = array_unique($c['genres'] ?? []);
    if ($cid > 0 && ($state['col'][$cid] ?? 0) >= RECO_PER_COLLECTION_CAP) return false;
    if ($title !== '' && isset($state['title'][$title])) return false;
    if ($anc !== null && ($state['anchor'][$anc] ?? 0) >= RECO_PER_ANCHOR_CAP) return false;
    if ($caps !== null) {
        foreach ($genres as $g) if (($state['genre'][$g] ?? 0) >= ($caps[$g] ?? RECO_GENRE_CAP_MIN)) return false;
    }
    if ($cid > 0) $state['col'][$cid] = ($state['col'][$cid] ?? 0) + 1;
    if ($title !== '') $state['title'][$title] = true;
    if ($anc !== null) $state['anchor'][$anc] = ($state['anchor'][$anc] ?? 0) + 1;
    foreach ($genres as $g) $state['genre'][$g] = ($state['genre'][$g] ?? 0) + 1;
    return true;
}

/** État du garde-fou de diversité pré-rempli avec des cartes déjà retenues. */
function reco_diversity_state(array $taken, bool $anchors = false): array {
    $state = [];
    foreach ($taken as $t) reco_diversity_take($t, $state, $anchors);
    return $state;
}

/** Note de qualité sur 10 : TMDB (au moins 10 votes), sinon appréciation de l'Oracle convertie, sinon null. */
function reco_quality_avg(array $c): ?float {
    $avg = $c['tmdb_avg'] ?? null;
    if ($avg === null || (int)($c['tmdb_votes'] ?? 0) < 10) {
        $avg = isset($c['oracle_like']) && $c['oracle_like'] !== null ? 5.0 + (float)$c['oracle_like'] / 2 : null;
    }
    return $avg === null ? null : (float)$avg;
}

/**
 * Qualité × notoriété dans ]0..1], appliquée aux candidats (jamais aux contenus notés).
 * Qualité : note TMDB (repli : appréciation de l'Oracle, qui en dérive). 5,5/10 → 0,55 ; 8/10 → 1.
 * Notoriété (garde-fou adouci) : votes TMDB, échelle logarithmique. 10 votes → 0,79 ; 100 → 0,87 ; 3000+ → 1.
 * L'appétence personnelle pour le connu ou le confidentiel passe par le critère caché (reco_hidden_fame).
 */
function reco_audience_factor(array $c): float {
    $avg = reco_quality_avg($c);
    $quality = $avg === null ? RECO_QUALITY_UNKNOWN : 0.55 + 0.45 * max(0.0, min(1.0, ((float)$avg - 5.5) / 2.5));

    $votes = $c['tmdb_votes'] ?? null;
    $fame  = $votes === null ? RECO_FAME_UNKNOWN
           : RECO_FAME_FLOOR + (1 - RECO_FAME_FLOOR) * min(1.0, log(1 + max(0, (int)$votes)) / log(1 + RECO_FAME_FULL));
    return $quality * $fame;
}

/**
 * Sagas notées : [collection_id => appréciation relative moyenne des films notés de cette saga].
 * Une suite d'un film aimé remonte, celle d'un film détesté descend (ce n'est pas une étiquette : c'est la même œuvre).
 */
function reco_saga_map(array $neighbours): array {
    $acc = [];
    foreach ($neighbours as $n) {
        $cid = (int)($n['collection_id'] ?? 0);
        if ($cid <= 0 || !isset($n['w'])) continue;
        $acc[$cid][] = (float)$n['w'];
    }
    return array_map(fn($ws) => array_sum($ws) / count($ws), $acc);
}

/**
 * Réglages personnels tirés des seuls contenus notés : critères qui comptent, direction du goût, sagas.
 * $capFame : le critère caché « notoriété » ne pèse jamais plus qu'un critère moyen, ni en importance ni en sens.
 * Sans ce plafond, il dominait chez certains (importance 2,15 chez un fan d'anime → comédies obscures des années 50 ;
 * classiques très connus détestés → films pour enfants confidentiels) : il doit départager, pas décider.
 */
function reco_options_from_neighbours(array $neighbours, bool $capFame = true, bool $contrast = RECO_CONTRAST_ENABLED): array {
    $conf = reco_learning_confidence($neighbours, $contrast);
    $opt = ['weights'     => reco_learn_weights($neighbours, null, $conf['alpha']),
            'taste_model' => reco_taste_model($neighbours, $conf['alpha']),
            'sagas'       => reco_saga_map($neighbours),
            'confidence'  => $conf];
    if ($capFame) {
        if (isset($opt['weights'][RECO_FAME_KEY])) $opt['weights'][RECO_FAME_KEY] = min($opt['weights'][RECO_FAME_KEY], 1.0);
        if (isset($opt['taste_model'][RECO_FAME_KEY])) {
            $visible = array_filter($opt['taste_model'], fn($k) => $k !== RECO_FAME_KEY, ARRAY_FILTER_USE_KEY);
            $meanR   = $visible ? array_sum(array_map(fn($p) => abs($p['r']), $visible)) / count($visible) : 0.0;
            $r       = $opt['taste_model'][RECO_FAME_KEY]['r'];
            $opt['taste_model'][RECO_FAME_KEY]['r'] = max(-$meanR, min($meanR, $r));
        }
    }
    return $opt;
}

const RECO_CONTRAST_ENABLED = false; // DÉSACTIVÉ le 05/12/2026 : backtest serveur 0.701 avec, 0.721 sans (en partie un
                                     // artefact : spécimens à exactement 3 « moins aimés »). À retester avec plus de notes.
const RECO_CONTRAST_PRIOR = 4;     // confiance = m / (m + 4), m = nombre de « moins aimés » (sous SA médiane)
const RECO_CONTRAST_MIN   = 3;     // en dessous de 3 « moins aimés », aucune règle : 2 films ne font pas un goût

/**
 * Peut-on apprendre de ses notes ? Il faut du NOMBRE (n notes) mais aussi du CONTRASTE : des contenus nettement
 * moins aimés que les autres. Treize 10 et un 8 / un −6 ne disent pas « ce qui fait monter ses notes » : le goût
 * appris recopiait ces deux films (« moins de stylisation = mieux »).
 * « Moins aimé » = noté au moins d sous SA médiane (d = max(1, ½ écart-type)) : relatif au spécimen, si bien qu'un
 * 6 compte comme « moins aimé » chez qui met surtout des 8-10, et un 3 chez qui note autour de 5.
 *   confiance = min( n / (n + RECO_WEIGHTS_PRIOR_N), m / (m + RECO_CONTRAST_PRIOR) ), et 0 si m < RECO_CONTRAST_MIN
 * 0 = rien à apprendre (tous les critères à égalité, pas de direction) ; ~0,8 = goût bien établi.
 *
 * @param array $neighbours voisins avec 'like'
 * @return array ['alpha' => confiance, 'n', 'low' => moins aimés, 'median']
 */
function reco_learning_confidence(array $neighbours, bool $contrast = RECO_CONTRAST_ENABLED): array {
    $n = count($neighbours);
    if ($n === 0) return ['alpha' => 0.0, 'n' => 0, 'low' => 0, 'median' => null];
    $likes = array_map(fn($x) => (float)$x['like'], $neighbours);
    sort($likes);
    $median = $n % 2 ? $likes[intdiv($n, 2)] : ($likes[$n / 2 - 1] + $likes[$n / 2]) / 2;
    $mean   = array_sum($likes) / $n;
    $sd     = sqrt(array_sum(array_map(fn($x) => ($x - $mean) ** 2, $likes)) / $n);
    $low    = count(array_filter($likes, fn($l) => $l <= $median - max(1.0, 0.5 * $sd)));
    $alpha  = $n / ($n + RECO_WEIGHTS_PRIOR_N);
    if ($contrast) $alpha = $low < RECO_CONTRAST_MIN ? 0.0 : min($alpha, $low / ($low + RECO_CONTRAST_PRIOR));
    return ['alpha' => $alpha, 'n' => $n, 'low' => $low, 'median' => $median];
}

/**
 * Direction du goût : pour chaque critère, dans quel SENS il fait monter les notes du spécimen
 * (corrélation signée entre l'ADN communautaire de ses contenus et ses appréciations relatives),
 * réduite selon la confiance (reco_learning_confidence : nombre ET contraste des notes).
 * Ex. : prévisibilité −0,41 → « moins c'est prévisible, plus il aime ».
 *
 * @return array [criterio => ['r' => corrélation réduite, 'mean' => moyenne de ses contenus, 'sd' => dispersion]]
 */
function reco_taste_model(array $neighbours, ?float $alpha = null): array {
    $byCrit = [];
    foreach ($neighbours as $n) {
        if (!isset($n['w'])) continue;
        foreach ($n['dna'] ?? [] as $c => $v) $byCrit[$c][] = [(float)$v, (float)$n['w']];
    }
    $alpha = $alpha ?? reco_learning_confidence($neighbours)['alpha'];
    $model = [];
    foreach ($byCrit as $c => $pairs) {
        $m = count($pairs);
        if ($m < 5) continue;
        $mx = array_sum(array_column($pairs, 0)) / $m;
        $my = array_sum(array_column($pairs, 1)) / $m;
        $cov = $vx = $vy = 0.0;
        foreach ($pairs as [$x, $y]) { $cov += ($x - $mx) * ($y - $my); $vx += ($x - $mx) ** 2; $vy += ($y - $my) ** 2; }
        if ($vx <= 0 || $vy <= 0) continue;
        $model[$c] = ['r' => $alpha * $cov / sqrt($vx * $vy), 'mean' => $mx, 'sd' => max(1.0, sqrt($vx / $m))];
    }
    return $model;
}

/**
 * Score de direction : un contenu va-t-il dans le sens de ce qui fait monter les notes du spécimen ?
 * Écart plafonné à ±2 dispersions par critère : on n'extrapole pas loin de ce qu'il a vu
 * (sinon un fan d'horreur dont les « moins bons » sont les plus dérangeants recevrait Shrek en bonus).
 */
function reco_taste_direction(array $dna, array $model): float {
    $s = 0.0;
    foreach ($model as $c => $p) {
        if (!isset($dna[$c])) continue;
        $s += $p['r'] * max(-2.0, min(2.0, ((float)$dna[$c] - $p['mean']) / $p['sd']));
    }
    return $s;
}

/**
 * Appréciations lues par rapport au spécimen : (note − point neutre) / sa dispersion, bornée à [-1, +1].
 * Point neutre = sa médiane, mais jamais au-dessus de 5 : on corrige les notes sévères (médiane 4 → un 3
 * est un « bof »), sans transformer le 6/10 d'un spécimen enthousiaste en déception.
 * Chaque voisin reçoit 'w' (utilisé par reco_predict à la place de like/10).
 */
function reco_relative_likes(array $neighbours): array {
    if (!$neighbours) return $neighbours;
    $likes = array_map(fn($n) => (float)$n['like'], $neighbours);
    sort($likes);
    $m      = count($likes);
    $median = $m % 2 ? $likes[intdiv($m, 2)] : ($likes[$m / 2 - 1] + $likes[$m / 2]) / 2;
    $mean   = array_sum($likes) / $m;
    $sd     = sqrt(array_sum(array_map(fn($x) => ($x - $mean) ** 2, $likes)) / $m);
    $scale  = max(2.0, 1.5 * $sd);           // ±1,5 écart-type ≈ coup de cœur / raté
    $center = min($median, 5.0);
    foreach ($neighbours as &$n) $n['w'] = max(-1.0, min(1.0, ((float)$n['like'] - $center) / $scale));
    unset($n);
    return $neighbours;
}

/**
 * Goût appris : importance de chaque critère pour CE spécimen, d'après le lien entre l'ADN des contenus
 * qu'il a notés et ses appréciations relatives (|corrélation|). Ramené à une moyenne de 1, et tiré vers
 * « tous égaux » selon la confiance (reco_learning_confidence : peu de notes ou peu de contraste → égaux).
 *
 * @param array $neighbours voisins avec 'dna' et 'w' (reco_relative_likes)
 * @return array [criterio => poids], vide si rien à apprendre (alors : tous égaux)
 */
function reco_learn_weights(array $neighbours, ?float $power = null, ?float $alpha = null): array {
    $power = $power ?? RECO_WEIGHTS_POWER;
    $byCrit = [];
    foreach ($neighbours as $n) {
        if (!isset($n['w'])) continue;
        foreach ($n['dna'] ?? [] as $c => $v) $byCrit[$c][] = [(float)$v, (float)$n['w']];
    }
    $raw = [];
    foreach ($byCrit as $c => $pairs) {
        $m = count($pairs);
        if ($m < 5) continue;
        $mx = array_sum(array_column($pairs, 0)) / $m;
        $my = array_sum(array_column($pairs, 1)) / $m;
        $cov = $vx = $vy = 0.0;
        foreach ($pairs as [$x, $y]) { $cov += ($x - $mx) * ($y - $my); $vx += ($x - $mx) ** 2; $vy += ($y - $my) ** 2; }
        $raw[$c] = ($vx > 0 && $vy > 0) ? abs($cov / sqrt($vx * $vy)) ** $power : 0.0;
    }
    if (!$raw || max($raw) <= 0) return [];

    $mean  = array_sum($raw) / count($raw);
    $alpha = $alpha ?? reco_learning_confidence($neighbours)['alpha'];
    $out = [];
    foreach ($raw as $c => $r) $out[$c] = max(RECO_WEIGHT_MIN, $alpha * ($r / $mean) + (1 - $alpha));
    $norm = array_sum($out) / count($out);
    return array_map(fn($w) => $w / $norm, $out);
}

/**
 * Accord d'un contenu avec TOUT l'ADN du spécimen (radar : moyenne + variance par critère) dans [0..1].
 * Écart de chaque critère rapporté à la dispersion du spécimen (goûts larges = plus tolérant),
 * puis moyenne quadratique : un critère franchement opposé pèse lourd, il ne sature pas.
 *
 * Variance prudente : un critère décrit sur peu de films (p['n']) est tiré vers une variance normale,
 * sinon 7 films notés « imprévisible » deviennent une exigence absolue.
 * $weights : goût appris — seuls les critères qui comptent pour le spécimen contraignent vraiment.
 *
 * @param array $profile [criterio => ['avg' => float, 'var' => float, 'n' => ?int]]
 * @return float|null null si moins de SIM_MIN_CRITERIA critères communs
 */
function reco_profile_fit(array $candDna, array $profile, array $weights = []): ?float {
    $sumZ = 0.0; $wSum = 0.0; $n = 0;
    foreach ($profile as $c => $p) {
        if (!isset($candDna[$c])) continue;
        $var = max(0.0, (float)$p['var']);
        if (isset($p['n'])) {
            $k   = (int)$p['n'];
            $var = ($k * $var + RECO_PROFILE_PRIOR_N * RECO_PROFILE_PRIOR_VAR) / ($k + RECO_PROFILE_PRIOR_N);
        }
        $z = ((float)$candDna[$c] - (float)$p['avg']) / sqrt($var + RECO_PROFILE_SPREAD ** 2);
        $w = (float)($weights[$c] ?? 1.0);
        $sumZ += $w * $z * $z;
        $wSum += $w;
        $n++;
    }
    if ($n < SIM_MIN_CRITERIA || $wSum <= 0) return null;
    return exp(-($sumZ / $wSum) / 2);
}

/**
 * Proximité de deux contenus dans [0..1] (0 si leurs ADN ne sont pas comparables).
 * $cand est le contenu évalué (sa confiance ADN atténue la proximité), $other un contenu noté.
 */
function reco_item_similarity(array $cand, array $other, array $opt = []): float {
    $wGenre = $opt['w_genre'] ?? RECO_W_GENRE;

    $dna = sim_dna_similarity($other['dna'] ?? [], $cand['dna'] ?? [], $cand['samples'] ?? [], $opt['sigma'] ?? RECO_DNA_SIGMA, $opt['weights'] ?? []);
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
 *   goût      = moyenne des appréciations (relatives 'w' si fournies, sinon like/10) des K voisins les plus proches,
 *               pondérée par proximité^RECO_SHARPNESS → « les contenus de ce type, il les aime ou pas ? »
 *               (la puissance sépare deux sous-genres voisins : surnaturel aimé / gore détesté)
 *   proximité = moyenne des RECO_CLOSE_N meilleures proximités → « ressemble-t-il vraiment à ce qu'il a vu ? »
 *   accord    = reco_profile_fit() avec le radar ($opt['profile']) pondéré par le goût appris ($opt['weights'])
 *   direction = reco_taste_direction() avec $opt['taste_model'] : va-t-il dans le sens de ce qu'il aime ?
 *   score     = proximité × (goût × accord^RECO_PROFILE_POWER + RECO_DIRECTION_WEIGHT × direction)
 *               → la direction départage des contenus qui ressemblent DÉJÀ à ce qu'il a vu ; loin de tout, rien.
 *               + RECO_SAGA_BONUS × appréciation de la saga ($opt['sagas']) si c'est la suite d'un film noté
 *
 * Un contenu éloigné de tout ce que le membre a vu a donc un score proche de 0, même si ses voisins
 * lointains sont aimés : c'est ce qui empêche Shrek de sortir chez un fan d'horreur.
 *
 * @param array $neighbours [['dna','samples','genres','people','type','like' => -10..10, ...], ...]
 * @return array|null ['score', 'taste', 'closeness', 'fit', 'direction', 'saga', 'anchor' => index du voisin aimé le plus proche, ou null]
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
        $w  = $neighbours[$i]['w'] ?? max(-10, min(10, (float)$neighbours[$i]['like'])) / 10.0;
        $ws = $s ** $sharp;
        $sum  += $ws;
        $sumW += $ws * $w;
        if ($anchor === null && $w >= 0.3) $anchor = $i;   // $top est trié : premier voisin franchement aimé
    }
    $taste     = $sum > 0 ? $sumW / $sum : 0.0;
    $closeness = array_sum(array_slice($top, 0, $closeN)) / $closeN;
    $power     = $opt['profile_power'] ?? RECO_PROFILE_POWER;
    $fit       = ($power > 0 && !empty($opt['profile'])) ? (reco_profile_fit($cand['dna'] ?? [], $opt['profile'], $opt['weights'] ?? []) ?? 1.0) : 1.0;
    $direction = !empty($opt['taste_model']) ? reco_taste_direction($cand['dna'] ?? [], $opt['taste_model']) : 0.0;

    $dirW      = $opt['direction_weight'] ?? RECO_DIRECTION_WEIGHT;
    $cid       = (int)($cand['collection_id'] ?? 0);
    $saga      = ($cid > 0 && isset($opt['sagas'][$cid])) ? RECO_SAGA_BONUS * $opt['sagas'][$cid] : 0.0;

    return ['score' => $closeness * ($taste * ($fit ** $power) + $dirW * $direction) + $saga,
            'taste' => $taste, 'closeness' => $closeness, 'fit' => $fit, 'direction' => $direction, 'saga' => $saga, 'anchor' => $anchor];
}

/**
 * Classe les candidats pour un membre : uniquement des contenus recommandables (reco_is_eligible), score
 * positif pondéré par qualité × notoriété (reco_audience_factor), au moins RECO_REL_FLOOR du meilleur candidat
 * (pas de seuil absolu : l'échelle des scores dépend du spécimen), garde-fou de diversité (reco_diversity_take).
 * $opt['audience'] = false : sans filtre ni pondération d'audience (backtest).
 * @return array candidats triés, enrichis de 'reco' (sortie de reco_predict)
 */
function reco_rank(array $candidates, array $neighbours, int $limit, array $opt = []): array {
    return reco_rank_scored(reco_score_candidates($candidates, $neighbours, $opt), $limit, $opt);
}

/**
 * Premier temps du classement : score de chaque candidat recommandable (un seul passage sur le catalogue).
 * 'reco' reçoit en plus : 'raw' (résonance avant qualité × notoriété), 'audience', 'base' (sans bonus de saga).
 */
function reco_score_candidates(array $candidates, array $neighbours, array $opt = []): array {
    $audience = $opt['audience'] ?? true;
    $scored = [];
    foreach ($candidates as $c) {
        if ($audience && !reco_is_eligible($c, $opt['today'] ?? null)) continue;
        $p = reco_predict($c, $neighbours, $opt);
        if ($p === null || $p['score'] <= 0) continue;
        $factor = $audience ? reco_audience_factor($c) : 1.0;
        $p['raw']      = $p['score'];
        $p['audience'] = $factor;
        $p['base']     = ($p['raw'] - $p['saga']) * $factor;   // résonance seule (sans bonus de saga)
        $p['score']    = $p['raw'] * $factor;
        $c['reco'] = $p;
        $scored[] = $c;
    }
    usort($scored, fn($a, $b) => $b['reco']['score'] <=> $a['reco']['score']);
    return $scored;
}

/** Second temps : plancher relatif, plafond par saga, $limit premiers. */
function reco_rank_scored(array $scored, int $limit, array $opt = []): array {
    $scored = array_values(array_filter($scored, fn($c) => $c['reco']['score'] >= ($opt['min_score'] ?? 0.0)));
    if ($scored) {
        // Plancher relatif calculé SANS le bonus de saga : une suite très attendue ne doit pas évincer le reste
        $floor  = max(array_map(fn($c) => $c['reco']['base'], $scored)) * ($opt['rel_floor'] ?? RECO_REL_FLOOR);
        $scored = array_values(array_filter($scored, fn($c) => $c['reco']['score'] >= $floor));
    }

    // Une carte par saga, pas de doublon, pas d'effet tunnel (même contenu aimé, même genre au-delà de sa part).
    // Si la liste reste trop courte (peu de notes, goût très étroit), on la complète sans les plafonds de
    // tunnel : mieux vaut deux films proches du même coup de cœur qu'une page à moitié vide.
    $out = []; $state = []; $rest = [];
    foreach ($scored as $c) {
        if (count($out) >= $limit) break;
        if (reco_diversity_take($c, $state, true, $opt['genre_caps'] ?? null)) $out[] = $c;
        else $rest[] = $c;
    }
    foreach ($rest as $c) {
        if (count($out) >= $limit) break;
        if (reco_diversity_take($c, $state, false)) $out[] = $c;
    }
    return $out;
}

// ─────────────────────────────────────────────────────────────────────────────
// SÉRIE B — un film peu connu ou moins bien noté, mais qui résonne fort (jamais signalé)
// ─────────────────────────────────────────────────────────────────────────────
// La pondération qualité × notoriété écarte les niches : le fan d'horreur asiatique n'avait plus aucun film
// d'horreur. Une place sur six revient au meilleur film « modeste » par la seule résonance.

const RECO_B_MAX_AUDIENCE = 0.7;   // « série B » : qualité × notoriété sous 0,7 (sinon il est déjà dans la liste)
const RECO_B_MIN_RATIO    = 0.8;   // sa résonance brute doit valoir au moins 80 % de la meilleure de la liste
const RECO_B_MIN_QUALITY  = 6.0;   // « modeste », pas mauvais : note TMDB ≥ 6/10 (éval. 16/12/2026 : Les Pierrafeu à Rock Vegas, 4,8 ; l'horreur de niche tourne autour de 6,4)
const RECO_B_MIN_QUALITY_TV = 7.0; // séries : TMDB les note plus haut (médiane 7,5 contre 6,7) ; 6 écartait 18 % des films mais 2 % des séries,
                                   // 7 en écarte 21 % (éval. 16/12/2026 : Somewhere Between, 6,4, au 23e centile chez un critique sévère)

/**
 * Meilleure « série B » parmi les candidats déjà scorés (reco_score_candidates), hors contenus retenus.
 * @return array|null le candidat (avec 'reco') ou null si aucun ne résonne assez
 */
function reco_pick_serie_b(array $scored, array $taken, ?array $genreCaps = null): ?array {
    if (!$taken) return null;
    $takenKeys = array_flip(array_column($taken, 'key'));
    // Résonance brute SANS bonus de saga (sinon une suite très attendue fixe la barre trop haut)
    $pure      = fn($c) => ($c['reco']['raw'] ?? $c['reco']['score']) - ($c['reco']['saga'] ?? 0.0);
    $bestRaw   = max(array_map($pure, $taken));
    $state = reco_diversity_state($taken);
    $pick = null;
    foreach ($scored as $c) {
        if (isset($takenKeys[$c['key'] ?? ''])) continue;
        if (($c['reco']['audience'] ?? 1.0) >= RECO_B_MAX_AUDIENCE) continue;
        if ($pure($c) < $bestRaw * RECO_B_MIN_RATIO) continue;
        if (empty($c['genres'])) continue;                              // sans genre renseigné : mal documenté, et échappe au plafond par genre
        $q = reco_quality_avg($c);
        if ($q !== null && $q < (($c['type'] ?? '') === 'tv' ? RECO_B_MIN_QUALITY_TV : RECO_B_MIN_QUALITY)) continue; // modeste, pas mauvais
        $probe = $state;
        if (!reco_diversity_take($c, $probe, false, $genreCaps)) continue; // même saga, même titre, genre déjà assez présent
        if ($pick === null || $pure($c) > $pure($pick)) $pick = $c;
    }
    return $pick;
}

/**
 * Mélange les cartes (Fisher-Yates). Toutes les cartes, pas seulement les spéciales : si les classiques
 * restaient triées, le % MATCH plus bas d'une exploration ou d'une série B la trahirait.
 * $rand(int $min, int $max) : générateur injectable (graine stable → même ordre au rechargement).
 */
function reco_shuffle(array $items, ?callable $rand = null): array {
    $rand  = $rand ?? 'random_int';
    $items = array_values($items);
    for ($i = count($items) - 1; $i > 0; $i--) { $j = $rand(0, $i); [$items[$i], $items[$j]] = [$items[$j], $items[$i]]; }
    return $items;
}

// ─────────────────────────────────────────────────────────────────────────────
// EXPLORATION — « cheval de Troie » (jamais signalée au spécimen)
// ─────────────────────────────────────────────────────────────────────────────
// Le même cœur, dans un autre emballage : un contenu FIDÈLE au spécimen sur ses critères décisifs (ceux qui
// font monter ses notes, appris par reco_learn_weights) mais DIFFÉRENT de tout ce qu'il a aimé sur ceux qui
// le laissent indifférent. Ex. : décisifs imprévisibilité + malaise, indifférents rythme + dépaysement →
// un thriller lent et dépaysant plutôt qu'un énième polar nerveux.
// Avant : « un genre jamais noté » → pour presque tout le monde, des westerns.
// On n'explore QUE si le cœur est fiable (assez de notes, critères nettement tranchés) : sur un goût mal connu,
// la frontière décisif / indifférent est arbitraire et l'exploration tombe n'importe où (Barbie pour un amateur de
// comédies, Les Nouveaux Héros pour un fan d'horreur). Sinon : pas d'exploration, les places vont aux résonances.

const RECO_EXPLORE_MIN_NOTES     = 15;   // contenus notés minimum pour explorer
const RECO_EXPLORE_DECISIVE      = 1.2;  // critère décisif : importance apprise ≥ 1,2
const RECO_EXPLORE_INDIFFERENT   = 0.8;  // critère indifférent : importance apprise ≤ 0,8 (entre les deux : ni l'un ni l'autre)
const RECO_EXPLORE_INDIFF_WEIGHT = 0.1;  // poids des critères indifférents pour juger la fidélité du « cœur »
const RECO_EXPLORE_SIGMA         = 3.0;  // écart (points) sur les critères indifférents pour être « autre chose »
const RECO_EXPLORE_MIN_NOVELTY   = 0.35; // nouveauté minimale (0 = déjà vu, 1 = rien de tel parmi ses films aimés)
const RECO_EXPLORE_MIN_RATIO     = 0.65; // fidélité minimale : part du meilleur score classique (0,5 jusqu'au 16/12/2026 : Wonder Woman
                                         // pour un amateur de westerns ; 0,65 garde 5 explorations sur 6, 0,8 n'en laisse qu'une)
const RECO_EXPLORE_GENRE_SHARE  = 0.5;  // part minimale des genres d'une exploration déjà présents dans ce qu'il aime (0 = sans condition)
const RECO_EXPLORE_MIN_TYPE_NOTES = 5;   // pas d'exploration de séries pour qui a noté moins de 5 séries (idem films) :
                                         // l'exploration croisée tombait à côté (Young Sheldon, Naruto pour des cinéphiles)

/**
 * Nouveauté d'un contenu sur les critères indifférents : 1 − proximité au film aimé le plus proche sur ces
 * seuls critères. 0 = il a déjà aimé exactement ce genre d'emballage ; ~1 = rien de tel dans ce qu'il a aimé.
 */
function reco_explore_novelty(array $cand, array $liked, array $indiff): float {
    $best = INF;
    foreach ($liked as $n) {
        $sum = 0.0; $k = 0;
        foreach ($indiff as $c) {
            if (!isset($cand['dna'][$c], $n['dna'][$c])) continue;
            $sum += ((float)$cand['dna'][$c] - (float)$n['dna'][$c]) ** 2; $k++;
        }
        if ($k > 0) $best = min($best, $sum / $k);
    }
    if ($best === INF) return 0.0;
    return 1.0 - exp(-$best / (2 * RECO_EXPLORE_SIGMA ** 2));
}

/**
 * Cœur fiable ? [critères décisifs, critères indifférents], ou null s'il faut s'abstenir d'explorer :
 * moins de RECO_EXPLORE_MIN_NOTES notes, ou moins de 2 critères nettement décisifs / nettement indifférents.
 */
function reco_explore_core(array $neighbours, array $weights): ?array {
    if (count($neighbours) < RECO_EXPLORE_MIN_NOTES) return null;
    $decisive = array_keys(array_filter($weights, fn($w) => $w >= RECO_EXPLORE_DECISIVE));
    $indiff   = array_keys(array_filter($weights, fn($w) => $w <= RECO_EXPLORE_INDIFFERENT));
    return (count($decisive) >= 2 && count($indiff) >= 2) ? [$decisive, $indiff] : null;
}

/**
 * Meilleurs contenus d'exploration (voir en-tête), seulement si le cœur est fiable (reco_explore_core).
 * Les suites de sagas notées en sont exclues (ce n'est pas explorer).
 * $opt['min_score'] : fidélité minimale (l'appelant passe une fraction du meilleur score classique).
 *
 * @param array $taken contenus déjà retenus : exclus, et pris en compte par le garde-fou de diversité (saga, titre)
 * @return array candidats triés, enrichis de 'reco' (sortie de reco_predict) et 'novelty'
 */
function reco_explore(array $candidates, array $neighbours, int $limit, array $taken = [], array $opt = []): array {
    if ($limit <= 0 || !$neighbours) return [];
    $minScore = $opt['min_score'] ?? 0.0;
    $audience = $opt['audience'] ?? true;
    $weights  = $opt['weights'] ?? [];

    // Cœur fiable (goût appris) ? Sinon on s'abstient : mieux vaut pas d'exploration qu'une exploration au hasard.
    $core = reco_explore_core($neighbours, $weights);
    if ($core === null) return [];
    [, $indiff] = $core;
    $indiffSet = array_flip($indiff);
    $coreW  = [];
    foreach ($weights as $c => $w) $coreW[$c] = isset($indiffSet[$c]) ? RECO_EXPLORE_INDIFF_WEIGHT : $w;
    $liked  = array_values(array_filter($neighbours, fn($n) => ($n['w'] ?? ((float)$n['like'] / 10)) >= 0.3));
    if (!$liked) return [];
    $likedGenres = [];
    foreach ($liked as $n) foreach ($n['genres'] ?? [] as $g) $likedGenres[$g] = true;
    $sagas  = $opt['sagas'] ?? [];

    $exclude = array_flip(array_column($taken, 'key'));
    $state   = reco_diversity_state($taken);

    $scored = [];
    foreach ($candidates as $c) {
        if (isset($exclude[$c['key'] ?? ''])) continue;
        if (isset($sagas[(int)($c['collection_id'] ?? 0)])) continue;          // suite d'une saga notée
        if ($audience && !reco_is_eligible($c, $opt['today'] ?? null)) continue;

        // Autre emballage, mais pas un genre qu'il ne regarde jamais (éval. 16/12/2026 : Les Maîtres du temps,
        // animation, pour un amateur d'espionnage) ; un contenu sans genre renseigné n'est pas proposé
        $genres = array_unique($c['genres'] ?? []);
        if (!$genres) continue;
        if (count(array_filter($genres, fn($g) => isset($likedGenres[$g]))) < RECO_EXPLORE_GENRE_SHARE * count($genres)) continue;
        $novelty = reco_explore_novelty($c, $liked, $indiff);
        if ($novelty < RECO_EXPLORE_MIN_NOVELTY) continue;

        // Fidélité du cœur : ressemblance sur les critères décisifs seulement, sans étiquettes ni bonus de saga
        $p = reco_predict($c, $neighbours, ['w_genre' => 0.0, 'weights' => $coreW, 'sagas' => []] + $opt);
        if ($p === null || $p['score'] <= 0) continue;
        if ($audience) $p['score'] *= ($p['audience'] = reco_audience_factor($c));
        if ($p['score'] < $minScore) continue;
        $c['reco']    = $p;
        $c['novelty'] = $novelty;
        $c['explore'] = $p['score'] * $novelty;
        $scored[] = $c;
    }
    usort($scored, fn($a, $b) => $b['explore'] <=> $a['explore']);

    $out = [];
    foreach ($scored as $c) {
        if (!reco_diversity_take($c, $state, false)) continue;
        $out[] = $c;
        if (count($out) >= $limit) break;
    }
    return $out;
}

// ─────────────────────────────────────────────────────────────────────────────
// DÉVERROUILLAGE ET PRÉCISION DU SÉQUENÇAGE (progression affichée au spécimen)
// ─────────────────────────────────────────────────────────────────────────────
// Page verrouillée tant que le moteur n'a pas de quoi faire un premier pool juste : 10 contenus notés (films et
// séries ensemble, avec appréciation et ADN) dont 3 aimés, et les 8 critères décrits au moins une fois (le radar
// du spécimen doit couvrir tous les axes). Avant : 5 « analyses » films OU séries, qui ne comptaient
// pas ce que le moteur utilise vraiment, et des premières résonances quasi photocopies d'un ou deux films.
// Ensuite, une jauge de précision pousse à continuer — et à noter aussi ses déceptions (sans jamais les exiger :
// les exiger pousserait à tricher). Rien n'y trahit l'exploration ni la série B.

const RECO_UNLOCK_NOTES      = 10;   // contenus notés pour déverrouiller
const RECO_UNLOCK_LIKED      = 3;    // dont « aimés »
const RECO_UNLOCK_AXES       = 8;    // critères décrits au moins une fois (tous)
const RECO_LIKED_MIN         = 5;    // « aimé » : appréciation ≥ 5 (sur −10 … +10)
const RECO_DECEPTION_TARGET  = 5;    // déceptions (« moins aimés » sous sa médiane) pour le bonus de précision complet
const RECO_PRECISION_LEVELS  = [0 => 'Séquençage amorcé', 35 => 'Séquençage en cours', 55 => 'Séquençage avancé', 75 => 'Séquence complète'];

/** Précision du séquençage en % : nombre de notes (n / (n + 15)) × bonus de déceptions (70 % → 100 %). */
function reco_precision_percent(int $n, int $deceptions): int {
    if ($n <= 0) return 0;
    $base  = $n / ($n + RECO_WEIGHTS_PRIOR_N);
    $bonus = 0.7 + 0.3 * min(1.0, $deceptions / RECO_DECEPTION_TARGET);
    return (int)round(100 * $base * $bonus);
}

/**
 * Où en est le spécimen ? Déverrouillage, précision, palier, prochaine étape et message d'encouragement.
 * @param array      $neighbours contenus notés exploitables (reco_neighbours : appréciation + ADN)
 * @param array|null $axisCounts [criterio => nombre de notes du spécimen qui le décrivent] (null : non vérifié)
 */
function reco_sequencing_progress(array $neighbours, ?array $axisCounts = null): array {
    $n          = count($neighbours);
    $liked      = count(array_filter($neighbours, fn($x) => (int)$x['like'] >= RECO_LIKED_MIN));
    $deceptions = $n ? reco_learning_confidence($neighbours, true)['low'] : 0;
    $percent    = reco_precision_percent($n, $deceptions);

    $level = ''; $next = null;
    foreach (RECO_PRECISION_LEVELS as $min => $label) {
        if ($percent >= $min) $level = $label; elseif ($next === null) $next = [$min, $label];
    }
    // Analyses à ajouter pour le palier suivant, à déceptions constantes (null si inatteignable ainsi)
    $toNext = null;
    if ($next) {
        for ($k = 1; $k <= 300; $k++) if (reco_precision_percent($n + $k, $deceptions) >= $next[0]) { $toNext = $k; break; }
    }

    if ($deceptions < 3) {
        $nudge = "Notez aussi vos déceptions : le Séquenceur apprend autant de ce qui vous a déplu que de vos coups de cœur.";
    } elseif ($next && $toNext !== null) {
        $nudge = sprintf("Encore %d analyse%s pour atteindre « %s ».", $toNext, $toNext > 1 ? 's' : '', $next[1]);
    } elseif ($next) {
        $nudge = "Notez aussi vos déceptions : c'est ce qui affine le plus votre séquence.";
    } else {
        $nudge = "Votre séquence est complète. Chaque analyse en affine encore les nuances.";
    }

    $axesDone    = $axisCounts === null ? RECO_UNLOCK_AXES : count(array_filter($axisCounts, fn($v) => $v > 0));
    $axesMissing = $axisCounts === null ? [] : array_keys(array_filter($axisCounts, fn($v) => $v <= 0));

    return [
        'unlocked'   => $n >= RECO_UNLOCK_NOTES && $liked >= RECO_UNLOCK_LIKED && $axesDone >= RECO_UNLOCK_AXES,
        'axes'       => $axesDone,
        'axes_missing' => $axesMissing,
        'n'          => $n,
        'liked'      => $liked,
        'deceptions' => $deceptions,
        'percent'    => $percent,
        'level'      => $level,
        'next'       => $next ? $next[1] : null,
        'to_next'    => $toNext,
        'nudge'      => $nudge,
    ];
}
