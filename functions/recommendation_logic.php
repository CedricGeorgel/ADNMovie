<?php
/**
 * RECOMMENDATION_LOGIC.PHP — « Résonances » films et séries (page recommendations.php).
 *
 * Moteur : voisins notés (voir reco_predict() dans similarity_core.php). Un contenu est proposé s'il
 * ressemble à des contenus que le spécimen a notés ET aimés ; un contenu loin de tout ce qu'il a vu
 * n'est pas proposé. Plus d'exploration (slot « au-delà de vos certitudes ») ni d'affinités de genre.
 *
 * Les résonances sont mémorisées dans recommendation_feedback (movie_id > 0 = film, < 0 = −tmdb série)
 * et ne sont recalculées qu'au recalibrage, après une note, un « pas intéressé », etc.
 */

require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/similarity_logic.php';

const RECO_LIMIT   = 6;

// ─────────────────────────────────────────────────────────────────────────────
// Ancien score « profil moyen » — utilisé UNIQUEMENT par shoot.php.
// Ne plus s'en servir pour les recommandations : chaque critère sature à 0, donc un contenu opposé
// sur un critère (malaise) ne perd que 1/8 du score (cas « Shrek chez un fan d'horreur »).
// ─────────────────────────────────────────────────────────────────────────────

// ── Lissage bayésien ─────────────────────────────────────────────────────────
const BAYESIAN_M = 5.0;
const BAYESIAN_C = 0.0; 

// ── V3 : Paramètres de Variance ──────────────────────────────────────────────
const VARIANCE_SMOOTHING = 0.75; // Évite l'exigence infinie (division par zéro)

// ── Saillance ────────────────────────────────────────────────────────────────
const SALIENCY_THRESHOLD  = 2.0;
const SALIENCY_WEIGHT_MAX = 0.35;

// ── Axes à veto de tolérance (Sécurité Viscérale) ────────────────────────────
const TOLERANCE_AXES  = ['malaise'];
const TOLERANCE_VETO  = 0.15;  
const TOLERANCE_MIN   = 5.0;   

/**
 * V3 : Score par Probabilité Gaussienne.
 * Calcule si le film "rentre" dans la zone de confort (ou d'éclectisme) de l'utilisateur.
 */
function calculateSimilarityWithReasons(array $userDnaData, array $movieDnaMap): array {
    $baseTotal      = 0.0;
    $saliencyTotal  = 0.0;
    $criteriaCount  = 0;
    $userSalientCount = 0;
    $contributions  = [];

    foreach ($userDnaData as $criterion => $uData) {
        if (!isset($movieDnaMap[$criterion])) continue;

        $userAvg = (float)$uData['avg'];
        $userVar = (float)$uData['var'];
        $userMin = (float)($uData['min'] ?? -10);
        $userMax = (float)($uData['max'] ?? 10);

        $rawAvg     = (float)$movieDnaMap[$criterion]['avg'];
        $sampleSize = (int)($movieDnaMap[$criterion]['sample_size'] ?? 1);

        // Lissage Bayésien du film
        $filmAvg = ($sampleSize * $rawAvg + BAYESIAN_M * BAYESIAN_C) / ($sampleSize + BAYESIAN_M);

        // --- V3 : LOGIQUE DE LA CLOCHE DE GAUSS ---
        // Formule : Proximity = e^( -(film - user)^2 / (2 * (var + smooth)) )
        $varianceFactor = 2 * ($userVar + VARIANCE_SMOOTHING);
        $diffSq         = pow($filmAvg - $userAvg, 2);
        $proximity      = exp(-$diffSq / $varianceFactor);

        // Veto Historique : Si le film sort violemment des bornes min/max connues
        if ($filmAvg < ($userMin - 2) || $filmAvg > ($userMax + 2)) {
            $proximity *= 0.5; // On pénalise ce qui est "trop" inconnu
        }

        // Veto de Sécurité (Malaise)
        if (in_array($criterion, TOLERANCE_AXES)) {
            if (abs($userAvg) > TOLERANCE_MIN && abs($filmAvg) > TOLERANCE_MIN && ($userAvg * $filmAvg) < 0) {
                $proximity *= TOLERANCE_VETO;
            }
        }

        $baseTotal += $proximity;
        $criteriaCount++;

        // Saillance (Traits de caractère)
        $userSalient = abs($userAvg) > SALIENCY_THRESHOLD;
        $filmSalient = abs($filmAvg) > SALIENCY_THRESHOLD;
        $sameSign    = ($userAvg * $filmAvg) > 0;

        if ($userSalient) $userSalientCount++;

        $saliencyBonus = 0.0;
        if ($userSalient && $filmSalient && $sameSign) {
            $saliencyBonus = min(abs($userAvg), abs($filmAvg)) / 10.0;
        }
        $saliencyTotal += $saliencyBonus;

        $totalContrib = $proximity + $saliencyBonus;
        if ($proximity > 0.2 || $saliencyBonus > 0.05) {
            $contributions[] = [
                'criterio'     => $criterion,
                'contribution' => $totalContrib,
                'user_val'     => $userAvg,
                'film_val'     => $filmAvg,
            ];
        }
    }

    $score = 0.0;
    if ($criteriaCount > 0) {
        $saliencyRatio  = $userSalientCount / $criteriaCount;
        $saliencyWeight = $saliencyRatio * SALIENCY_WEIGHT_MAX;

        $normalizedBase     = $baseTotal / $criteriaCount;
        $normalizedSaliency = $saliencyTotal / $criteriaCount;

        $score = $normalizedBase * (1.0 - $saliencyWeight) + $normalizedSaliency * $saliencyWeight;
    }

    usort($contributions, fn($a, $b) => $b['contribution'] <=> $a['contribution']);

    return [
        'score'   => $score,
        'reasons' => array_slice($contributions, 0, 3),
    ];
}

