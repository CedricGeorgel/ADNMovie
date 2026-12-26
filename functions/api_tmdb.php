<?php
/**
 * API_TMDB.PHP
 * Centralise les requêtes brutes vers l'API TMDB.
 */

function _tmdb_cache(string $key, callable $fn, int $ttl = 86400): ?array {
    $file = sys_get_temp_dir() . '/adnmovie_tmdb_' . $key . '.json';
    if (file_exists($file) && time() - filemtime($file) < $ttl) {
        $data = json_decode(file_get_contents($file), true);
        if (is_array($data)) return $data;
    }
    $data = $fn();
    if ($data !== null) @file_put_contents($file, json_encode($data));
    return $data;
}

/**
 * Récupère les détails complets d'un film depuis TMDB.
 * Retourne un tableau normalisé prêt à être inséré en BDD, ou null.
 *
 * @param int $tmdbId
 * @return array|null
 */
function fetch_tmdb_movie(int $tmdbId): ?array {
    $url = "https://api.themoviedb.org/3/movie/{$tmdbId}"
         . "?api_key=" . TMDB_API_KEY
         . "&language=fr-FR&append_to_response=credits,watch/providers";

    $response = @file_get_contents($url);
    if (!$response) return null;

    $data = json_decode($response, true);
    if (empty($data['id'])) return null;

    $director = 'Inconnu';
    foreach ($data['credits']['crew'] ?? [] as $crew) {
        if ($crew['job'] === 'Director') { $director = $crew['name']; break; }
    }

    $cast = [];
    foreach (array_slice($data['credits']['cast'] ?? [], 0, 10) as $actor) {
        $cast[] = [
            'name'         => $actor['name'],
            'character'    => $actor['character'],
            'profile_path' => $actor['profile_path'] ?? null,
        ];
    }

    return [
        'id'           => $data['id'],
        'title'        => $data['title'],
        'year'         => !empty($data['release_date']) ? (int)substr($data['release_date'], 0, 4) : null,
        'director'     => $director,
        'runtime'      => $data['runtime'] ?? 0,
        'poster'       => $data['poster_path']
                            ? "https://image.tmdb.org/t/p/w500" . $data['poster_path']
                            : 'assets/no-poster.svg',
        'synopsis'     => $data['overview'] ?? 'Aucun résumé disponible.',
        'genres'       => array_column($data['genres'] ?? [], 'name'),
        'cast'         => $cast,
        'vote_average' => isset($data['vote_average']) ? (float)$data['vote_average'] : null,
        'vote_count'   => isset($data['vote_count'])   ? (int)$data['vote_count']     : 0,
        'release_date' => !empty($data['release_date']) ? (string)$data['release_date'] : null,
        // Plateformes FR (null = non renvoyées par TMDB)
        'providers'    => isset($data['watch/providers']) ? ($data['watch/providers']['results']['FR'] ?? []) : null,
        // Saga / franchise TMDB (null = film isolé)
        'collection'   => !empty($data['belongs_to_collection']['id'])
                            ? ['id' => (int)$data['belongs_to_collection']['id'],
                               'name' => (string)($data['belongs_to_collection']['name'] ?? '')]
                            : null,
    ];
}

/**
 * Récupère une collection TMDB (saga) : nom + liste des films.
 * Retourne ['id', 'name', 'parts' => [['id','title','poster','year','release_date'], ...]] ou null.
 * Cache 7 jours (une saga change très rarement).
 */
function fetch_tmdb_collection(int $collectionId): ?array {
    return _tmdb_cache('collection_' . $collectionId, function () use ($collectionId) {
        $url = "https://api.themoviedb.org/3/collection/{$collectionId}"
             . "?api_key=" . TMDB_API_KEY . "&language=fr-FR";
        $response = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
        if (!$response) return null;

        $data = json_decode($response, true);
        if (empty($data['id'])) return null;

        $parts = [];
        foreach ($data['parts'] ?? [] as $p) {
            if (empty($p['id'])) continue;
            $date = (string)($p['release_date'] ?? '');
            $parts[] = [
                'id'           => (int)$p['id'],
                'title'        => (string)($p['title'] ?? ''),
                'poster'       => !empty($p['poster_path'])
                                    ? 'https://image.tmdb.org/t/p/w500' . $p['poster_path']
                                    : 'assets/no-poster.svg',
                'year'         => $date !== '' ? (int)substr($date, 0, 4) : null,
                'release_date' => $date,
            ];
        }
        return ['id' => (int)$data['id'], 'name' => (string)($data['name'] ?? ''), 'parts' => $parts];
    }, 7 * 86400);
}

