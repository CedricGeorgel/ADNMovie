<?php
/**
 * RECOMMENDATION_LOGIC.PHP — « Résonances » films et séries (page recommendations.php).
 *
 * Moteur : voisins notés (voir reco_predict() dans similarity_core.php). Un contenu est proposé s'il
 * ressemble à des contenus que le spécimen a notés ET aimés ; un contenu loin de tout ce qu'il a vu
 * n'est pas proposé. Une partie des cartes est de l'exploration (« cheval de Troie », reco_explore()) :
 * genre jamais noté, ADN proche de ce qu'il aime. Elle n'est JAMAIS signalée au spécimen (ni badge,
 * ni raison) : seule la colonne is_exploration la trace. Même moteur pour shoot.php.
 *
 * Les résonances sont mémorisées dans recommendation_feedback (movie_id > 0 = film, < 0 = −tmdb série)
 * et ne sont recalculées qu'au recalibrage, après une note, un « pas intéressé », etc.
 */

require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/similarity_logic.php';

const RECO_LIMIT   = 6;

// ─────────────────────────────────────────────────────────────────────────────
// RÉSONANCES (moteur « voisins notés »)
// ─────────────────────────────────────────────────────────────────────────────

/** Pool sim_load_pool() indexé par clé ('movie:<tmdb>' / 'tv:<id local>'), une fois par requête. */
function reco_pool_index(): array {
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
function reco_neighbours(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];

    $pool = reco_pool_index();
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

/** Pourcentage « MATCH » affiché (50 à 99 %) pour un score de résonance. */
function reco_match_percent(float $score): int {
    return (int)min(99, max(50, round(50 + $score * 49)));
}

/** Nombre de cartes d'exploration : taux d'exploration du spécimen (users.exploration_rate), au moins 1. */
function _reco_explore_slots(string $userId, int $limit): int {
    $rate = (float)(db_fetch_one('SELECT exploration_rate FROM users WHERE id = ?', [$userId])['exploration_rate'] ?? 0.15);
    return max(1, min($limit - 1, (int)round($limit * $rate)));
}

/**
 * Calcule et mémorise les résonances d'un type ('movie' | 'tv').
 * Peut en renvoyer moins que $limit : mieux vaut 3 justes que 6 dont 3 fausses.
 * Les cartes d'exploration sont glissées en 3e / 5e position, sans aucun signe distinctif.
 */
function _reco_compute_and_persist(string $userId, string $type, int $limit): array {
    $neighbours = reco_neighbours($userId);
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
    $candidates = array_filter(reco_pool_index(), $keep);

    // Résonances classiques + exploration (qui ne reprend pas les classiques retenues)
    $slots   = _reco_explore_slots($userId, $limit);
    $main    = reco_rank($candidates, $neighbours, $limit);
    $explore = reco_explore($candidates, $neighbours, $slots, array_slice($main, 0, $limit - $slots));
    $ordered = array_slice($main, 0, $limit - count($explore));
    foreach ($explore as $i => $e) {
        $e['is_exploration'] = true;
        array_splice($ordered, min(2 + 2 * $i, count($ordered)), 0, [$e]);
    }

    $final = [];
    foreach ($ordered as $c) {
        $isExplo = !empty($c['is_exploration']);
        $anchor  = $c['reco']['anchor'] !== null ? $neighbours[$c['reco']['anchor']] : null;
        $final[] = [
            'id'             => (int)$c['id'],
            'title'          => $c['title'],
            'poster'         => $c['poster'],
            'year'           => $c['year'],
            'score'          => max(0.0, min(1.0, $c['reco']['score'])),
            'is_exploration' => $isExplo,
            // Mémorisée pour le débogage seulement : jamais affichée (voir recommendations.php)
            'reason'         => $anchor ? ($isExplo ? 'Exploration depuis « ' : 'Proche de « ') . $anchor['title'] . ' »' : '',
        ];
    }

    // Persistance : remplace les résonances actives de ce type
    $sign = $type === 'movie' ? 'movie_id > 0' : 'movie_id < 0';
    db_execute("UPDATE recommendation_feedback SET is_active = 0 WHERE user_id = ? AND {$sign} AND is_active = 1", [$userId]);
    foreach ($final as $pos => $reco) {
        db_execute(
            "INSERT INTO recommendation_feedback
                 (user_id, movie_id, recommended_at, score_at_reco, is_exploration, slot_position, is_active, outcome, reason_phrase)
             VALUES (?, ?, NOW(), ?, ?, ?, 1, 'pending', ?)
             ON DUPLICATE KEY UPDATE
                 recommended_at = NOW(), score_at_reco = VALUES(score_at_reco),
                 is_exploration = VALUES(is_exploration), slot_position = VALUES(slot_position),
                 is_active = 1, outcome = 'pending', outcome_at = NULL,
                 reason_phrase = VALUES(reason_phrase)",
            [$userId, $type === 'movie' ? $reco['id'] : -$reco['id'], $reco['score'], $reco['is_exploration'] ? 1 : 0, $pos, $reco['reason']]
        );
    }
    return $final;
}

/** Résonances films : mémorisées si présentes, sinon calculées. */
function getRecommendations(string $userId, int $limit = RECO_LIMIT): array {
    $active = db_fetch_all(
        "SELECT rf.movie_id, rf.score_at_reco, rf.is_exploration, rf.slot_position, rf.reason_phrase, m.title, m.poster, m.year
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
            'is_exploration' => (bool)$r['is_exploration'],
            'slot_position'  => (int)$r['slot_position'],
            'reason'         => $r['reason_phrase'] ?? '',
        ], $active);
    }
    return _reco_compute_and_persist($userId, 'movie', $limit);
}

/** Résonances séries : mémorisées si présentes, sinon calculées. */
function getSeriesRecommendations(string $userId, int $limit = RECO_LIMIT): array {
    $active = db_fetch_all(
        "SELECT rf.movie_id, rf.score_at_reco, rf.is_exploration, rf.slot_position, rf.reason_phrase, s.title, s.poster, s.year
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
            'is_exploration' => (bool)$r['is_exploration'],
            'slot_position'  => (int)$r['slot_position'],
            'reason'         => $r['reason_phrase'] ?? '',
        ], $active);
    }
    return _reco_compute_and_persist($userId, 'tv', $limit);
}