/**
 * Construit le format userDna [criterio => [avg, var, min, max]]
 * depuis user_dna ou user_series_dna.
 */
function buildDnaFromTable(string $userId, string $table): array {
    $rows = db_fetch_all(
        "SELECT criterio, avg_score, variance, min_score, max_score FROM {$table} WHERE user_id = ?",
        [$userId]
    );
    if (empty($rows)) return [];
    $dna = [];
    foreach ($rows as $row) {
        $dna[$row['criterio']] = [
            'avg' => (float)$row['avg_score'],
            'var' => (float)$row['variance'],
            'min' => (float)$row['min_score'],
            'max' => (float)$row['max_score'],
        ];
    }
    return $dna;
}

// ─────────────────────────────────────────────────────────────────────────────
// RÉSONANCES (moteur « voisins notés »)
// ─────────────────────────────────────────────────────────────────────────────

/** Pool sim_load_pool() indexé par clé ('movie:<tmdb>' / 'tv:<id local>'), une fois par requête. */
function _reco_pool_index(): array {
    static $idx = null;
    if ($idx === null) {
        $idx = [];
        foreach (sim_load_pool() as $item) $idx[$item['key']] = $item;
    }
    return $idx;
}

/**
 * Contenus notés par le spécimen (films ET séries) avec leur appréciation : ce sont les « voisins »
 * auxquels on compare chaque candidat. Un film peut donc être recommandé grâce aux séries notées
 * (et inversement) : c'est ce qui remplace l'ancien repli « ADN séries » quand il y a peu de films notés.
 */
function _reco_neighbours(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];

    $pool = _reco_pool_index();
    $out  = [];
    foreach (db_fetch_all('SELECT movie_id, like_score FROM ratings WHERE user_id = ? AND like_score IS NOT NULL', [$userId]) as $r) {
        $item = $pool['movie:' . (int)$r['movie_id']] ?? null;
        if ($item) $out[] = $item + ['like' => (int)$r['like_score']];
    }
    foreach (db_fetch_all('SELECT series_id, like_score FROM series_ratings WHERE user_id = ? AND like_score IS NOT NULL', [$userId]) as $r) {
        $item = $pool['tv:' . (int)$r['series_id']] ?? null;
        if ($item) $out[] = $item + ['like' => (int)$r['like_score']];
    }
    return $cache[$userId] = $out;
}

/**
 * Calcule et mémorise les résonances d'un type ('movie' | 'tv').
 * Peut en renvoyer moins que $limit : mieux vaut 3 justes que 6 dont 3 fausses.
 */
