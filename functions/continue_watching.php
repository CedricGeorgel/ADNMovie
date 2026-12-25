<?php
require_once __DIR__ . '/i18n.php';
/**
 * CONTINUE_WATCHING.PHP
 * Enregistrement de la progression de visionnage et construction de la liste « À regarder »
 * de l'accueil : lectures en cours (VIP), puis watchlist du membre.
 */
require_once __DIR__ . '/core_db.php';
require_once __DIR__ . '/api_tmdb.php';

const CW_ENDED_STATUSES   = ['Ended', 'Canceled', 'Cancelled'];
const CW_NEW_EPISODE_DAYS = 14;

// Un film ou un épisode est « terminé » à 95 % de visionnage : personne n'attend la fin du générique.
const CW_DONE_RATIO = 0.95;

/**
 * Condition SQL « terminé » pour une ligne de watch_progress (alias donné) : marquée terminée,
 * ou vue à 95 % ou plus. Évite de dépendre d'une dernière sauvegarde qui aurait manqué le seuil.
 */
function cw_done_sql(string $a): string {
    return "({$a}.completed = 1 OR ({$a}.duration > 0 AND {$a}.progress / {$a}.duration >= " . CW_DONE_RATIO . "))";
}

/**
 * Texte d'une carte « à jour » : date du prochain épisode si TMDB la connaît.
 * Ex. « Prochain épisode le 14 janv. », « … demain », « … à venir ».
 */
function cw_next_episode_label(?string $airDate): string {
    $ts = $airDate ? strtotime($airDate) : false;
    if (!$ts) return __('decouvrir.prochain_episode_venir');
    $today = strtotime('today');
    if ($ts <= $today) return __('decouvrir.prochain_episode_imminent');
    if ($ts === strtotime('tomorrow')) return __('decouvrir.prochain_episode_demain');
    $months = ['janv.', __('decouvrir.fevr'), 'mars', 'avr.', 'mai', 'juin', 'juil.', __('decouvrir.aout'), 'sept.', 'oct.', 'nov.', __('decouvrir.dec')];
    $label  = __('decouvrir.prochain_episode') . (int)date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1];
    if (date('Y', $ts) !== date('Y', $today)) $label .= ' ' . date('Y', $ts);
    return $label;
}

/**
 * Enregistre (ou met à jour) la progression d'un utilisateur.
 * Les films sont stockés avec season/episode = 0 : MySQL autorise plusieurs NULL
 * dans un UNIQUE KEY, ce qui créait une ligne par sauvegarde.
 */