/**
 * Récupère les détails complets d'une série TV depuis TMDB.
 * Retourne un tableau normalisé, ou null.
 *
 * @param int $tmdbId
 * @return array|null
 */
function fetch_tmdb_series(int $tmdbId): ?array {
    return _tmdb_cache('series_' . $tmdbId, function () use ($tmdbId) {
    $url = "https://api.themoviedb.org/3/tv/{$tmdbId}"
         . "?api_key=" . TMDB_API_KEY
         . "&language=fr-FR&append_to_response=credits";

    $response = @file_get_contents($url);
    if (!$response) return null;

    $data = json_decode($response, true);
    if (empty($data['id'])) return null;

    $creator = !empty($data['created_by'][0]['name'])
        ? $data['created_by'][0]['name']
        : 'Inconnu';

    $cast = [];
    foreach (array_slice($data['credits']['cast'] ?? [], 0, 10) as $actor) {
        $cast[] = [
            'name'         => $actor['name'],
            'character'    => $actor['character'],
            'profile_path' => $actor['profile_path'] ?? null,
        ];
    }

    $seasons = [];
    foreach ($data['seasons'] ?? [] as $season) {
        if (($season['season_number'] ?? 0) === 0) continue;
        $seasons[] = [
            'season_number' => $season['season_number'],
            'name'          => $season['name'],
            'episode_count' => $season['episode_count'],
            'poster_path'   => !empty($season['poster_path'])
                                   ? "https://image.tmdb.org/t/p/w500" . $season['poster_path']
                                   : 'assets/no-poster.svg',
            'overview'      => $season['overview'] ?? '',
        ];
    }

    return [
        'id'             => $data['id'],
        'title'          => $data['name'],
        'year'           => !empty($data['first_air_date']) ? (int)substr($data['first_air_date'], 0, 4) : null,
        'creator'        => $creator,
        'synopsis'       => $data['overview'] ?? 'Aucun résumé disponible.',
        'genres'         => array_column($data['genres'] ?? [], 'name'),
        'cast'           => $cast,
        'poster'         => !empty($data['poster_path'])
                                ? "https://image.tmdb.org/t/p/w500" . $data['poster_path']
                                : 'assets/no-poster.svg',
        'total_seasons'  => $data['number_of_seasons'] ?? 0,
        'vote_average'   => isset($data['vote_average']) ? (float)$data['vote_average'] : null,
        'vote_count'     => isset($data['vote_count'])   ? (int)$data['vote_count']     : null,
        'first_air_date' => !empty($data['first_air_date']) ? (string)$data['first_air_date'] : null,
        'seasons'        => $seasons,
        'status'         => $data['status'] ?? null,
        'content_type'   => 'tv',
    ];
    }, 86400); // 24h
}

/**
 * Récupère les détails d'une saison d'une série TV depuis TMDB.
 * Retourne un tableau normalisé, ou null.
 *
 * @param int $seriesId
 * @param int $seasonNumber
 * @return array|null
 */