function _reco_compute_and_persist(string $userId, string $type, int $limit): array {
    $neighbours = _reco_neighbours($userId);
    if (empty($neighbours)) return [];

    // Exclusions : déjà noté / vu + « pas intéressé »
    if ($type === 'movie') {
        $seen    = array_map('intval', array_column(db_fetch_all('SELECT movie_id FROM ratings WHERE user_id = ?', [$userId]), 'movie_id'));
        $skipped = array_map('intval', array_column(db_fetch_all(
            "SELECT movie_id FROM recommendation_feedback WHERE user_id = ? AND movie_id > 0 AND outcome = 'skipped'", [$userId]), 'movie_id'));
        $exclSeen = array_flip($seen);
        $exclSkip = array_flip($skipped);
        $keep = fn($c) => $c['type'] === 'movie' && !isset($exclSeen[$c['id']]) && !isset($exclSkip[$c['id']]);
    } else {
        $seen    = array_map('intval', array_column(db_fetch_all('SELECT series_id FROM series_ratings WHERE user_id = ?', [$userId]), 'series_id'));
        $skipped = array_map(fn($v) => abs((int)$v), array_column(db_fetch_all(
            "SELECT movie_id FROM recommendation_feedback WHERE user_id = ? AND movie_id < 0 AND outcome = 'skipped'", [$userId]), 'movie_id'));
        $exclSeen = array_flip($seen);      // id local
        $exclSkip = array_flip($skipped);   // tmdb
        $keep = fn($c) => $c['type'] === 'tv' && !isset($exclSeen[$c['local_id']]) && !isset($exclSkip[$c['id']]);
    }
    $candidates = array_filter(_reco_pool_index(), $keep);

    $final = [];
    foreach (reco_rank($candidates, $neighbours, $limit) as $c) {
        $anchor = $c['reco']['anchor'] !== null ? $neighbours[$c['reco']['anchor']] : null;
        $final[] = [
            'id'             => (int)$c['id'],
            'title'          => $c['title'],
            'poster'         => $c['poster'],
            'year'           => $c['year'],
            'score'          => max(0.0, min(1.0, $c['reco']['score'])),
            'is_exploration' => false,
            'reason'         => $anchor ? 'Résonne avec « ' . $anchor['title'] . ' », que vous avez aimé' : '',
        ];
    }

    // Persistance : remplace les résonances actives de ce type
    $sign = $type === 'movie' ? 'movie_id > 0' : 'movie_id < 0';
    db_execute("UPDATE recommendation_feedback SET is_active = 0 WHERE user_id = ? AND {$sign} AND is_active = 1", [$userId]);
    foreach ($final as $pos => $reco) {
        db_execute(
            "INSERT INTO recommendation_feedback
                 (user_id, movie_id, recommended_at, score_at_reco, is_exploration, slot_position, is_active, outcome, reason_phrase)
             VALUES (?, ?, NOW(), ?, 0, ?, 1, 'pending', ?)
             ON DUPLICATE KEY UPDATE
                 recommended_at = NOW(), score_at_reco = VALUES(score_at_reco),
                 is_exploration = 0, slot_position = VALUES(slot_position),
                 is_active = 1, outcome = 'pending', outcome_at = NULL,
                 reason_phrase = VALUES(reason_phrase)",
            [$userId, $type === 'movie' ? $reco['id'] : -$reco['id'], $reco['score'], $pos, $reco['reason']]
        );
    }
    return $final;
}

/** Résonances films : mémorisées si présentes, sinon calculées. */
function getRecommendations(string $userId, int $limit = RECO_LIMIT): array {
    $active = db_fetch_all(
        "SELECT rf.movie_id, rf.score_at_reco, rf.slot_position, rf.reason_phrase, m.title, m.poster, m.year
         FROM recommendation_feedback rf
         JOIN movies m ON m.tmdb_id = rf.movie_id
         WHERE rf.user_id = ? AND rf.movie_id > 0 AND rf.is_active = 1 AND rf.outcome = 'pending'
         ORDER BY rf.slot_position ASC
         LIMIT " . (int)$limit,
        [$userId]
    );
    if (!empty($active)) {
        return array_map(fn($r) => [
            'id'             => (int)$r['movie_id'],
            'title'          => $r['title'],
            'poster'         => $r['poster'],
            'year'           => $r['year'],
            'score'          => (float)$r['score_at_reco'],
            'is_exploration' => false,
            'slot_position'  => (int)$r['slot_position'],
            'reason'         => $r['reason_phrase'] ?? '',
        ], $active);
    }
    return _reco_compute_and_persist($userId, 'movie', $limit);
}

/** Résonances séries : mémorisées si présentes, sinon calculées. */
function getSeriesRecommendations(string $userId, int $limit = RECO_LIMIT): array {
    $active = db_fetch_all(
        "SELECT rf.movie_id, rf.score_at_reco, rf.slot_position, rf.reason_phrase, s.title, s.poster, s.year
         FROM recommendation_feedback rf
         JOIN series s ON s.tmdb_id = -rf.movie_id
         WHERE rf.user_id = ? AND rf.movie_id < 0 AND rf.is_active = 1 AND rf.outcome = 'pending'
         ORDER BY rf.slot_position ASC
         LIMIT " . (int)$limit,
        [$userId]
    );
    if (!empty($active)) {
        return array_map(fn($r) => [
            'id'             => (int)abs($r['movie_id']),
            'title'          => $r['title'],
            'poster'         => $r['poster'],
            'year'           => $r['year'],
            'score'          => (float)$r['score_at_reco'],
            'is_exploration' => false,
            'slot_position'  => (int)$r['slot_position'],
            'reason'         => $r['reason_phrase'] ?? '',
        ], $active);
    }
    return _reco_compute_and_persist($userId, 'tv', $limit);
}