function save_watch_progress(string $userId, string $type, int $tmdbId, ?int $season, ?int $episode,
                             float $progress, float $duration, bool $completed): void {
    if ($type === 'movie') {
        $season = $episode = 0;
    }
    // Générique de fin : 95 % = terminé (film comme épisode)
    if ($duration > 0 && $progress / $duration >= CW_DONE_RATIO) $completed = true;

    db_execute("
        INSERT INTO watch_progress
            (user_id, content_type, tmdb_id, season_number, episode_number, progress, duration, completed)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            progress   = VALUES(progress),
            duration   = VALUES(duration),
            completed  = GREATEST(completed, VALUES(completed)),
            updated_at = CURRENT_TIMESTAMP
    ", [$userId, $type, $tmdbId, $season, $episode, $progress, $duration, (int)$completed]);
}

/**
 * Termine une lecture à la main : la carte disparaît de « Continuer à regarder » (film ou série entière)
 * tant que le membre ne regarde rien de plus récent. Rien n'est supprimé de watch_progress.
 */
function dismiss_continue_watching(string $userId, string $type, int $tmdbId): void {
    db_execute("
        INSERT INTO cw_dismissed (user_id, content_type, tmdb_id, dismissed_at)
        VALUES (?, ?, ?, CURRENT_TIMESTAMP)
        ON DUPLICATE KEY UPDATE dismissed_at = CURRENT_TIMESTAMP
    ", [$userId, $type === 'tv' ? 'tv' : 'movie', $tmdbId]);
}

/**
 * Titre d'un épisode d'après TMDB (cache 24h), ou null s'il n'a pas de vrai titre
 * (TMDB renvoie "Épisode 3" quand aucune traduction n'existe).
 */
function cw_episode_title(int $seriesId, int $season, int $episode): ?string {
    foreach (fetch_tmdb_season($seriesId, $season)['episodes'] ?? [] as $ep) {
        if ((int)$ep['episode_number'] !== $episode) continue;
        $name = trim((string)($ep['name'] ?? ''));
        return ($name === '' || preg_match('/^[ÉE]pisode\s*\d+$/iu', $name)) ? null : $name;
    }
    return null;
}

/**
 * Lectures en cours : épisodes sortis depuis la dernière lecture en tête, puis les plus récentes,
 * puis les séries à jour (is_waiting, hors limite), que l'accueil place après la watchlist.
 * Chaque carte : content_type, tmdb_id, season_number, episode_number, progress, duration,
 * updated_at, is_next, is_waiting, is_new_episode, title, poster, year,
 * episode_title (séries : titre TMDB de l'épisode, null s'il n'en a pas).
 */
function get_continue_watching(string $userId, int $limit = 10): array {
    // Films en cours (non terminés, > 60 s regardé), une ligne par film
    $cwMovies = db_fetch_all("
        SELECT 'movie' AS content_type, wp.tmdb_id, NULL AS season_number, NULL AS episode_number,
               wp.progress, wp.duration, wp.updated_at, 0 AS is_next, 0 AS is_waiting, 0 AS is_new_episode,
               m.title, m.poster, m.year
        FROM watch_progress wp
        JOIN movies m ON m.tmdb_id = wp.tmdb_id
        JOIN (
            SELECT tmdb_id, MAX(updated_at) AS latest_at
            FROM watch_progress
            WHERE user_id = ? AND content_type = 'movie'
            GROUP BY tmdb_id
        ) dedup ON dedup.tmdb_id = wp.tmdb_id AND dedup.latest_at = wp.updated_at
        WHERE wp.user_id = ? AND wp.content_type = 'movie' AND NOT " . cw_done_sql('wp') . " AND wp.progress > 60
          AND NOT EXISTS (SELECT 1 FROM cw_dismissed d
                          WHERE d.user_id = wp.user_id AND d.content_type = 'movie'
                            AND d.tmdb_id = wp.tmdb_id AND d.dismissed_at >= wp.updated_at)
        ORDER BY wp.updated_at DESC LIMIT 5
    ", [$userId, $userId]);

    // Épisodes en cours
    $cwEps = db_fetch_all("
        SELECT 'tv' AS content_type, wp.tmdb_id, wp.season_number, wp.episode_number,
               wp.progress, wp.duration, wp.updated_at, 0 AS is_next, 0 AS is_waiting, 0 AS is_new_episode,
               s.title, s.poster, s.year
        FROM watch_progress wp
        JOIN series s ON s.tmdb_id = wp.tmdb_id
        WHERE wp.user_id = ? AND wp.content_type = 'tv' AND NOT " . cw_done_sql('wp') . " AND wp.progress > 60
          AND NOT EXISTS (SELECT 1 FROM cw_dismissed d
                          WHERE d.user_id = wp.user_id AND d.content_type = 'tv'
                            AND d.tmdb_id = wp.tmdb_id AND d.dismissed_at >= wp.updated_at)
        ORDER BY wp.updated_at DESC LIMIT 5
    ", [$userId]);

    // Dernier épisode terminé par série
    $inProgressSeriesIds = array_column($cwEps, 'tmdb_id');
    $lastDone = db_fetch_all("
        SELECT wp.tmdb_id, wp.season_number, wp.episode_number, wp.updated_at,
               s.title, s.poster, s.status AS series_status
        FROM watch_progress wp
        JOIN series s ON s.tmdb_id = wp.tmdb_id
        WHERE wp.user_id = ? AND wp.content_type = 'tv' AND " . cw_done_sql('wp') . "
          AND NOT EXISTS (SELECT 1 FROM cw_dismissed d
                          WHERE d.user_id = wp.user_id AND d.content_type = 'tv'
                            AND d.tmdb_id = wp.tmdb_id AND d.dismissed_at >= wp.updated_at)
          AND NOT EXISTS (
              SELECT 1 FROM watch_progress wp2
              WHERE wp2.user_id = wp.user_id AND wp2.content_type = 'tv'
                AND wp2.tmdb_id = wp.tmdb_id AND " . cw_done_sql('wp2') . "
                AND (wp2.season_number > wp.season_number
                     OR (wp2.season_number = wp.season_number AND wp2.episode_number > wp.episode_number))
          )
        ORDER BY wp.updated_at DESC LIMIT 20
    ", [$userId]);

    $nextCards = [];
    foreach ($lastDone as $ep) {
        $seriesId = (int)$ep['tmdb_id'];
        if (in_array($seriesId, $inProgressSeriesIds)) continue;

        $card = [
            'content_type' => 'tv', 'tmdb_id' => $seriesId,
            'progress' => 0, 'duration' => 0, 'updated_at' => $ep['updated_at'],
            'title' => $ep['title'], 'poster' => $ep['poster'], 'year' => null,
        ];

        // Épisode suivant déjà diffusé, d'après TMDB (cache 24h)
        $next = find_next_episode($seriesId, (int)$ep['season_number'], (int)$ep['episode_number']);

        if (!$next) {
            // Dernier épisode diffusé visionné : série finie → on retire, sinon → en attente
            $status = $ep['series_status'] ?: (fetch_tmdb_series($seriesId)['status'] ?? '');
            if (in_array($status, CW_ENDED_STATUSES, true)) continue;
            // Prochain épisode annoncé (saisons déjà en cache via l'appel précédent)
            $upcoming = find_next_episode($seriesId, (int)$ep['season_number'], (int)$ep['episode_number'], false);
            $nextCards[] = $card + [
                'season_number' => (int)$ep['season_number'], 'episode_number' => (int)$ep['episode_number'],
                'is_next' => 0, 'is_waiting' => 1, 'is_new_episode' => 0,
                'next_air_date' => $upcoming['air_date'] ?? null,
            ];
            continue;
        }

        $isNew = !empty($next['air_date'])
            && strtotime($next['air_date']) >= strtotime('-' . CW_NEW_EPISODE_DAYS . ' days');
        $nextCards[] = $card + [
            'season_number' => $next['season'], 'episode_number' => $next['episode'],
            'is_next' => 1, 'is_waiting' => 0, 'is_new_episode' => $isNew ? 1 : 0,
            // Tête de liste : nouvel épisode, ou épisode sorti depuis que le membre était à jour
            'released_on' => ($isNew || ($next['air_date'] ?? '') >= substr($ep['updated_at'], 0, 10))
                ? $next['air_date'] : null,
        ];
    }

    $all = array_merge($cwMovies, $cwEps, $nextCards);
    usort($all, fn($a, $b) => [$b['released_on'] ?? '', $b['updated_at']] <=> [$a['released_on'] ?? '', $a['updated_at']]);
    $waiting = array_filter($all, fn($c) => !empty($c['is_waiting']));
    $all = array_merge(array_slice(array_filter($all, fn($c) => empty($c['is_waiting'])), 0, $limit), $waiting);

    foreach ($all as &$card) {
        $card['episode_title'] = ($card['content_type'] === 'tv' && empty($card['is_waiting']))
            ? cw_episode_title((int)$card['tmdb_id'], (int)$card['season_number'], (int)$card['episode_number'])
            : null;
    }
    unset($card);
    return $all;
}

const HOME_WATCHLIST_LIMIT = 20;

/**
 * Watchlist du membre pour l'accueil, derniers ajouts d'abord (films et séries mélangés).
 * $exclude : cartes déjà affichées (get_continue_watching). Sont aussi laissés de côté les titres notés,
 * vus jusqu'au bout ou retirés de la liste de lecture depuis leur ajout ; ils restent dans collection.php.
 * Chaque carte : content_type, id (TMDB), title, poster, year, added_at.
 */
function get_home_watchlist(string $userId, array $exclude = [], int $limit = HOME_WATCHLIST_LIMIT): array {
    // user_id toujours comparé au paramètre, jamais entre tables : leurs collations diffèrent.
    $notWatched = fn(string $type, string $id) => "
          AND NOT EXISTS (SELECT 1 FROM watch_progress wp
                          WHERE wp.user_id = ? AND wp.content_type = '$type' AND wp.tmdb_id = $id
                            AND wp.updated_at >= w.added_at AND " . cw_done_sql('wp') . ")
          AND NOT EXISTS (SELECT 1 FROM cw_dismissed d
                          WHERE d.user_id = ? AND d.content_type = '$type' AND d.tmdb_id = $id
                            AND d.dismissed_at >= w.added_at)";

    $fetch = $limit + count($exclude);
    $movies = db_fetch_all("
        SELECT 'movie' AS content_type, m.tmdb_id AS id, m.title, m.poster, m.year, w.added_at
        FROM user_wishlist w
        JOIN movies m ON m.tmdb_id = w.movie_id
        WHERE w.user_id = ? AND w.content_type = 'movie'
          AND NOT EXISTS (SELECT 1 FROM ratings r
                          WHERE r.user_id = ? AND r.movie_id = w.movie_id AND r.rated_at >= w.added_at)
          " . $notWatched('movie', 'm.tmdb_id') . "
        ORDER BY w.added_at DESC LIMIT $fetch
    ", [$userId, $userId, $userId, $userId]);

    $series = db_fetch_all("
        SELECT 'tv' AS content_type, s.tmdb_id AS id, s.title, s.poster, s.year, w.added_at
        FROM user_wishlist w
        JOIN series s ON s.id = w.series_id
        WHERE w.user_id = ? AND w.content_type = 'series'
          AND NOT EXISTS (SELECT 1 FROM series_ratings r
                          WHERE r.user_id = ? AND r.series_id = w.series_id AND r.rated_at >= w.added_at)
          " . $notWatched('tv', 's.tmdb_id') . "
        ORDER BY w.added_at DESC LIMIT $fetch
    ", [$userId, $userId, $userId, $userId]);

    $shown = [];
    foreach ($exclude as $c) $shown[$c['content_type'] . $c['tmdb_id']] = true;

    $all = array_filter(array_merge($movies, $series), fn($c) => !isset($shown[$c['content_type'] . $c['id']]));
    usort($all, fn($a, $b) => strcmp($b['added_at'], $a['added_at']));
    return array_slice($all, 0, $limit);
}