function fetch_tmdb_season(int $seriesId, int $seasonNumber): ?array {
    return _tmdb_cache('season_' . $seriesId . '_' . $seasonNumber, function () use ($seriesId, $seasonNumber) {
    $url = "https://api.themoviedb.org/3/tv/{$seriesId}/season/{$seasonNumber}"
         . "?api_key=" . TMDB_API_KEY
         . "&language=fr-FR";

    $response = @file_get_contents($url);
    if (!$response) return null;

    $data = json_decode($response, true);
    if (empty($data['season_number']) && $data['season_number'] !== 0) return null;

    $episodes = [];
    foreach ($data['episodes'] ?? [] as $ep) {
        $episodes[] = [
            'episode_number' => $ep['episode_number'],
            'name'           => $ep['name'],
            'overview'       => $ep['overview'] ?? '',
            'still_path'     => !empty($ep['still_path'])
                                    ? "https://image.tmdb.org/t/p/w300" . $ep['still_path']
                                    : 'assets/no-poster.svg',
            'air_date'       => $ep['air_date'] ?? null,
            'runtime'        => $ep['runtime'] ?? null,
        ];
    }

    return [
        'series_id'     => $seriesId,
        'season_number' => $data['season_number'],
        'name'          => $data['name'],
        'synopsis'      => $data['overview'] ?? '',
        'poster'        => !empty($data['poster_path'])
                               ? "https://image.tmdb.org/t/p/w500" . $data['poster_path']
                               : 'assets/no-poster.svg',
        'episodes'      => $episodes,
        'content_type'  => 'season',
    ];
    }, 86400); // 24h
}

/**
 * Épisode qui suit (season, episode) selon TMDB, en sautant les spéciaux (épisode 0)
 * et, si $airedOnly, les épisodes pas encore diffusés.
 * Retourne ['season' => int, 'episode' => int, 'air_date' => ?string] ou null.
 */
function find_next_episode(int $seriesId, int $season, int $episode, bool $airedOnly = true): ?array {
    $series       = fetch_tmdb_series($seriesId);
    $totalSeasons = (int)($series['total_seasons'] ?? 0);
    $today        = date('Y-m-d');

    for ($s = max(1, $season); $s <= max($season, $totalSeasons); $s++) {
        $data = fetch_tmdb_season($seriesId, $s);
        if (!$data) continue;
        $eps = $data['episodes'] ?? [];
        usort($eps, fn($a, $b) => (int)$a['episode_number'] <=> (int)$b['episode_number']);
        foreach ($eps as $ep) {
            $n = (int)$ep['episode_number'];
            if ($n < 1 || ($s === $season && $n <= $episode)) continue;
            $air = $ep['air_date'] ?? null;
            if ($airedOnly && (!$air || $air > $today)) return null;
            return ['season' => $s, 'episode' => $n, 'air_date' => $air];
        }
    }
    return null;
}

/**
 * Récupère les détails d'un épisode d'une série TV depuis TMDB.
 * Retourne un tableau normalisé, ou null.
 *
 * @param int $seriesId
 * @param int $seasonNumber
 * @param int $episodeNumber
 * @return array|null
 */
function fetch_tmdb_episode(int $seriesId, int $seasonNumber, int $episodeNumber): ?array {
    return _tmdb_cache('ep_' . $seriesId . '_' . $seasonNumber . '_' . $episodeNumber, function () use ($seriesId, $seasonNumber, $episodeNumber) {
    $url = "https://api.themoviedb.org/3/tv/{$seriesId}/season/{$seasonNumber}/episode/{$episodeNumber}"
         . "?api_key=" . TMDB_API_KEY
         . "&language=fr-FR"
         . "&append_to_response=credits,external_ids";

    $response = @file_get_contents($url);
    if (!$response) return null;

    $data = json_decode($response, true);
    if (empty($data['episode_number']) && $data['episode_number'] !== 0) return null;

    // Casting : guest_stars en priorité, complété par credits.cast
    $cast = [];
    $seen = [];
    $sources = array_merge(
        $data['guest_stars'] ?? [],
        $data['credits']['cast'] ?? []
    );
    foreach (array_slice($sources, 0, 10) as $actor) {
        $id = $actor['id'] ?? null;
        if ($id && isset($seen[$id])) continue;
        if ($id) $seen[$id] = true;
        $cast[] = [
            'name'         => $actor['name'] ?? '',
            'character'    => $actor['character'] ?? '',
            'profile_path' => !empty($actor['profile_path'])
                                  ? "https://image.tmdb.org/t/p/w185" . $actor['profile_path']
                                  : null,
        ];
    }

    return [
        'series_id'      => $seriesId,
        'season_number'  => $data['season_number'],
        'episode_number' => $data['episode_number'],
        'name'           => $data['name'],
        'synopsis'       => $data['overview'] ?? '',
        'still'          => !empty($data['still_path'])
                                ? "https://image.tmdb.org/t/p/w780" . $data['still_path']
                                : 'assets/no-poster.svg',
        'air_date'       => $data['air_date'] ?? null,
        'runtime'        => $data['runtime'] ?? null,
        'cast'           => $cast,
        'content_type'   => 'episode',
        'tmdb_id'        => $data['id'] ?? null,
        'imdb_id'        => $data['external_ids']['imdb_id'] ?? null,
    ];
    }, 604800); // 7 jours — les épisodes ne changent pas
}

