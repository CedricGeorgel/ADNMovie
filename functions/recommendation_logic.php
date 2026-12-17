<?php
/**
 * RECOMMENDATION_LOGIC.PHP — « Résonances » films et séries (page recommendations.php).
 *
 * Moteur : voisins notés (voir reco_predict() dans similarity_core.php). Un contenu est proposé s'il
 * ressemble à des contenus que le spécimen a notés ET aimés, et s'il va dans le sens de son goût appris
 * (les critères qui font monter SES notes, reco_taste_model). Ses notes sont lues par rapport à sa médiane.
 * Une partie des cartes est de l'exploration (« cheval de Troie », reco_explore()) : genre jamais noté,
 * ADN proche de ce qu'il aime. Elle n'est JAMAIS signalée au spécimen (ni badge, ni raison) : seule la
 * colonne is_exploration la trace.
 *
 * Mode « Uniquement depuis mes abonnements » : même calcul restreint aux contenus disponibles sur ses
 * plateformes (getRecommendationsOnPlatforms), calculé à la volée et non mémorisé.
 *
 * Les résonances sont mémorisées dans recommendation_feedback (movie_id > 0 = film, < 0 = −tmdb série)
 * et ne sont recalculées qu'au recalibrage, après une note, un « pas intéressé », etc.
 *
 * Laboratoire de mutation (mutations_logic.php) : pendant une mutation active (24 h), les résonances de
 * cet ADN sont calculées à la volée avec les mutagènes et NE SONT PAS mémorisées (la liste « réelle »
 * et les statistiques du moteur restent intactes). Après une purge CAS9, les notes antérieures à la purge
 * ne comptent plus comme voisins.
 */

require_once __DIR__ . '/../functions/core_db.php';
require_once __DIR__ . '/similarity_logic.php';
require_once __DIR__ . '/mutations_logic.php';

const RECO_LIMIT   = 6;

// ─────────────────────────────────────────────────────────────────────────────
// RÉSONANCES (moteur « voisins notés »)
// ─────────────────────────────────────────────────────────────────────────────

