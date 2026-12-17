<?php
require_once __DIR__ . '/functions/i18n.php';
/**
 * FICHE.PHP - Détails film, série, saison ou épisode
 */

require_once 'functions/utils.php';
require_once 'functions/ratings_logic.php';
require_once 'functions/similarity_logic.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';
require_once 'components/cast-card.php';
require_once 'components/radar-chart.php';
require_once 'components/button.php';
require_once 'components/fiche-parts.php';
require_once 'components/rate-panel.php';
require_once 'components/watch-providers.php';
require_once 'components/tmdb-attribution.php';
require_once 'components/avatar.php';
require_once 'components/comment.php';
require_once 'components/signal-btn.php';
require_once 'functions/api_tmdb.php';
require_once 'components/movie-card.php';

// ── Helpers ───────────────────────────────────────────────────────────────────
function renderDnaMatchBlock(array $m): void {
    $scores = array_column($m['genes'], 'score');
    $g      = (int)round(array_sum($scores) / max(1, count($scores)));
    $gColor = $g >= 70 ? '#9dffb0' : ($g >= 40 ? '#fcd34d' : '#f87171');

    $sorted    = $m['genes'];
    usort($sorted, fn($a, $b) => $b['score'] <=> $a['score']);
    $forts     = array_slice($sorted, 0, 3);
    $frictions = array_slice(array_values(array_filter($sorted, fn($x) => $x['score'] < 55)), -2);

    echo '<div style="margin-top:10px;padding:10px 12px;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;">';

    echo '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">';
    echo ('<div style="font-size:0.58rem;font-weight:800;letter-spacing:1.5px;color:var(--text-dim);text-transform:uppercase;">' . _h('fiche.match_adn') . '</div>');
    echo '<div style="font-size:1.2rem;font-weight:900;color:' . $gColor . ';">' . $g . '%</div>';
    echo '</div>';

    if ($forts) {
        echo ('<div style="font-size:0.56rem;color:var(--text-dim);margin-bottom:3px;">' . _h('fiche.points_forts') . '</div>');
        echo '<div style="display:flex;flex-wrap:wrap;gap:3px;margin-bottom:7px;">';
        foreach ($forts as $f) {
            echo '<span style="font-size:0.56rem;padding:2px 5px;border-radius:4px;background:rgba(157,255,176,0.1);color:#9dffb0;border:1px solid rgba(157,255,176,0.2);">' . htmlspecialchars($f['label']) . '</span>';
        }
        echo '</div>';
    }
    if ($frictions) {
        echo ('<div style="font-size:0.56rem;color:var(--text-dim);margin-bottom:3px;">' . _h('fiche.points_friction') . '</div>');
        echo '<div style="display:flex;flex-wrap:wrap;gap:3px;">';
        foreach ($frictions as $f) {
            echo '<span style="font-size:0.56rem;padding:2px 5px;border-radius:4px;background:rgba(248,113,113,0.1);color:#f87171;border:1px solid rgba(248,113,113,0.2);">' . htmlspecialchars($f['label']) . '</span>';
        }
        echo '</div>';
    }
    echo '</div>';
}

// ── Paramètres URL ────────────────────────────────────────────────────────────
$tmdbId  = (int)($_GET['id'] ?? 0);
$type    = $_GET['type'] ?? 'movie';  // movie|tv
$season  = isset($_GET['season'])  ? (int)$_GET['season']  : null;
$episode = isset($_GET['episode']) ? (int)$_GET['episode'] : null;

if (!$tmdbId) {
    header('Location: home.php');
    exit;
}