/**
 * Récupère les fournisseurs de streaming pour une série TV (JustWatch via TMDB).
 *
 * @param int $seriesId
 * @return array
 */
function fetch_tmdb_series_watch_providers(int $seriesId): array {
    $url = "https://api.themoviedb.org/3/tv/{$seriesId}/watch/providers"
         . "?api_key=" . TMDB_API_KEY;

    $response = @file_get_contents($url);
    if (!$response) return [];

    $data = json_decode($response, true);
    return $data['results']['FR'] ?? [];
}

/**
 * Recherche multi-type (films + séries) sur TMDB.
 * Retourne un tableau de résultats normalisés (films et séries), ou [].
 *
 * @param string      $query
 * @param string|null $type 'movie' | 'tv' pour ne chercher que dans ce type
 * @param int|null    $year année de sortie (transmise à TMDB seulement si $type est donné)
 * @return array
 */
function search_tmdb_multi(string $query, ?string $type = null, ?int $year = null): array {
    $yearParam = ($type && $year) ? ($type === 'tv' ? '&first_air_date_year=' : '&year=') . $year : '';
    return _tmdb_cache('search_' . md5(mb_strtolower(trim($query)) . ($type ? "|{$type}{$yearParam}" : '')), function () use ($query, $type, $yearParam) {
    $url = "https://api.themoviedb.org/3/search/" . ($type ?? 'multi')
         . "?api_key=" . TMDB_API_KEY
         . "&query=" . urlencode($query)
         . $yearParam
         . "&language=fr-FR";

    $response = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 4]]));
    if (!$response) return null; // échec réseau : pas mis en cache

    $data = json_decode($response, true);
    $results = [];

    foreach ($data['results'] ?? [] as $item) {
        $mediaType = $type ?? ($item['media_type'] ?? '');   // absent des recherches par type

        if ($mediaType === 'movie') {
            $results[] = [
                'id'           => $item['id'],
                'title'        => $item['title'],
                'poster'       => !empty($item['poster_path'])
                                      ? "https://image.tmdb.org/t/p/w500" . $item['poster_path']
                                      : 'assets/no-poster.svg',
                'year'         => !empty($item['release_date']) ? (int)substr($item['release_date'], 0, 4) : null,
                'source'       => 'tmdb',
                'content_type' => 'movie',
            ];
        } elseif ($mediaType === 'tv') {
            $results[] = [
                'id'           => $item['id'],
                'title'        => $item['name'],
                'poster'       => !empty($item['poster_path'])
                                      ? "https://image.tmdb.org/t/p/w500" . $item['poster_path']
                                      : 'assets/no-poster.svg',
                'year'         => !empty($item['first_air_date']) ? (int)substr($item['first_air_date'], 0, 4) : null,
                'source'       => 'tmdb',
                'content_type' => 'tv',
            ];
        }
    }

    return $results;
    }, 3600) ?? []; // 1h
}

/**
 * Films et séries d'une personne sur TMDB, les plus connus d'abord (2 requêtes, mises en cache 24 h).
 * TMDB cherche par nom : on retient la personne la plus connue dans ce métier (« Lynch » → David Lynch en réalisation).
 *
 * @param string $role 'cast' = joue dedans · 'director' = réalisateur d'un film, créateur ou réalisateur d'une série
 * @return array même format que search_tmdb_multi()
 */
