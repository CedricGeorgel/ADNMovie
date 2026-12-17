<?php
require_once __DIR__ . '/i18n.php';
/**
 * FUNCTIONS/CRITERIA.PHP — Définition unique des 8 critères de l'ADN.
 *
 * Seul endroit où les noms, pôles, définitions et questions des critères sont écrits. Notation,
 * fiche, radar, carte de partage, graphiques, page Algorithme et JavaScript (window.ADN_CRITERIA)
 * en dépendent : pour changer un texte, on ne modifie que ce fichier.
 *
 * Principe : un critère DÉCRIT ce que l'œuvre EST (jamais ce qu'on en pense). Chaque membre la décrit
 * de façon subjective ; la moyenne de tous donne une mesure objective. Le goût du membre (« ça m'a plu /
 * déplu ») est une réponse distincte (voir rating_orientation()).
 *
 * Les identifiants (complexite, coherence…) sont stockés en base : ils ne changent jamais, seuls les
 * textes affichés peuvent évoluer. L'ordre est celui de la constante CRITERIA (ratings_logic.php).
 *
 *   name     nom complet            short    nom court (cartes, tableaux serrés)   tiny  abréviation (carte de partage)
 *   neg/pos  pôles du curseur (−10 / +10) : adjectifs, jamais de jugement de valeur
 *   desc     définition d'une phrase, décrit l'œuvre (jamais « votre »)
 *   question question posée pour placer le curseur (valable pour film, série, saison, épisode)
 *   likeq    question « goût » posée ensuite : ce niveau de ce critère a-t-il plu ?
 */

function criteria_defs(): array {
    static $defs = null;
    if ($defs !== null) return $defs;
    $defs = [
        'complexite' => [
            'name' => __('criteres.complexite'), 'short' => __('criteres.complexite'),
            'tiny' => __('criteres.complex'),
            'neg' => __('criteres.limpide'), 'pos' => __('criteres.complexe'),
            'desc' => __('criteres.effort_demande_comprendre_histoire'),
            'question' => __('criteres.histoire_simple_suivre_complexe'),
            'likeq' => __('criteres.niveau_complexite_plu'),
        ],
        'previsibilite' => [
            'name' => __('criteres.previsibilite'), 'short' => __('criteres.previsib'),
            'tiny' => __('criteres.previsib'),
            'neg' => __('criteres.imprevisible'), 'pos' => __('criteres.previsible'),
            'desc' => __('criteres.part_surprise_retournements'),
            'question' => __('criteres.peut_deviner_va_passer'),
            'likeq' => __('criteres.niveau_previsibilite_plu'),
        ],
        'intensite' => [
            'name' => __('criteres.charge_emotionnelle'), 'short' => __('commun.emotion'),
            'tiny' => __('commun.emotion'),
            'neg' => __('criteres.distant'), 'pos' => __('criteres.bouleversant'),
            'desc' => __('criteres.force_emotions_mises_jeu_simple'),
            'question' => __('criteres.quel_point_emotions_sont_elles'),
            'likeq' => __('criteres.niveau_emotion_plu'),
        ],
        'malaise' => [
            'name' => __('criteres.malaise'), 'short' => __('criteres.malaise'),
            'tiny' => __('criteres.malaise'),
            'neg' => __('criteres.reconfortant'), 'pos' => __('criteres.derangeant'),
            'desc' => __('criteres.degre_inconfort_cocon_rassurant'),
            'question' => __('criteres.plutot_reconfortant_derangeant'),
            'likeq' => __('criteres.niveau_malaise_plu'),
        ],
        'stylisation' => [
            'name' => __('criteres.stylisation'), 'short' => __('criteres.stylisation'),
            'tiny' => __('criteres.stylise'),
            'neg' => __('criteres.brut_naturaliste'), 'pos' => __('criteres.tres_stylise'),
            'desc' => __('criteres.degre_recherche_visuelle_capture'),
            'question' => __('criteres.image_brute_naturelle_tres_composee'),
            'likeq' => __('criteres.stylisation_plu'),
        ],
        'dynamique' => [
            'name' => __('criteres.dynamique'), 'short' => __('criteres.dynamique'),
            'tiny' => __('criteres.dynamique'),
            'neg' => __('criteres.contemplatif'), 'pos' => __('criteres.haletant'),
            'desc' => __('criteres.rythme_recit_contemplation_lente'),
            'question' => __('criteres.quel_rythme_recit'),
            'likeq' => __('criteres.rythme_plu'),
        ],
        'depaysement' => [
            'name' => __('criteres.depaysement'), 'short' => __('criteres.depaysement'),
            'tiny' => __('criteres.depays'),
            'neg' => __('criteres.familier'), 'pos' => __('criteres.depaysant'),
            'desc' => __('criteres.capacite_transporter_ailleurs'),
            'question' => __('criteres.quel_point_cela_emmene_ailleurs'),
            'likeq' => __('criteres.niveau_depaysement_plu'),
        ],
        'coherence' => [
            'name' => __('criteres.ancrage_dans_reel'), 'short' => __('criteres.ancrage_reel'),
            'tiny' => __('criteres.ancrage'),
            'neg' => __('criteres.hors_reel'), 'pos' => __('commun.ancre_dans_reel'),
            'desc' => __('criteres.coherence_monde_reel_univers'),
            'question' => __('criteres.raconte_pourrait_arriver_dans_monde'),
            'likeq' => __('criteres.niveau_ancrage_dans_reel_plu'),
        ],
    ];
    return $defs;
}