/** Pool sim_load_pool() indexé par clé ('movie:<tmdb>' / 'tv:<id local>'), une fois par requête. */
function reco_pool_index(): array {
    static $idx = null;
    if ($idx === null) {
        $idx = [];
        // + critère caché « notoriété » (goût appris : préfère-t-il le confidentiel ou le blockbuster ?)
        foreach (sim_load_pool() as $item) $idx[$item['key']] = reco_with_hidden_fame($item);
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
    // Purge CAS9 : seules les notes postérieures à la purge de cet ADN comptent
    $sinceFilm  = mut_purged_at($userId, 'film');
    $sinceSerie = mut_purged_at($userId, 'serie');
    foreach (db_fetch_all('SELECT movie_id, like_score FROM ratings WHERE user_id = ? AND like_score IS NOT NULL'
                          . ($sinceFilm ? ' AND rated_at >= ?' : ''), $sinceFilm ? [$userId, $sinceFilm] : [$userId]) as $r) {
        $item = $pool['movie:' . (int)$r['movie_id']] ?? null;
        if ($item) $out[] = $item + ['like' => (int)$r['like_score']];
    }
    foreach (db_fetch_all('SELECT series_id, like_score FROM series_ratings WHERE user_id = ? AND like_score IS NOT NULL'
                          . ($sinceSerie ? ' AND rated_at >= ?' : ''), $sinceSerie ? [$userId, $sinceSerie] : [$userId]) as $r) {
        $item = $pool['tv:' . (int)$r['series_id']] ?? null;
        if ($item) $out[] = $item + ['like' => (int)$r['like_score']];
    }
    // Appréciations lues par rapport à SA médiane (un 3 n'est pas « aimé » pour qui note autour de 4)
    return $cache[$userId] = reco_relative_likes($out);
}

/**
 * Voisins tels qu'ils étaient à une date (Rétromutation, mutagène GN-04) : notes antérieures seulement,
 * purge comprise (revenir en arrière, c'est aussi revenir avant la purge).
 */
function reco_neighbours_until(string $userId, string $until): array {
    $pool = reco_pool_index();
    $out  = [];
    foreach (db_fetch_all('SELECT movie_id, like_score FROM ratings WHERE user_id = ? AND like_score IS NOT NULL AND rated_at <= ?', [$userId, $until]) as $r) {
        $item = $pool['movie:' . (int)$r['movie_id']] ?? null;
        if ($item) $out[] = $item + ['like' => (int)$r['like_score']];
    }
    foreach (db_fetch_all('SELECT series_id, like_score FROM series_ratings WHERE user_id = ? AND like_score IS NOT NULL AND rated_at <= ?', [$userId, $until]) as $r) {
        $item = $pool['tv:' . (int)$r['series_id']] ?? null;
        if ($item) $out[] = $item + ['like' => (int)$r['like_score']];
    }
    return reco_relative_likes($out);
}

/**
 * Combien de notes du spécimen décrivent chaque critère (films + séries) : [criterio => n], 0 si jamais décrit.
 * Sert au déverrouillage (les 8 critères doivent avoir été décrits au moins une fois).
 */
function reco_user_axis_counts(string $userId): array {
    $counts = array_fill_keys(CRITERIA, 0);
    foreach (['ratings', 'series_ratings'] as $table) {
        foreach (db_fetch_all("SELECT scores FROM {$table} WHERE user_id = ? AND scores IS NOT NULL", [$userId]) as $r) {
            $s = json_decode((string)$r['scores'], true) ?: [];
            foreach (CRITERIA as $c) if (isset($s[$c]) && $s[$c] !== null && $s[$c] !== '') $counts[$c]++;
        }
    }
    return $counts;
}

/**
 * Pourcentage « MATCH » affiché (55 à 95 %). Le score mémorisé est RELATIF au meilleur candidat du
 * spécimen (1 = sa meilleure résonance) : l'échelle brute dépend trop de sa façon de noter.
 */
function reco_match_percent(float $score): int {
    return (int)min(95, max(55, round(55 + $score * 40)));
}

/**
 * Radar du spécimen (ADN films, sinon séries) pour reco_profile_fit : [criterio => ['avg', 'var']].
 * Vide s'il n'a pas assez de critères : l'accord au profil est alors neutre.
 */
function reco_profile(string $userId): array {
    static $cache = [];
    if (isset($cache[$userId])) return $cache[$userId];
    foreach (['user_dna', 'user_series_dna'] as $table) {
        $rows = db_fetch_all("SELECT criterio, avg_score, variance, vote_count FROM {$table} WHERE user_id = ?", [$userId]);
        if (count($rows) >= SIM_MIN_CRITERIA) {
            $profile = [];
            foreach ($rows as $r) $profile[$r['criterio']] = ['avg' => (float)$r['avg_score'], 'var' => (float)$r['variance'], 'n' => (int)$r['vote_count']];
            return $cache[$userId] = $profile;
        }
    }
    return $cache[$userId] = [];
}

/** Abonnements du spécimen (ids de providers TMDB). */
function reco_user_platforms(string $userId): array {
    $u = db_fetch_one('SELECT user_platforms FROM users WHERE id = ?', [$userId]);
    return array_values(array_unique(array_map('intval', json_decode($u['user_platforms'] ?? '[]', true) ?: [])));
}

/** Clés du pool ('movie:<tmdb>', 'tv:<id local>') disponibles en streaming (flatrate) sur ces plateformes. */
function reco_platform_keys(array $platformIds): array {
    if (!$platformIds) return [];
    $wanted = array_flip($platformIds);
    $keys = [];
    foreach ([['movie', 'SELECT tmdb_id AS k, providers_data FROM movies'], ['tv', 'SELECT id AS k, providers_data FROM series']] as [$type, $sql]) {
        foreach (db_fetch_all($sql . " WHERE providers_data IS NOT NULL AND providers_data <> '[]'") as $r) {
            $data = json_decode((string)$r['providers_data'], true) ?: [];
            foreach ($data['flatrate'] ?? [] as $p) {
                if (isset($wanted[(int)($p['provider_id'] ?? 0)])) { $keys[$type . ':' . (int)$r['k']] = true; break; }
            }
        }
    }
    return $keys;
}

/** Réglages personnels du moteur : goût appris (critères qui comptent + direction), sagas notées, radar si activé. */
function reco_user_options(string $userId, array $neighbours): array {
    $opt = reco_options_from_neighbours($neighbours);
    if (RECO_PROFILE_POWER > 0) $opt['profile'] = reco_profile($userId);   // radar affiché : désactivé par défaut
    return $opt;
}

/** Nombre de cartes d'exploration : taux d'exploration du spécimen (users.exploration_rate), au moins 1. */
function _reco_explore_slots(string $userId, int $limit): int {
    $rate = (float)(db_fetch_one('SELECT exploration_rate FROM users WHERE id = ?', [$userId])['exploration_rate'] ?? 0.15);
    return max(1, min($limit - 1, (int)round($limit * $rate)));
}

/**
 * Sélectionne les résonances d'un type ('movie' | 'tv'), sans rien écrire.
 * Peut en renvoyer moins que $limit : mieux vaut 3 justes que 6 dont 3 fausses.
 * Cartes spéciales (exploration, une « série B ») mêlées aux autres : les 6 cartes sont mélangées, sans signe distinctif.
 *
 * @param array|null $onlyKeys si fourni, ne garde que ces clés du pool (ex. contenus sur les abonnements)
 * @param bool $mutate applique la mutation active de cet ADN (false : liste « réelle », celle qu'on mémorise)
 */
function _reco_select(string $userId, string $type, int $limit, ?array $onlyKeys = null, bool $mutate = true): array {
    $neighbours = reco_neighbours($userId);
    $muts = $mutate ? mut_active($userId, $type === 'movie' ? 'film' : 'serie') : [];
    if (empty($neighbours) && !$muts) return [];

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
    $candidates = array_filter(reco_pool_index(), fn($c) => $keep($c) && ($onlyKeys === null || isset($onlyKeys[$c['key']])));

    // Mutation active : voisins transformés (AX, GN) et candidats filtrés (FL) avant le calcul
    $mx = ['explore_factor' => 1.0, 'serie_b' => 1, 'synthetic' => false, 'silenced' => [], 'dampened' => [], 'author' => null];
    if ($muts) [$neighbours, $candidates, $mx] = mut_apply_to_engine($userId, $type, $muts, $neighbours, $candidates, reco_pool_index());
    if (empty($neighbours)) return [];

    // Résonances classiques + exploration (qui ne reprend pas les classiques retenues) + une « série B ».
    // Goût appris : quels critères font monter / baisser SES notes (voir reco_learn_weights).
    $opt     = reco_user_options($userId, $neighbours);
    if ($mx['synthetic']) {   // Génome de synthèse : un seul voisin, rien à apprendre
        $opt['weights'] = []; $opt['taste_model'] = []; $opt['k'] = 1; $opt['close_n'] = 1;
    }
    foreach ($mx['silenced'] as $axis) {   // Silenceur : l'axe sort du calcul
        $opt['weights'][$axis] = 0.0;
        unset($opt['taste_model'][$axis]);
    }
    foreach ($mx['dampened'] ?? [] as $axis) {   // effet secondaire de l'Allèle miroir : l'axe lié compte moitié moins
        if (isset($opt['weights'][$axis])) $opt['weights'][$axis] *= 0.5;
        if (isset($opt['taste_model'][$axis])) $opt['taste_model'][$axis] *= 0.5;
    }
    $sameType = array_filter($neighbours, fn($n) => ($n['type'] ?? 'movie') === $type);
    // Plafond par genre calibré sur ce qu'il aime DANS CE TYPE ; sans assez de notes de ce type, pas de plafond
    if (count($sameType) >= RECO_EXPLORE_MIN_TYPE_NOTES) $opt['genre_caps'] = reco_genre_caps($sameType, $limit);
    $slots   = min($limit - 1, (int)round(_reco_explore_slots($userId, $limit) * $mx['explore_factor']));
    $scored  = reco_score_candidates($candidates, $neighbours, $opt);   // un seul passage sur le catalogue
    $main    = reco_rank_scored($scored, $limit, $opt);
    $best    = $main[0]['reco']['score'] ?? 0.0;
    // Empreinte d'auteur (mutagène FL-02) : ses films non vus prennent des places, ceux qui résonnent le plus
    // d'abord ; elles passent avant l'exploration et la série B
    $author = [];
    if (!empty($mx['author'])) {
        $isHis = fn($c) => sim_normalize_people($c['people'] ?? null) === $mx['author']['who'];
        $want  = $mx['author']['slots'] - count(array_filter(array_slice($main, 0, $limit - $mx['author']['slots']), $isHis));
        $top   = array_flip(array_column(array_slice($main, 0, $limit - $mx['author']['slots']), 'key'));
        foreach ($scored as $c) {
            if (count($author) >= $want) break;
            if (!$isHis($c) || isset($top[$c['key']])) continue;
            $c['is_author'] = true;
            $author[] = $c;
        }
        $slots = max(0, min($slots, $limit - 1 - count($author)));
    }
    // Exploration : au moins RECO_EXPLORE_MIN_RATIO du meilleur score classique (un cheval de Troie, pas un pis-aller)
    // Explorer seulement un type qu'il connaît assez : sinon l'exploration d'un cinéphile tombe sur n'importe quelle série
    $explore = count($sameType) < RECO_EXPLORE_MIN_TYPE_NOTES ? [] :
               reco_explore($candidates, $neighbours, $slots, array_merge(array_slice($main, 0, $limit - $slots - count($author)), $author),
                            $opt + ['min_score' => $best * RECO_EXPLORE_MIN_RATIO]);
    foreach ($explore as &$e) $e['is_exploration'] = true;
    unset($e);
    // Série B : 1 place pour un film modeste qui résonne fort (sinon la place revient aux classiques)
    // Souche B (mutagène FL-04) : deux places au lieu d'une
    $specials = array_merge($author, $explore);
    for ($b = 0; $b < $mx['serie_b']; $b++) {
        $keepN  = $limit - count($specials) - 1;
        $serieB = $keepN > 0 ? reco_pick_serie_b($scored, array_merge(array_slice($main, 0, $keepN), $specials), $opt['genre_caps'] ?? null) : null;
        if (!$serieB) break;
        $serieB['is_serie_b'] = true;
        $specials[] = $serieB;
    }
    $specialKeys = array_flip(array_column($specials, 'key'));   // pas de doublon avec une place spéciale
    $mainKeep = array_slice(array_values(array_filter($main, fn($c) => !isset($specialKeys[$c['key']]))), 0, $limit - count($specials));
    // Les 6 cartes sont MÉLANGÉES : ni la position ni un % plus bas ne trahissent l'exploration ou la série B.
    // Hasard fixe par spécimen et par jour : l'ordre ne bouge pas au rechargement, y compris en mode
    // « abonnements » (calculé à chaque affichage, non mémorisé).
    $seed = crc32($userId . '|' . $type . '|' . date('Y-m-d') . '|' . ($onlyKeys === null ? 'tout' : 'abos') . ($muts ? '|mut' : ''));
    $rand = function (int $min, int $max) use (&$seed): int {
        $seed = ($seed * 1103515245 + 12345) & 0x7fffffff;
        return $min + $seed % ($max - $min + 1);
    };
    $ordered  = reco_shuffle(array_merge($mainKeep, $specials), $rand);

    $best  = max($best, ...array_map(fn($c) => $c['reco']['score'], $ordered ?: [['reco' => ['score' => 0.0]]]));
    $final = [];
    foreach ($ordered as $c) {
        $isExplo = !empty($c['is_exploration']);
        $isB     = !empty($c['is_serie_b']);
        $anchor  = $c['reco']['anchor'] !== null ? ($neighbours[$c['reco']['anchor']] ?? null) : null;
        $final[] = [
            'id'             => (int)$c['id'],
            'title'          => $c['title'],
            'poster'         => $c['poster'],
            'year'           => $c['year'],
            'score'          => $best > 0 ? max(0.0, min(1.0, $c['reco']['score'] / $best)) : 0.0,   // relatif au meilleur
            'is_exploration' => $isExplo,
            'is_serie_b'     => $isB,
            'is_mutated'     => (bool)$muts,
            // Mémorisée pour le débogage seulement : jamais affichée (voir recommendations.php)
            'reason'         => ($isB ? '[série B] ' : '') . (!empty($c['is_author']) ? '[auteur] ' : '') . ($anchor ? ($isExplo ? 'Exploration depuis « ' : 'Proche de « ') . $anchor['title'] . ' »' : ''),
        ];
    }
    return $final;
}

/** Calcule et mémorise les résonances d'un type (remplace les résonances actives de ce type). */
function _reco_compute_and_persist(string $userId, string $type, int $limit): array {
    $final = _reco_select($userId, $type, $limit, null, false);   // jamais la version mutée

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

/**
 * Résonances restreintes aux contenus disponibles sur les abonnements du spécimen ('movie' | 'tv').
 * Calculées à la volée, non mémorisées (la liste principale mémorisée reste intacte).
 */
function getRecommendationsOnPlatforms(string $userId, string $type, int $limit = RECO_LIMIT): array {
    $platforms = reco_user_platforms($userId);
    if (!$platforms) return [];
    static $keys = [];
    $keys[$userId] ??= reco_platform_keys($platforms);
    return _reco_select($userId, $type, $limit, $keys[$userId]);
}

/** Résonances films : mutées à la volée pendant une mutation ; sinon mémorisées si présentes, sinon calculées. */
function getRecommendations(string $userId, int $limit = RECO_LIMIT): array {
    if (mut_active($userId, 'film')) return _reco_select($userId, 'movie', $limit);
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

/** Résonances séries : mutées à la volée pendant une mutation ; sinon mémorisées si présentes, sinon calculées. */
function getSeriesRecommendations(string $userId, int $limit = RECO_LIMIT): array {
    if (mut_active($userId, 'serie')) return _reco_select($userId, 'tv', $limit);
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
