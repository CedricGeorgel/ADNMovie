<?php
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
            'name' => 'Complexité', 'short' => 'Complexité',
            'tiny' => 'Complex.',
            'neg' => 'Limpide', 'pos' => 'Complexe',
            'desc' => "L'effort demandé pour comprendre l'histoire : récit limpide ou puzzle exigeant.",
            'question' => "L'histoire est-elle simple à suivre ou complexe ?",
            'likeq' => "Ce niveau de complexité vous a-t-il plu ?",
        ],
        'previsibilite' => [
            'name' => 'Prévisibilité', 'short' => 'Prévisib.',
            'tiny' => 'Prévisib.',
            'neg' => 'Imprévisible', 'pos' => 'Prévisible',
            'desc' => "La part de surprise : retournements constants ou récit cousu de fil blanc.",
            'question' => "Peut-on deviner ce qui va se passer ?",
            'likeq' => "Ce niveau de prévisibilité vous a-t-il plu ?",
        ],
        'intensite' => [
            'name' => 'Charge émotionnelle', 'short' => 'Émotion',
            'tiny' => 'Émotion',
            'neg' => 'Distant', 'pos' => 'Bouleversant',
            'desc' => "La force des émotions mises en jeu : de la simple mécanique des faits à l'empathie profonde.",
            'question' => "À quel point les émotions sont-elles fortes ?",
            'likeq' => "Ce niveau d'émotion vous a-t-il plu ?",
        ],
        'malaise' => [
            'name' => 'Malaise', 'short' => 'Malaise',
            'tiny' => 'Malaise',
            'neg' => 'Réconfortant', 'pos' => 'Dérangeant',
            'desc' => "Le degré d'inconfort : un cocon rassurant ou une expérience abrasive.",
            'question' => "Est-ce plutôt réconfortant ou dérangeant ?",
            'likeq' => "Ce niveau de malaise vous a-t-il plu ?",
        ],
        'stylisation' => [
            'name' => 'Stylisation', 'short' => 'Stylisation',
            'tiny' => 'Stylisé',
            'neg' => 'Brut / naturaliste', 'pos' => 'Très stylisé',
            'desc' => "Le degré de recherche visuelle : capture brute du réel ou composition travaillée.",
            'question' => "L'image est-elle brute et naturelle, ou très composée ?",
            'likeq' => "Cette stylisation vous a-t-elle plu ?",
        ],
        'dynamique' => [
            'name' => 'Dynamique', 'short' => 'Dynamique',
            'tiny' => 'Dynamique',
            'neg' => 'Contemplatif', 'pos' => 'Haletant',
            'desc' => "Le rythme du récit : contemplation lente ou cadence effrénée.",
            'question' => "Quel est le rythme du récit ?",
            'likeq' => "Ce rythme vous a-t-il plu ?",
        ],
        'depaysement' => [
            'name' => 'Dépaysement', 'short' => 'Dépaysement',
            'tiny' => 'Dépays.',
            'neg' => 'Familier', 'pos' => 'Dépaysant',
            'desc' => "La capacité à transporter ailleurs : un univers familier ou une invitation au voyage.",
            'question' => "À quel point cela emmène-t-il ailleurs ?",
            'likeq' => "Ce niveau de dépaysement vous a-t-il plu ?",
        ],
        'coherence' => [
            'name' => 'Ancrage dans le réel', 'short' => 'Ancrage réel',
            'tiny' => 'Ancrage',
            'neg' => 'Hors du réel', 'pos' => 'Ancré dans le réel',
            'desc' => "La cohérence avec le monde réel : univers imaginaire ou récit qui pourrait être vrai.",
            'question' => "Ce qui est raconté pourrait-il arriver dans le monde réel ?",
            'likeq' => "Ce niveau d'ancrage dans le réel vous a-t-il plu ?",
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