/** Une valeur (name, short, neg, pos…) pour chaque critère : [clé => valeur], dans l'ordre CRITERIA. */
function criteria_field(string $field = 'name'): array {
    $out = [];
    foreach (criteria_defs() as $key => $def) $out[$key] = $def[$field] ?? $key;
    return $out;
}

/** Nom d'un critère à partir de son identifiant (repli sur l'identifiant). */
function criterion_name(string $key, string $field = 'name'): string {
    return criteria_defs()[$key][$field] ?? $key;
}

/** Même chose, en liste ordonnée (radars, graphiques). */
function criteria_list(string $field = 'name'): array {
    return array_values(criteria_field($field));
}

/** Les définitions pour JavaScript : window.ADN_CRITERIA = {clé: {name, short, neg, pos…}}. */
function criteria_js_script(): string {
    return '<script>window.ADN_CRITERIA = ' . json_encode(criteria_defs(),
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';
}

/**
 * Choix pur (testable) du critère proposé.
 * @param array $userCounts    [criterio => nombre de notes du spécimen qui le décrivent]
 * @param array $contentCounts [criterio => nombre de descriptions humaines de ce contenu]
 * @param array $filled        critères déjà décrits par le spécimen pour ce contenu (on ne les propose pas)
 * @param int   $seed          départage stable (ex. id du contenu) : les critères tournent d'un contenu à l'autre
 * @return array|null ['key', 'reason' => 'user'|'content'|'rotation']
 */
function rating_pick_axis(array $userCounts, array $contentCounts, array $filled, int $seed): ?array {
    $all  = array_keys(criteria_defs());
    $free = array_values(array_diff($all, $filled));
    if (!$free) return null;
    $uc = fn($c) => (int)($userCounts[$c] ?? 0);
    $pick = function (array $keys) use ($seed) {   // départage stable, qui varie d'un contenu à l'autre
        sort($keys);
        return $keys[abs($seed) % count($keys)];
    };

    // 1. rarement décrit par le spécimen : ≤ 40 % de sa moyenne (et au plus 2 si la moyenne est faible)
    $avg  = array_sum(array_map($uc, $all)) / count($all);
    $rare = array_filter($free, fn($c) => $uc($c) <= max(2, 0.4 * $avg));
    if ($rare) {
        $min = min(array_map($uc, $rare));
        return ['key' => $pick(array_values(array_filter($rare, fn($c) => $uc($c) === $min))), 'reason' => 'user'];
    }
    // 2. personne ne l'a encore décrit pour ce contenu
    $unseen = array_values(array_filter($free, fn($c) => (int)($contentCounts[$c] ?? 0) === 0));
    if ($unseen) return ['key' => $pick($unseen), 'reason' => 'content'];

    // 3. le moins décrit par le spécimen
    $min = min(array_map($uc, $free));
    return ['key' => $pick(array_values(array_filter($free, fn($c) => $uc($c) === $min))), 'reason' => 'rotation'];
}