// Ancienne adresse (fiche.php?id=…&type=tv…) → nouvelle adresse (film/603, serie/1399/saison/2…), en 301.
// Les paramètres supplémentaires (ex. autoplay=1) sont conservés. Une adresse déjà au nouveau format
// (réécrite par .htaccess) n'est pas concernée : REQUEST_URI garde alors le chemin d'origine.
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (in_array(basename($reqPath), ['fiche', 'fiche.php'], true) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $extra = array_diff_key($_GET, array_flip(['id', 'type', 'season', 'episode']));
    $newUrl = content_url($type === 'tv' ? 'tv' : 'movie', $tmdbId, $season, $episode);
    header('Location: ' . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\') . '/' . $newUrl . ($extra ? '?' . http_build_query($extra) : ''), true, 301);
    exit;
}
// Racine du site pour les liens relatifs (assets/…, api/…, film/…) quelle que soit la profondeur de l'adresse
$baseHref = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\') . '/';

// Determine content type
if ($type === 'tv' && $season && $episode) $contentType = 'episode';
elseif ($type === 'tv' && $season)         $contentType = 'season';
elseif ($type === 'tv')                    $contentType = 'tv';
else                                       $contentType = 'movie';

// ── Chargement des données ────────────────────────────────────────────────────
$userId          = $_SESSION['user_id'] ?? null;
$currentUser     = $userId ? get_user_by_id($userId) : null;
$userPlatformIds = array_map('intval', json_decode($currentUser['user_platforms'] ?? '[]', true) ?: []);

if ($contentType === 'movie') {
    // Film : logique existante
    $movieId = $tmdbId;
    $movie   = get_movie_smart($movieId);

    if ($userId) {
        try {
            require_once 'functions/notifications_logic.php';
            mark_read_for_movie($userId, 'M-' . $movieId);
        } catch (Exception $e) { /* non critique */ }
    }

    if (!$movie) {
        die(__('fiche.erreur_critique_impossible_charger'));
    }

    $stats     = get_movie_stats($movieId);
    $voteCount = (int)$stats['count'];

    $avgLikeRow = db_fetch_one(
        "SELECT
             SUM(like_score * rating_weight) / SUM(rating_weight) AS avg_like,
             SUM(CASE WHEN user_id != 'IA-ORACLE-001' THEN 1 ELSE 0 END) AS human_cnt
         FROM ratings
         WHERE movie_id = ? AND like_score IS NOT NULL",
        [$movieId]
    );
    $avgLikeScore = ($avgLikeRow && $avgLikeRow['avg_like'] !== null)
        ? round((float)$avgLikeRow['avg_like'], 1)
        : null;
    $avgLikeCount = (int)($avgLikeRow['human_cnt'] ?? 0);

    // Match ADN utilisateur ↔ film
    $dnaMatch       = null;
    $userDnaProfile = null; // profil indexé pour le radar
    if ($userId) {
        $userDnaRows    = db_fetch_all('SELECT criterio, avg_score FROM user_dna WHERE user_id = ?', [$userId]);
        $contentDnaRows = db_fetch_all('SELECT criterio, avg_score FROM movie_dna WHERE movie_id = ?', [$movieId]);
        if ($userDnaRows) {
            $userDnaMap = array_column($userDnaRows, 'avg_score', 'criterio');
            $userDnaProfile = array_map(fn($c) => (float)($userDnaMap[$c] ?? 0), CRITERIA);
        }
        if ($userDnaRows && $contentDnaRows) {
            $dnaMatch = compute_dna_match(
                array_column($userDnaRows,    'avg_score', 'criterio'),
                array_column($contentDnaRows, 'avg_score', 'criterio')
            );
        }
    }

    $isLiked           = false;
    $isWishlisted      = false;
    $existingLikeScore = null;
    if ($userId) {
        $rating  = db_fetch_one(
            'SELECT is_liked, like_score FROM ratings WHERE user_id = ? AND movie_id = ?',
            [$userId, $movieId]
        );
        $isLiked           = $rating && $rating['is_liked'];
        $existingLikeScore = $rating ? $rating['like_score'] : null;

        $wRow = db_fetch_one(
            'SELECT 1 FROM user_wishlist WHERE user_id = ? AND movie_id = ?',
            [$userId, $movieId]
        );
        $isWishlisted = (bool)$wRow;
    }

    $backdropImage = $movie['poster'];
    $pageTitle     = h($movie['title']) . __('commun.titre_onglet_2');

} elseif ($contentType === 'tv') {
    $content = fetch_tmdb_series($tmdbId);
    if (!$content) { header('Location: home.php'); exit; }

    // Cache poster localement + upsert title/poster/year dans la table series
    upsert_series_metadata($tmdbId, $content);
    $content['poster'] = 'assets/series_posters/' . $tmdbId . '.jpg';

    $seriesStats = get_series_stats_by_tmdb($tmdbId);

    // Appréciation moyenne communautaire
    $seriesAvgLikeScore = null;
    $seriesLocalRow = db_fetch_one('SELECT id FROM series WHERE tmdb_id = ?', [$tmdbId]);
    if ($seriesLocalRow) {
        $seriesAvgLikeRow = db_fetch_one(
            "SELECT SUM(like_score * rating_weight) / SUM(rating_weight) AS avg_like
             FROM series_ratings
             WHERE series_id = ? AND like_score IS NOT NULL AND rating_weight > 0",
            [(int)$seriesLocalRow['id']]
        );
        $seriesAvgLikeScore = ($seriesAvgLikeRow && $seriesAvgLikeRow['avg_like'] !== null)
            ? round((float)$seriesAvgLikeRow['avg_like'], 1)
            : null;
    }

    // Match ADN utilisateur ↔ série
    $seriesDnaMatch       = null;
    $seriesUserDnaProfile = null; // profil indexé pour le radar
    if ($userId) {
        $userSeriesDnaRows = db_fetch_all('SELECT criterio, avg_score FROM user_series_dna WHERE user_id = ?', [$userId]);
        if ($userSeriesDnaRows) {
            $userSeriesDnaMap     = array_column($userSeriesDnaRows, 'avg_score', 'criterio');
            $seriesUserDnaProfile = array_map(fn($c) => (float)($userSeriesDnaMap[$c] ?? 0), CRITERIA);
        }
        if ($seriesLocalRow && $userSeriesDnaRows) {
            $contentDnaRows = db_fetch_all('SELECT criterio, avg_score FROM series_dna WHERE series_id = ?', [(int)$seriesLocalRow['id']]);
            if ($contentDnaRows) {
                $seriesDnaMatch = compute_dna_match(
                    array_column($userSeriesDnaRows, 'avg_score', 'criterio'),
                    array_column($contentDnaRows,    'avg_score', 'criterio')
                );
            }
        }
    }

    // Note & wishlist de l'utilisateur connecté pour cette série
    $seriesIsLiked      = false;
    $seriesIsWishlisted = false;
    $seriesExistingScores = null;
    if ($userId) {
        // Résoudre l'id local de la série (si elle existe déjà en BDD)
        $seriesRow = db_fetch_one('SELECT id FROM series WHERE tmdb_id = ?', [$tmdbId]);
        if ($seriesRow) {
            $seriesLocalId = (int)$seriesRow['id'];
            $seriesRating  = db_fetch_one(
                'SELECT scores, is_liked, like_score FROM series_ratings WHERE user_id = ? AND series_id = ?',
                [$userId, $seriesLocalId]
            );
            if ($seriesRating) {
                $seriesIsLiked            = (bool)$seriesRating['is_liked'];
                $seriesExistingScores     = json_decode($seriesRating['scores'], true);
                $seriesExistingLikeScore  = $seriesRating['like_score'];
            }
        }
    }
// Wishlist série
$seriesIsWishlisted = false;
if ($userId && isset($seriesLocalId)) {
    $wRow = db_fetch_one(
        'SELECT 1 FROM user_wishlist WHERE user_id = ? AND series_id = ?',
        [$userId, $seriesLocalId]
    );
    $seriesIsWishlisted = (bool)$wRow;
}
    // Bouton "Regarder depuis S01E01" pour VIP n'ayant jamais démarré la série
    $seriesStartEp = null;
    if ($userId && has_vip_access()) {
        $hasWatched = db_fetch_one(
            'SELECT 1 FROM watch_progress WHERE user_id = ? AND content_type = "tv" AND tmdb_id = ? LIMIT 1',
            [$userId, $tmdbId]
        );
        if (!$hasWatched) {
            $firstSeason = 1;
            foreach ($content['seasons'] ?? [] as $s) {
                if ((int)($s['season_number'] ?? 0) >= 1) { $firstSeason = (int)$s['season_number']; break; }
            }
            $seriesStartEp = ['season_number' => $firstSeason, 'episode_number' => 1];
        }
    }

    $backdropImage = $content['poster'];
    $pageTitle     = h($content['title']) . __('commun.titre_onglet_2');

} elseif ($contentType === 'season') {
    $content = fetch_tmdb_season($tmdbId, $season);
    if (!$content) { header('Location: home.php'); exit; }

    // Fetch series title for back navigation + sync poster
    $seriesData    = fetch_tmdb_series($tmdbId);
    $seriesTitle   = $seriesData ? $seriesData['title'] : '';
    if ($seriesData) upsert_series_metadata($tmdbId, $seriesData);

    // Note de saison de l'utilisateur connecté
    $seasonIsLiked             = false;
    $seasonExistingScores      = null;
    $seasonSeriesLocalId       = null;
    $seasonExistingLikeScore   = null;
    if ($userId) {
        $seriesRow = db_fetch_one('SELECT id FROM series WHERE tmdb_id = ?', [$tmdbId]);
        if ($seriesRow) {
            $seasonSeriesLocalId = (int)$seriesRow['id'];
            $snRating = db_fetch_one(
                'SELECT scores, is_liked, like_score FROM season_ratings
                 WHERE user_id = ? AND series_id = ? AND season_number = ?',
                [$userId, $seasonSeriesLocalId, $season]
            );
            if ($snRating) {
                $seasonIsLiked            = (bool)$snRating['is_liked'];
                $seasonExistingScores     = json_decode($snRating['scores'], true);
                $seasonExistingLikeScore  = $snRating['like_score'];
            }
        }
    }

    $backdropImage = $content['poster'];
    $pageTitle     = __('fiche.saison') . $season . ($seriesTitle ? ' — ' . h($seriesTitle) : '') . __('commun.titre_onglet_2');

} elseif ($contentType === 'episode') {
    $content = fetch_tmdb_episode($tmdbId, $season, $episode);
    if (!$content) { header('Location: home.php'); exit; }

    // Fetch series title for back navigation + sync poster
    $seriesData  = fetch_tmdb_series($tmdbId);
    $seriesTitle = $seriesData ? $seriesData['title'] : '';
    if ($seriesData) upsert_series_metadata($tmdbId, $seriesData);

    $_next       = find_next_episode($tmdbId, (int)$season, (int)$episode);
    $nextEpisode = $_next ? [$_next['season'], $_next['episode']] : null;

    // Note d'épisode de l'utilisateur connecté
    $episodeIsLiked        = false;
    $episodeExistingScores = null;
    $episodeSeriesLocalId  = null;
    $episodeTotalEpisodes  = (int)($content['episode_count'] ?? 0);
    if ($userId) {
        $seriesRow = db_fetch_one('SELECT id FROM series WHERE tmdb_id = ?', [$tmdbId]);
        if ($seriesRow) {
            $episodeSeriesLocalId = (int)$seriesRow['id'];
            $epRating = db_fetch_one(
                'SELECT scores, is_liked, like_score FROM episode_ratings
                 WHERE user_id = ? AND series_id = ? AND season_number = ? AND episode_number = ?',
                [$userId, $episodeSeriesLocalId, $season, $episode]
            );
            if ($epRating) {
                $episodeIsLiked        = (bool)$epRating['is_liked'];
                $episodeExistingScores = json_decode($epRating['scores'], true);
            }
        }
    }

    $backdropImage = $content['still'];
    $pageTitle     = h($content['name']) . ' — S' . str_pad($season, 2, '0', STR_PAD_LEFT) . 'E' . str_pad($episode, 2, '0', STR_PAD_LEFT) . __('commun.titre_onglet_2');
}

// ── SEO ───────────────────────────────────────────────────────────────────────
$ogRawDesc  = match($contentType) {
    'movie'  => $movie['synopsis']   ?? '',
    default  => $content['synopsis'] ?? '',
};
$ogRawClean = strip_tags($ogRawDesc);
$ogDescBase = mb_substr($ogRawClean, 0, 120) . (mb_strlen($ogRawClean) > 120 ? '…' : '');

if ($contentType === 'movie' && !empty($stats['averages'])) {
    $labels = criteria_list('name');
    $adnParts = [];
    foreach ($labels as $i => $label) {
        $val = $stats['averages'][$i] ?? 0;
        if ($val != 0) $adnParts[] = $label . ' ' . ($val > 0 ? '+' : '') . round($val, 1);
    }
    if (!empty($adnParts)) {
        $ogDescBase .= __('fiche.adn') . implode("\n", $adnParts);
    }
    if ($avgLikeScore !== null) {
        $ogDescBase .= __('fiche.note') . ($avgLikeScore > 0 ? '+' : '') . $avgLikeScore . '/10';
    }
}

$ogDescription = h(mb_substr($ogDescBase, 0, 500));
if (str_starts_with($backdropImage, 'http')) {
    $ogImage = h($backdropImage);
} elseif (!empty($backdropImage) && $backdropImage !== 'assets/no-poster.svg') {
    $ogImage = h('https://adnmovie.fr/' . ltrim($backdropImage, '/'));
} else {
    $ogImage = 'https://adnmovie.fr/assets/Icons/Named_logo1.png';
}
$ogTitle       = h(strip_tags($pageTitle));
$canonicalUrl  = 'https://adnmovie.fr/' . content_url($contentType === 'movie' ? 'movie' : 'tv', $tmdbId, $season, $episode);

// ═══════════════════════════════════════════════════════════════════════════
// MODÈLE DE CONTENU UNIFIÉ
// Les 4 types (film, série, saison, épisode) partagent un seul gabarit : on ramène ici
// les variables propres à chaque type à une structure commune ($view).
// ═══════════════════════════════════════════════════════════════════════════
$localSeriesId = null; // identifiant local de la série (les notes de séries l'utilisent)
if ($contentType !== 'movie') {
    $lsRow = db_fetch_one('SELECT id FROM series WHERE tmdb_id = ?', [$tmdbId]);
    $localSeriesId = $lsRow ? (int)$lsRow['id'] : null;
}

$seriesStatusMap = [
    'Returning Series' => ['label' => __('fiche.en_cours'),     'color' => '#4CAF82'],
    'Ended'            => ['label' => __('fiche.terminee'),     'color' => '#888'],
    'Canceled'         => ['label' => __('fiche.annulee'),      'color' => '#FA6B6B'],
    'Cancelled'        => ['label' => __('fiche.annulee'),      'color' => '#FA6B6B'],
    'In Production'    => ['label' => __('fiche.en_production'),'color' => '#F4A94A'],
    'Planned'          => ['label' => __('fiche.planifiee'),    'color' => '#7EB8F7'],
    'Pilot'            => ['label' => __('fiche.pilote'),       'color' => '#B98FE0'],
];

$view = [
    'kind' => $contentType, 'title' => '', 'eyebrow' => '', 'crumbs' => [],
    'poster' => '', 'chips' => [], 'status' => null, 'genres' => [], 'avg_like' => null,
    'synopsis' => '', 'radar' => null, 'match' => null, 'wishlist' => null, 'cast' => [],
    'signal' => null, 'next' => null, 'comment_ref' => null, 'archive_id' => null,
];
$ratedSeasons = [];
$saga = null;
$similarContent = [];

switch ($contentType) {
    case 'movie':
        $genreList = is_array($movie['genres']) ? $movie['genres'] : (json_decode($movie['genres'] ?? '[]', true) ?: []);
        $view['title']    = $movie['title'];
        $view['eyebrow']  = __('fiche.un_film_de') . ($movie['director'] ?? __('commun.inconnu'));
        $view['poster']   = $movie['poster'];
        if (!empty($movie['year']))    $view['chips'][] = (string)$movie['year'];
        if (!empty($movie['runtime'])) $view['chips'][] = (int)$movie['runtime'] . ' min';
        foreach ($genreList as $g) $view['genres'][] = is_array($g) ? ($g['name'] ?? '') : $g;
        $view['avg_like'] = $avgLikeScore;
        $view['synopsis'] = $movie['synopsis'] ?? __('fiche.aucun_resume_disponible');
        $view['radar']    = ['avg' => $stats['averages'], 'user' => $stats['user_note'], 'pol' => $stats['polarization'] ?? 0,
                             'id' => 'movieChart', 'votes' => $voteCount, 'dna' => $userDnaProfile];
        $view['match']    = $dnaMatch;
        $view['wishlist'] = ['on' => $isWishlisted, 'fn' => 'toggleWishlist', 'arg' => (int)$movieId, 'btn' => 'btnWishlist'];
        $view['cast']     = is_array($movie['cast']) ? $movie['cast'] : (json_decode($movie['cast_data'] ?? '[]', true) ?: []);
        $view['signal']   = ['movie', (int)$movieId, __('fiche.signaler_film')];
        $view['comment_ref'] = 'M-' . $movieId;
        $view['archive_id']  = (int)$movieId;

        $refMovieDna = array_column(
            db_fetch_all('SELECT criterio, avg_score FROM movie_dna WHERE movie_id = ?', [$movieId]),
            'avg_score', 'criterio'
        );
        // Saga (collection TMDB) : tous les autres films de la franchise, dans l'ordre
        try { $saga = get_movie_saga($movieId); } catch (Throwable $e) { error_log('saga : ' . $e->getMessage()); }
        $similarContent = get_similar_content_by_dna($refMovieDna, $movieId, 0, 12, [
            'type'          => 'movie',
            'genres'        => $movie['genres'] ?? [],
            'people'        => $movie['director'] ?? null,
            'year'          => $movie['year'] ?? null,
            'collection_id' => $saga['id'] ?? 0,
        ]);
        break;

    case 'tv':
        $view['title']    = $content['title'];
        $view['eyebrow']  = __('fiche.une_serie_de') . $content['creator'];
        $view['poster']   = $content['poster'];
        if (!empty($content['year'])) $view['chips'][] = (string)(int)$content['year'];
        if (!empty($content['total_seasons'])) {
            $view['chips'][] = (int)$content['total_seasons'] . ' saison' . ($content['total_seasons'] > 1 ? 's' : '');
        }
        $view['status']   = $seriesStatusMap[$content['status'] ?? ''] ?? null;
        $view['genres']   = $content['genres'] ?? [];
        $view['avg_like'] = $seriesAvgLikeScore;
        $view['synopsis'] = $content['synopsis'] ?? __('fiche.aucun_resume_disponible');
        $view['radar']    = ['avg' => $seriesStats['averages'], 'user' => $seriesStats['user_note'], 'pol' => $seriesStats['polarization'] ?? 0,
                             'id' => 'seriesChart', 'votes' => $seriesStats['count'], 'dna' => $seriesUserDnaProfile];
        $view['match']    = $seriesDnaMatch;
        if ($localSeriesId) {
            $view['wishlist'] = ['on' => $seriesIsWishlisted, 'fn' => 'toggleSeriesWishlist', 'arg' => $localSeriesId, 'btn' => 'btnSeriesWishlist'];
        }
        $view['cast']     = $content['cast'] ?? [];
        $view['signal']   = ['tv', (int)$tmdbId, __('fiche.signaler_serie')];
        $view['comment_ref'] = 'TV-' . $tmdbId;
        $view['archive_id']  = (int)$tmdbId;

        if ($userId && $localSeriesId) {
            foreach (db_fetch_all('SELECT season_number, scores FROM season_ratings WHERE user_id = ? AND series_id = ?', [$userId, $localSeriesId]) as $snRow) {
                $ratedSeasons[(int)$snRow['season_number']] = json_decode($snRow['scores'], true);
            }
        }
        $refSeriesDna = $localSeriesId ? array_column(
            db_fetch_all('SELECT criterio, avg_score FROM series_dna WHERE series_id = ?', [$localSeriesId]),
            'avg_score', 'criterio'
        ) : [];
        $similarContent = get_similar_content_by_dna($refSeriesDna, 0, (int)$localSeriesId, 12, [
            'type'   => 'tv',
            'genres' => $content['genres'] ?? [],
            'people' => $content['creator'] ?? null,
            'year'   => $content['year'] ?? null,
        ]);
        break;

    case 'season':
        $view['title']    = __('fiche.saison') . (int)$season;
        $view['eyebrow']  = $seriesTitle;
        $view['crumbs']   = [[__('fiche.retour_serie'), content_url('tv', $tmdbId)]];
        $view['poster']   = $content['poster'];
        if (!empty($content['episodes'])) {
            $view['chips'][] = count($content['episodes']) . __('fiche.episode') . (count($content['episodes']) > 1 ? 's' : '');
        }
        $view['synopsis'] = $content['synopsis'] ?? '';
        if ($currentUser && $localSeriesId) {
            $seasonStats = get_season_stats($localSeriesId, $season);
            $view['radar'] = ['avg' => $seasonStats['averages'] ?? [], 'user' => $seasonExistingScores, 'pol' => $seasonStats['polarization'] ?? 0,
                              'id' => 'seasonChart', 'votes' => $seasonStats['count'] ?? 0, 'dna' => null];
        }
        $view['comment_ref'] = 'S-' . $tmdbId . '-' . $season;
        break;

    case 'episode':
        $episodeLabel = 'S' . str_pad($season, 2, '0', STR_PAD_LEFT) . 'E' . str_pad($episode, 2, '0', STR_PAD_LEFT);
        $view['title']    = $content['name'];
        $view['eyebrow']  = $episodeLabel . ($seriesTitle ? ' · ' . $seriesTitle : '');
        $view['crumbs']   = [
            [__('fiche.saison_2') . (int)$season, content_url('tv', $tmdbId, $season)],
            [__('fiche.serie') . ($seriesTitle ? ' : ' . $seriesTitle : ''), content_url('tv', $tmdbId)],
        ];
        $view['poster']   = $content['still'];
        if (!empty($content['air_date'])) $view['chips'][] = $content['air_date'];
        if (!empty($content['runtime']))  $view['chips'][] = (int)$content['runtime'] . ' min';
        $view['synopsis'] = $content['synopsis'] ?? '';
        $view['cast']     = $content['cast'] ?? [];
        if ($nextEpisode) $view['next'] = content_url('tv', $tmdbId, (int)$nextEpisode[0], (int)$nextEpisode[1]);
        if ($currentUser && $localSeriesId) {
            $episodeStats = get_episode_stats($localSeriesId, $season, $episode);
            $view['radar'] = ['avg' => $episodeStats['averages'] ?? [], 'user' => $episodeExistingScores, 'pol' => $episodeStats['polarization'] ?? 0,
                              'id' => 'episodeChart', 'votes' => $episodeStats['count'] ?? 0, 'dna' => null];
        }
        $view['comment_ref'] = 'E-' . $tmdbId . '-' . $season . '-' . $episode;
        break;
}

// ── Notation : configuration du panneau + note déjà enregistrée par le membre ─────────────────
$rateCfg = null;
$hasRated = false;
if ($currentUser) {
    $nouns = fiche_nouns($contentType);
    $rateBase = ['kind' => $contentType, 'subject' => $view['title'], 'chartId' => $view['radar']['id'] ?? '', 'hint' => null];
    switch ($contentType) {
        case 'movie':
            $rateCfg = $rateBase + ['endpoint' => 'api/api_rate.php',
                'fields' => ['content_kind' => 'movie', 'movie_id' => (int)$movieId]];
            $row = db_fetch_one('SELECT scores, like_score, prefs FROM ratings WHERE user_id = ? AND movie_id = ?', [$userId, $movieId]);
            break;
        case 'tv':
            if ($localSeriesId) {
                $rateCfg = $rateBase + ['endpoint' => 'api/api_rate_series_full.php',
                    'fields' => ['content_kind' => 'tv_full', 'movie_id' => $localSeriesId, 'series_id' => $localSeriesId]];
                $rateCfg['hint'] = __('fiche.note_applique_saisons_avez_encore');
                $row = db_fetch_one('SELECT scores, like_score, prefs FROM series_ratings WHERE user_id = ? AND series_id = ?', [$userId, $localSeriesId]);
            }
            break;
        case 'season':
            if ($localSeriesId) {
                $rateCfg = $rateBase + ['endpoint' => 'api/api_rate.php',
                    'fields' => ['content_kind' => 'tv', 'movie_id' => $localSeriesId, 'series_id' => $localSeriesId, 'season_number' => (int)$season]];
                $row = db_fetch_one('SELECT scores, like_score, prefs FROM season_ratings WHERE user_id = ? AND series_id = ? AND season_number = ?', [$userId, $localSeriesId, $season]);
            }
            break;
        case 'episode':
            if ($localSeriesId) {
                $rateCfg = $rateBase + ['endpoint' => 'api/api_rate_episode.php',
                    'fields' => ['content_kind' => 'episode', 'movie_id' => $localSeriesId, 'series_id' => $localSeriesId,
                                 'season_number' => (int)$season, 'episode_number' => (int)$episode, 'total_episodes' => (int)$episodeTotalEpisodes]];
                $row = db_fetch_one('SELECT scores, like_score, prefs FROM episode_ratings WHERE user_id = ? AND series_id = ? AND season_number = ? AND episode_number = ?', [$userId, $localSeriesId, $season, $episode]);
            }
            break;
    }
    if ($rateCfg) {
        $existingScores = !empty($row['scores']) ? (json_decode($row['scores'], true) ?: []) : [];
        $existingPrefs  = !empty($row['prefs'])  ? (json_decode($row['prefs'],  true) ?: []) : [];
        $rateCfg['existing'] = [
            'scores' => array_filter($existingScores, fn($v) => $v !== null),
            'prefs'  => $existingPrefs,
            'like'   => (isset($row['like_score']) && $row['like_score'] !== null) ? (int)$row['like_score'] : null,
        ];
        // ADN actuel du membre : point de départ de l'écran « votre ADN vient d'évoluer »
        $dnaTable = ($contentType === 'movie') ? 'user_dna' : 'user_series_dna';
        $rateCfg['dnaBefore'] = array_column(db_fetch_all("SELECT criterio, avg_score FROM {$dnaTable} WHERE user_id = ?", [$userId]), 'avg_score', 'criterio');
        $hasRated = !empty($rateCfg['existing']['scores']) || $rateCfg['existing']['like'] !== null;
        // Critère proposé par le Séquenceur (radar du spécimen, contenu jamais décrit) : voir rating_axis_for()
        $rateCfg['forced'] = rating_axis_for((string)$userId, $contentType,
            $contentType === 'movie' ? (int)$movieId : (int)$localSeriesId, $rateCfg['existing']['scores']);
    }
}
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <base href="<?= h($baseHref) ?>">
    <title><?= $pageTitle ?></title>
    <link rel="canonical" href="<?= $canonicalUrl ?>">
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta name="description" content="<?= $ogDescription ?>">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="video.movie">
    <meta property="og:title" content="<?= $ogTitle ?>">
    <meta property="og:description" content="<?= $ogDescription ?>">
    <meta property="og:image" content="<?= $ogImage ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $ogTitle ?>">
    <meta name="twitter:description" content="<?= $ogDescription ?>">
    <meta name="twitter:image" content="<?= $ogImage ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <link rel="stylesheet" href="assets/fiche.css?v=<?= filemtime('assets/fiche.css') ?>">
    <?php if (function_exists('renderScripts')) renderScripts(); else { echo '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script><script src="assets/js/radars.js" defer></script>'; } ?>
    <meta name="theme-color" content="#050505">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-fiche">
    <div class="movie-backdrop-blur" style="background-image:url('<?= h($backdropImage) ?>');"></div>

    <div class="container">
        <?php renderHeader($currentUser); ?>

        <main class="fiche" id="fiche" data-kind="<?= h($contentType) ?>">

            <!-- Colonne de gauche : affiche, radar ADN et Match -->
            <aside class="fiche-side">
                <div class="poster-main">
                    <img src="<?= h($view['poster']) ?>" alt="<?= h($view['title']) ?>" onerror="this.src='assets/no-poster.svg'">
                </div>
                <?php if ($view['radar']): $rd = $view['radar']; ?>
                <div class="radar-block">
                    <?php renderRadarChart($rd['avg'], $rd['user'], $rd['pol'], $rd['id'], true, $rd['votes'], $rd['dna']); ?>
                    <?php if ($view['match'] !== null) renderDnaMatchBlock($view['match']); ?>
                </div>
                <?php endif; ?>
            </aside>

            <!-- En-tête : sur-titre + actions, titre, puces -->
            <header class="fiche-head">
                <?php if ($view['crumbs']): ?>
                <nav class="fiche-crumbs" aria-label="<?= _h('fiche.fil_ariane') ?>">
                    <?php foreach ($view['crumbs'] as [$crumbLabel, $crumbUrl]): ?>
                    <a href="<?= h($crumbUrl) ?>"><?= h($crumbLabel) ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php endif; ?>

                <div class="fiche-topbar">
                    <span class="director-tag"><?= h($view['eyebrow']) ?></span>
                    <div class="fiche-actions">
                        <?php if ($currentUser): ?>
                            <?php if ($rateCfg): ?>
                            <button type="button" class="btn-base <?= $hasRated ? 'is-done' : 'active' ?>" data-rate-open>
                                <?= $hasRated ? __('fiche.modifier_ma_note') : h($nouns['rate']) ?>
                            </button>
                            <?php endif; ?>
                            <?php if ($view['wishlist']): $wl = $view['wishlist']; ?>
                            <button type="button" id="<?= h($wl['btn']) ?>" class="btn-base <?= $wl['on'] ? 'btn-wishlisted' : '' ?>"
                                    onclick="<?= h($wl['fn']) ?>(<?= (int)$wl['arg'] ?>)">
                                <?= $wl['on'] ? __('fiche.dans_ma_watchlist') : __('fiche.ajouter_ma_watchlist') ?>
                            </button>
                            <?php endif; ?>
                            <?php if ($view['next']): ?>
                            <a class="btn-base" href="<?= h($view['next']) ?>"><?= _h('commun.episode_suivant') ?></a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a class="btn-base active" href="login.php"><?= _h('fiche.connecter_noter') ?></a>
                        <?php endif; ?>
                    </div>
                </div>

                <h1 class="fiche-title"><?= h($view['title']) ?></h1>

                <?php if ($view['chips'] || $view['status'] || $view['avg_like'] !== null || $view['genres']): ?>
                <div class="fiche-meta">
                    <?php foreach ($view['chips'] as $chip): ?>
                    <span class="badge-meta"><?= h($chip) ?></span>
                    <?php endforeach; ?>
                    <?php if ($view['status']): ?>
                    <span class="badge-meta badge-status" style="color:<?= h($view['status']['color']) ?>;"><?= h($view['status']['label']) ?></span>
                    <?php endif; ?>
                    <?php if ($view['avg_like'] !== null): $al = (float)$view['avg_like']; ?>
                    <span class="badge-meta badge-like <?= $al >= 0 ? 'is-pos' : 'is-neg' ?>"
                          title="<?= _h('fiche.appreciation_moyenne_communaute_10') ?>">★ <?= ($al > 0 ? '+' : '') . $al ?></span>
                    <?php endif; ?>
                    <?php if ($view['genres'] && ($view['chips'] || $view['status'] || $view['avg_like'] !== null)): ?><span class="fiche-meta__sep" aria-hidden="true"></span><?php endif; ?>
                    <?php foreach ($view['genres'] as $g): ?>
                    <span class="genre-badge"><?= h($g) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </header>

            <!-- Corps : synopsis, où regarder, distribution, saisons / épisodes -->
            <div class="fiche-body">
                <?php if ($view['synopsis'] !== '' && $view['synopsis'] !== null): ?>
                <section class="fiche-synopsis">
                    <h3><?= _h('fiche.synopsis') ?></h3>
                    <p><?= h($view['synopsis']) ?></p>
                </section>
                <?php endif; ?>

                <?php if ($contentType === 'movie'): ?>
                    <div class="movie-streaming"><?php renderWatchProviders($movieId, '', $userPlatformIds); ?></div>
                <?php elseif ($contentType === 'tv'): ?>
                    <?php fiche_render_tv_watch($tmdbId, $content, $userPlatformIds, $seriesStartEp); ?>
                <?php elseif ($contentType === 'episode'): ?>
                    <?php fiche_render_episode_watch($content); ?>
                <?php endif; ?>

                <?php fiche_render_cast($view['cast'], 10); ?>
                <?php if ($contentType === 'tv'): ?>
                    <?php fiche_render_seasons($content['seasons'] ?? [], $tmdbId, $ratedSeasons, (bool)$currentUser); ?>
                <?php elseif ($contentType === 'season'): ?>
                    <?php fiche_render_episodes($content['episodes'] ?? [], $tmdbId, (int)$season); ?>
                <?php endif; ?>
            </div>

            <?php if ($rateCfg) renderRatePanel($rateCfg); ?>

            <!-- Sous la fiche : saga, même genre, commentaires, pied -->
            <div class="fiche-below">
                <?php if (!empty($saga['parts'])):
                    fiche_render_movie_row(__('fiche.la_saga') . mb_strtoupper($saga['name']), $saga['parts'],
                        '- ' . (int)$saga['total'] . ' films');
                endif; ?>
                <?php fiche_render_movie_row(__('fiche.dans_meme_genre'), $similarContent); ?>

                <?php if ($view['comment_ref'] && feature_enabled('comments')) renderCommentSection($view['comment_ref'], $currentUser, $userId); ?>

                <div class="fiche-foot">
                    <?php if ($currentUser && $view['signal']): ?>
                    <button type="button" onclick="openSignal('<?= h($view['signal'][0]) ?>', <?= (int)$view['signal'][1] ?>)"><?= h($view['signal'][2]) ?></button>
                    <?php endif; ?>
                    <?php if ($contentType === 'movie' && has_role('admin')): ?>
                    <button type="button" class="is-danger" onclick="window.purgeFilm(<?= (int)$movieId ?>)"><?= _h('fiche.purger_archive') ?></button>
                    <?php endif; ?>
                    <?php if ($view['archive_id']): ?><span class="fiche-foot__id"><?= _h('fiche.archive', ['view' => (int)$view['archive_id']]) ?></span><?php endif; ?>
                </div>
                <div class="fiche-attrib"><?php renderTMDBAttribution(); ?></div>
            </div>

        </main>
    </div>

    <div class="flex-spacer"></div>
    <?php renderFooter(); ?>

    <?php if ($currentUser): ?>
        <?php renderSignalModal(); ?>
        <script src="/assets/js/fiche.js?v=<?= filemtime('assets/js/fiche.js') ?>" defer></script>
    <?php endif; ?>
    <?php if ($contentType === 'episode' && $currentUser): ?>
    <script>
        window.__nextEpisode = <?= $nextEpisode ? json_encode($nextEpisode) : 'null' ?>;
        <?php if (function_exists('has_vip_access') && has_vip_access()): ?>
        window.__vsEpUrl = <?= json_encode('https://player.adnmovie.fr/embed/tv/' . (int)$content['series_id'] . '/' . (int)$content['season_number'] . '/' . (int)$content['episode_number'] . '?ds_lang=fr,en&autonext=1') ?>;
        window.__vsEpCtx = <?= json_encode(['type'=>'tv','tmdb_id'=>(int)$content['series_id'],'season'=>(int)$content['season_number'],'episode'=>(int)$content['episode_number']]) ?>;
        if (new URLSearchParams(location.search).get('autoplay') === '1') {
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof openVidsrcModal === 'function') openVidsrcModal(window.__vsEpUrl, window.__vsEpCtx);
            });
        }
        <?php endif; ?>
    </script>
    <?php endif; ?>
    <script src="assets/js/h-scroll.js?v=<?= filemtime('assets/js/h-scroll.js') ?>" defer></script>
    <?php if ($rateCfg): ?><script src="assets/js/rate-panel.js?v=<?= filemtime('assets/js/rate-panel.js') ?>" defer></script><?php endif; ?>
</body>
</html>