function search_tmdb_person(string $name, string $role): array {
    $name = mb_strtolower(trim($name));
    if (mb_strlen($name) < 3) return [];

    return _tmdb_cache("person_{$role}_" . md5($name), function () use ($name, $role) {
        $get = function (string $path, string $params = ''): ?array {
            $res  = @file_get_contents("https://api.themoviedb.org/3/{$path}?api_key=" . TMDB_API_KEY . "&language=fr-FR{$params}",
                                       false, stream_context_create(['http' => ['timeout' => 4]]));
            $data = $res ? json_decode($res, true) : null;
            return is_array($data) ? $data : null;   // null = échec réseau, pas mis en cache
        };

        $found = $get('search/person', '&query=' . urlencode($name));
        if ($found === null) return null;
        $people = $found['results'] ?? [];
        if (!$people) return [];
        $jobs   = $role === 'cast' ? ['Acting'] : ['Directing', 'Creator', 'Writing'];
        $person = $people[0];
        foreach ($jobs as $job) {
            $match = array_filter($people, fn($p) => ($p['known_for_department'] ?? '') === $job);
            if ($match) { $person = reset($match); break; }
        }

        $credits = $get('person/' . (int)$person['id'] . '/combined_credits');
        if ($credits === null) return null;

        $items = [];
        foreach ($credits[$role === 'cast' ? 'cast' : 'crew'] ?? [] as $c) {
            $tv = ($c['media_type'] ?? '') === 'tv';
            if ($role === 'cast') {
                // Invité d'une émission ou dans son propre rôle : pas un rôle
                if (preg_match('/\b(self|himself|herself|themselves|lui-même|elle-même)\b/iu', (string)($c['character'] ?? ''))) continue;
                if ($tv && array_intersect([10763, 10767], $c['genre_ids'] ?? [])) continue;   // journal, talk-show
            } elseif (!in_array($c['job'] ?? '', $tv ? ['Creator', 'Director'] : ['Director'], true)) {
                continue;
            }
            $title = (string)($c[$tv ? 'name' : 'title'] ?? '');
            if (empty($c['id']) || $title === '') continue;
            $date = (string)($c[$tv ? 'first_air_date' : 'release_date'] ?? '');
            $type = $tv ? 'tv' : 'movie';
            $items[$type . ':' . $c['id']] = [
                'id'           => (int)$c['id'],
                'title'        => $title,
                'poster'       => !empty($c['poster_path']) ? 'https://image.tmdb.org/t/p/w500' . $c['poster_path'] : 'assets/no-poster.svg',
                'year'         => $date !== '' ? (int)substr($date, 0, 4) : null,
                'source'       => 'tmdb',
                'content_type' => $type,
                'votes'        => (int)($c['vote_count'] ?? 0),
            ];
        }
        usort($items, fn($a, $b) => $b['votes'] <=> $a['votes']);
        return $items;
    }) ?? [];
}

/**
 * Mémorise l'audience TMDB d'un film ou d'une série : note moyenne, nombre de votes, date de sortie.
 * Sert au Séquenceur (qualité, notoriété, films pas encore sortis). Non bloquant : une erreur
 * (colonnes absentes avant la migration v8, etc.) est journalisée sans interrompre l'appelant.
 *
 * @param string $type 'movie' | 'tv'
 */
function tmdb_store_audience(string $type, int $tmdbId, ?float $voteAverage, ?int $voteCount, ?string $date): void {
    if ($tmdbId <= 0 || ($voteCount === null && $voteAverage === null && $date === null)) return;
    $date = ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) ? $date : null;
    try {
        if ($type === 'movie') {
            db_execute('UPDATE movies SET tmdb_vote_average = ?, tmdb_vote_count = ?, release_date = COALESCE(?, release_date) WHERE tmdb_id = ?',
                       [$voteAverage, $voteCount, $date, $tmdbId]);
        } else {
            db_execute('UPDATE series SET tmdb_vote_average = ?, tmdb_vote_count = ?, first_air_date = COALESCE(?, first_air_date) WHERE tmdb_id = ?',
                       [$voteAverage, $voteCount, $date, $tmdbId]);
        }
    } catch (Throwable $e) {
        error_log("tmdb_store_audience [{$type} {$tmdbId}] : " . $e->getMessage());
    }
}
