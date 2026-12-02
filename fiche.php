<?php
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
require_once 'components/modal-rate.php';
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
    echo '<div style="font-size:0.58rem;font-weight:800;letter-spacing:1.5px;color:var(--text-dim);text-transform:uppercase;">Match ADN</div>';
    echo '<div style="font-size:1.2rem;font-weight:900;color:' . $gColor . ';">' . $g . '%</div>';
    echo '</div>';

    if ($forts) {
        echo '<div style="font-size:0.56rem;color:var(--text-dim);margin-bottom:3px;">Points forts</div>';
        echo '<div style="display:flex;flex-wrap:wrap;gap:3px;margin-bottom:7px;">';
        foreach ($forts as $f) {
            echo '<span style="font-size:0.56rem;padding:2px 5px;border-radius:4px;background:rgba(157,255,176,0.1);color:#9dffb0;border:1px solid rgba(157,255,176,0.2);">' . htmlspecialchars($f['label']) . '</span>';
        }
        echo '</div>';
    }
    if ($frictions) {
        echo '<div style="font-size:0.56rem;color:var(--text-dim);margin-bottom:3px;">Points de friction</div>';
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
        die("Erreur critique : Impossible de charger les données de ce film.");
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
    $pageTitle     = h($movie['title']) . ' · ADN Movie';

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
    $pageTitle     = h($content['title']) . ' · ADN Movie';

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
    $pageTitle     = 'Saison ' . $season . ($seriesTitle ? ' — ' . h($seriesTitle) : '') . ' · ADN Movie';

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
    $pageTitle     = h($content['name']) . ' — S' . str_pad($season, 2, '0', STR_PAD_LEFT) . 'E' . str_pad($episode, 2, '0', STR_PAD_LEFT) . ' · ADN Movie';
}

// ── SEO ───────────────────────────────────────────────────────────────────────
$ogRawDesc  = match($contentType) {
    'movie'  => $movie['synopsis']   ?? '',
    default  => $content['synopsis'] ?? '',
};
$ogRawClean = strip_tags($ogRawDesc);
$ogDescBase = mb_substr($ogRawClean, 0, 120) . (mb_strlen($ogRawClean) > 120 ? '…' : '');

if ($contentType === 'movie' && !empty($stats['averages'])) {
    $labels = ['Complexité','Prévisibilité','Intensité','Malaise','Stylisation','Dynamique','Dépaysement','Cohérence'];
    $adnParts = [];
    foreach ($labels as $i => $label) {
        $val = $stats['averages'][$i] ?? 0;
        if ($val != 0) $adnParts[] = $label . ' ' . ($val > 0 ? '+' : '') . round($val, 1);
    }
    if (!empty($adnParts)) {
        $ogDescBase .= "\nADN : " . implode("\n", $adnParts);
    }
    if ($avgLikeScore !== null) {
        $ogDescBase .= "\nNote : " . ($avgLikeScore > 0 ? '+' : '') . $avgLikeScore . '/10';
    }
}

$ogDescription = h(mb_substr($ogDescBase, 0, 500));
if (str_starts_with($backdropImage, 'http')) {
    $ogImage = h($backdropImage);
} elseif (!empty($backdropImage) && $backdropImage !== 'assets/no-poster.svg') {
    $ogImage = 'https://adnmovie.fr/' . ltrim($backdropImage, '/');
} else {
    $ogImage = 'https://adnmovie.fr/assets/Icons/Named_logo1.png';
}
$ogTitle       = h(strip_tags($pageTitle));
$canonicalUrl  = 'https://adnmovie.fr/fiche.php?id=' . $tmdbId
    . ($type !== 'movie' ? '&type=' . $type : '')
    . ($season  ? '&season='  . $season  : '')
    . ($episode ? '&episode=' . $episode : '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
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
    <?php if (function_exists('renderScripts')) renderScripts(); else { echo '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script><script src="assets/js/radars.js" defer></script><script src="assets/js/ui.js" defer></script>'; } ?>
    <meta name="theme-color" content="#050505">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-fiche">
    <div class="movie-backdrop-blur" style="background-image:url('<?= h($backdropImage) ?>');"></div>

    <div class="container">
        <?php renderHeader($currentUser); ?>

        <main class="movie-detail-layout">

<?php if ($contentType === 'movie'): ?>
            <!-- ══════════════════════════════════════════════════════════════ -->
            <!-- FILM                                                           -->
            <!-- ══════════════════════════════════════════════════════════════ -->

            <header class="movie-mobile-header">
                <span class="director-tag">Un film de <?= h($movie['director'] ?? 'Inconnu') ?></span>
                <h1><?= h($movie['title']) ?></h1>
                <span style="font-size:0.62rem;color:var(--text-dim);font-family:monospace;opacity:0.6;">Archive : #<?= (int)$movieId ?></span>
            </header>

            <aside class="movie-sidebar">
                <div class="poster-main">
                    <img src="<?= h($movie['poster']) ?>" alt="<?= h($movie['title']) ?>">
                </div>
                <div class="radar-block">
                    <?php renderRadarChart(
                        $stats['averages'],
                        $stats['user_note'],
                        $stats['polarization'] ?? 0,
                        'movieChart',
                        true,
                        $voteCount,
                        $userDnaProfile
                    ); ?>
                    <?php if ($avgLikeScore !== null): ?>
                        <div style="margin-top:14px;text-align:center;padding:10px;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:10px;">
                            <div style="font-size:0.6rem;font-weight:800;letter-spacing:1.5px;color:var(--text-dim);text-transform:uppercase;margin-bottom:4px;">Appréciation</div>
                            <div style="font-size:1.4rem;font-weight:900;color:<?= $avgLikeScore >= 0 ? 'var(--pastel-blue)' : '#f87171' ?>;">
                                <?= $avgLikeScore > 0 ? '+' : '' ?><?= $avgLikeScore ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($dnaMatch !== null): ?>
                        <?php renderDnaMatchBlock($dnaMatch); ?>
                    <?php endif; ?>
                    <?php if ($currentUser): ?>
                        <div style="margin-top:15px; display:flex; flex-direction:column; gap:8px;">
                            <button class="btn-base active" onclick="openRateModal()" style="width:100%;">
                                <?= $stats['user_note'] ? 'Modifier mon analyse' : 'Analyser ce film' ?>
                            </button>
                            <button id="btnWishlist"
                                    class="btn-base <?= $isWishlisted ? 'btn-wishlisted' : '' ?>"
                                    onclick="toggleWishlist(<?= (int)$movieId ?>)"
                                    style="width:100%;">
                                <?= $isWishlisted ? '🔖 Dans ma wishlist' : '+ Ajouter à ma watchlist' ?>
                            </button>
                        </div>
                        <button onclick="openSignal('movie', <?= (int)$movieId ?>)"
                                style="background:none;border:none;color:var(--text-dim);font-size:0.62rem;cursor:pointer;margin-top:8px;opacity:0.5;width:100%;text-align:center;transition:opacity 0.2s;"
                                onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.5'">
                            Signaler ce film
                        </button>
                    <?php endif; ?>
                </div>
            </aside>

            <section class="movie-info-content">
                <header class="movie-header">
                    <span class="director-tag">Un film de <?= h($movie['director'] ?? 'Inconnu') ?></span>
                    <h1><?= h($movie['title']) ?></h1>
                    <span style="font-size:0.62rem;color:var(--text-dim);font-family:monospace;opacity:0.6;display:block;margin-top:2px;">Archive : #<?= (int)$movieId ?></span>
                    <div class="meta-row" style="display:flex; gap:10px; margin-top:10px;">
                        <span class="badge-meta">📅 <?= h($movie['year']) ?></span>
                        <?php if (!empty($movie['runtime'])): ?>
                            <span class="badge-meta">⏱️ <?= $movie['runtime'] ?> min</span>
                        <?php endif; ?>
                    </div>
                    <div class="genre-container" style="display:flex; gap:8px; margin-top:15px;">
                        <?php
                        $genres = is_array($movie['genres']) ? $movie['genres'] : json_decode($movie['genres'] ?? '[]', true);
                        foreach ($genres as $g):
                        ?>
                            <span class="genre-badge"><?= h(is_array($g) ? ($g['name'] ?? '') : $g) ?></span>
                        <?php endforeach; ?>
                    </div>
                </header>

                <div class="movie-synopsis" style="margin-top:30px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:10px;">SYNOPSIS</h3>
                    <p style="line-height:1.6; color:var(--text-muted);"><?= h($movie['synopsis'] ?? 'Aucun résumé disponible.') ?></p>
                </div>

                <div class="movie-streaming">
                    <?php renderWatchProviders($movieId, '', $userPlatformIds); ?>
                </div>

                <?php
                $cast = is_array($movie['cast']) ? $movie['cast'] : json_decode($movie['cast_data'] ?? '[]', true);
                if (!empty($cast)):
                ?>
                <div class="movie-cast-section" style="margin-top:40px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim);">DISTRIBUTION</h3>
                    <div class="cast-grid">
                        <?php foreach (array_slice($cast, 0, 6) as $actor) renderCastCard($actor); ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (feature_enabled('comments')) renderCommentSection('M-' . $movieId, $currentUser, $userId); ?>

                <?php
                $refMovieDna = array_column(
                    db_fetch_all('SELECT criterio, avg_score FROM movie_dna WHERE movie_id = ?', [$movieId]),
                    'avg_score', 'criterio'
                );
                // Saga (collection TMDB) : tous les autres films de la franchise, dans l'ordre
                $saga = null;
                try { $saga = get_movie_saga($movieId); } catch (Throwable $e) { error_log('saga : ' . $e->getMessage()); }
                if (!empty($saga['parts'])):
                ?>
                <div style="margin-top:50px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:16px;">
                        LA SAGA · <?= h(mb_strtoupper($saga['name'])) ?>
                        <?php if ($saga['position'] > 0): ?>
                            <span style="opacity:0.6; letter-spacing:1px;">— film <?= (int)$saga['position'] ?>/<?= (int)$saga['total'] ?></span>
                        <?php endif; ?>
                    </h3>
                    <div class="h-scroll">
                        <?php foreach ($saga['parts'] as $item):
                            renderMovieCard($item, [
                                'show_meta'    => true,
                                'show_badges'  => false,
                                'content_type' => 'movie',
                            ]);
                        endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php
                $similarContent = get_similar_content_by_dna($refMovieDna, $movieId, 0, 12, [
                    'type'          => 'movie',
                    'genres'        => $movie['genres'] ?? [],
                    'people'        => $movie['director'] ?? null,
                    'year'          => $movie['year'] ?? null,
                    'collection_id' => $saga['id'] ?? 0,
                ]);
                if (!empty($similarContent)):
                ?>
                <div style="margin-top:50px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:16px;">DANS LE MÊME GENRE</h3>
                    <div class="h-scroll">
                        <?php foreach ($similarContent as $item):
                            renderMovieCard($item, [
                                'show_meta'    => true,
                                'show_badges'  => false,
                                'content_type' => $item['content_type'],
                            ]);
                        endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (has_role('admin')): ?>
                <div style="margin-top:40px; text-align:right;">
                    <button onclick="window.purgeFilm(<?= $movieId ?>)" style="background:none; border:none; color:rgba(255,77,77,0.4); font-size:0.6rem; cursor:pointer; text-transform:uppercase; letter-spacing:1px;">
                        ⌫ Purger l'archive
                    </button>
                </div>
                <?php endif; ?>

                <div style="margin-top:30px; opacity:0.3;">
                    <?php renderTMDBAttribution(); ?>
                </div>
            </section>

<?php elseif ($contentType === 'tv'): ?>
            <!-- ══════════════════════════════════════════════════════════════ -->
            <!-- SÉRIE                                                          -->
            <!-- ══════════════════════════════════════════════════════════════ -->

            <header class="movie-mobile-header">
                <span class="director-tag">Une série de <?= h($content['creator']) ?></span>
                <h1><?= h($content['title']) ?></h1>
            </header>

            <aside class="movie-sidebar">
                <div class="poster-main">
                    <img src="<?= h($content['poster']) ?>" alt="<?= h($content['title']) ?>">
                </div>
                <div class="radar-block">
                    <?php renderRadarChart(
                        $seriesStats['averages'],
                        $seriesStats['user_note'],
                        $seriesStats['polarization'] ?? 0,
                        'seriesChart',
                        true,
                        $seriesStats['count'],
                        $seriesUserDnaProfile
                    ); ?>
                    <?php if ($seriesAvgLikeScore !== null): ?>
                        <div style="margin-top:14px;text-align:center;padding:10px;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:10px;">
                            <div style="font-size:0.6rem;font-weight:800;letter-spacing:1.5px;color:var(--text-dim);text-transform:uppercase;margin-bottom:4px;">Appréciation</div>
                            <div style="font-size:1.4rem;font-weight:900;color:<?= $seriesAvgLikeScore >= 0 ? 'var(--pastel-blue)' : '#f87171' ?>;">
                                <?= $seriesAvgLikeScore > 0 ? '+' : '' ?><?= $seriesAvgLikeScore ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($seriesDnaMatch !== null): ?>
                        <?php renderDnaMatchBlock($seriesDnaMatch); ?>
                    <?php endif; ?>
                    <?php if ($currentUser): ?>
                        <?php if ($seriesExistingScores): ?>
                            <p style="margin-top:12px; font-size:0.68rem; color:var(--text-dim); text-align:center; line-height:1.4;">
                                Moyenne de vos analyses de saisons
                            </p>
                        <?php else: ?>
                            <p style="margin-top:12px; font-size:0.68rem; color:var(--text-dim); text-align:center; line-height:1.4;">
                                Notez chaque saison pour construire votre analyse
                            </p>
                        <?php endif; ?>
                        <div style="margin-top:10px; display:flex; flex-direction:column; gap:8px;">
                            <?php if (!empty($seriesLocalId)): ?>
                            <button class="btn-base active" onclick="openRateModal()" style="width:100%;">
                                <?= $seriesExistingScores ? 'Modifier mon analyse de la série' : 'Analyser la série complète' ?>
                            </button>
                            <?php endif; ?>
                            <button id="btnSeriesWishlist"
                                    class="btn-base <?= $seriesIsWishlisted ? 'btn-wishlisted' : '' ?>"
                                    onclick="toggleSeriesWishlist(<?= (int)($seriesLocalId ?? 0) ?>)"
                                    style="width:100%;">
                                <?= $seriesIsWishlisted ? '🔖 Dans ma wishlist' : '+ Ajouter à ma watchlist' ?>
                            </button>
                        </div>
                        <button onclick="openSignal('tv', <?= (int)$tmdbId ?>)"
                                style="background:none;border:none;color:var(--text-dim);font-size:0.62rem;cursor:pointer;margin-top:8px;opacity:0.5;width:100%;text-align:center;transition:opacity 0.2s;"
                                onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.5'">
                            Signaler cette série
                        </button>
                    <?php endif; ?>
                </div>
            </aside>

            <section class="movie-info-content">
                <header class="movie-header">
                    <span class="director-tag">Une série de <?= h($content['creator']) ?></span>
                    <h1><?= h($content['title']) ?></h1>
                    <div class="meta-row" style="display:flex; gap:10px; margin-top:10px; flex-wrap:wrap; align-items:center;">
                        <?php if ($content['year']): ?>
                            <span class="badge-meta">📅 <?= (int)$content['year'] ?></span>
                        <?php endif; ?>
                        <?php if ($content['total_seasons']): ?>
                            <span class="badge-meta"><?= (int)$content['total_seasons'] ?> saison<?= $content['total_seasons'] > 1 ? 's' : '' ?></span>
                        <?php endif; ?>
                        <?php
                        $statusMap = [
                            'Returning Series' => ['label' => 'En cours',       'color' => '#4CAF82'],
                            'Ended'            => ['label' => 'Terminée',        'color' => '#888'],
                            'Canceled'         => ['label' => 'Annulée',         'color' => '#FA6B6B'],
                            'Cancelled'        => ['label' => 'Annulée',         'color' => '#FA6B6B'],
                            'In Production'    => ['label' => 'En production',   'color' => '#F4A94A'],
                            'Planned'          => ['label' => 'Planifiée',       'color' => '#7EB8F7'],
                            'Pilot'            => ['label' => 'Pilote',          'color' => '#B98FE0'],
                        ];
                        $s = $statusMap[$content['status'] ?? ''] ?? null;
                        if ($s):
                        ?>
                            <span style="font-size:0.6rem; font-weight:900; padding:3px 8px; border-radius:20px; text-transform:uppercase; letter-spacing:.5px; background:<?= $s['color'] ?>22; color:<?= $s['color'] ?>; border:1px solid <?= $s['color'] ?>55;">
                                <?= $s['label'] ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($content['genres'])): ?>
                    <div class="genre-container" style="display:flex; gap:8px; flex-wrap:wrap; margin-top:15px;">
                        <?php foreach ($content['genres'] as $g): ?>
                            <span class="genre-badge"><?= h($g) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </header>

                <div class="movie-synopsis" style="margin-top:30px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:10px;">SYNOPSIS</h3>
                    <p style="line-height:1.6; color:var(--text-muted);"><?= h($content['synopsis'] ?? 'Aucun résumé disponible.') ?></p>
                </div>

                <?php
                // Providers pour la série
                _ensure_provider_columns('series');
                $tvProviders = fetch_tmdb_series_watch_providers($tmdbId);
                $tvTitle     = $content['title'] ?? '';
                $tvYear      = (int)($content['year'] ?? 0);

                // YouTube
                $tvAllIds    = array_map(fn($p) => (int)$p['provider_id'],
                    array_merge($tvProviders['flatrate'] ?? [], $tvProviders['buy'] ?? []));
                $tvRow       = db_fetch_one('SELECT youtube_id FROM series WHERE tmdb_id = ?', [$tmdbId]);
                $tvYoutubeId = 'NONE';
                if (!empty(array_intersect($tvAllIds, [188, 192]))) {
                    $tvYoutubeId = ($tvRow['youtube_id'] !== null)
                        ? $tvRow['youtube_id']
                        : _fetch_and_cache_youtube_id($tmdbId, $tvTitle, $tvYear, 'series');
                }

                // JustWatch URL spécifique à la série
                $tvJwUrl = _justwatch_url($tvTitle, 'tv');

                // Trier flatrate : possédés en premier
                if (!empty($tvProviders['flatrate']) && !empty($userPlatformIds)) {
                    usort($tvProviders['flatrate'], fn($a, $b) =>
                        in_array((int)$b['provider_id'], $userPlatformIds) <=> in_array((int)$a['provider_id'], $userPlatformIds)
                    );
                }

                $tvHasProviders = !empty($tvProviders['flatrate']) || !empty($tvProviders['buy']);
                if ($tvHasProviders || !empty($seriesStartEp)):
                ?>
                <div class="movie-streaming" style="margin-top:30px;">
                    <div class="watch-providers">
                        <h3>OÙ REGARDER ?</h3>
                        <?php if (!empty($tvProviders['flatrate'])): ?>
                            <div class="provider-section">
                                <span class="provider-type">Streaming</span>
                                <div class="provider-logos">
                                    <?php foreach ($tvProviders['flatrate'] as $p):
                                        _render_provider_link($p, $tvTitle, $tvYoutubeId, $tvJwUrl, 'tv', $userPlatformIds, true);
                                    endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($tvProviders['buy'])): ?>
                            <div class="provider-section">
                                <span class="provider-type">Achat / Location</span>
                                <div class="provider-logos">
                                    <?php foreach ($tvProviders['buy'] as $p):
                                        _render_provider_link($p, $tvTitle, $tvYoutubeId, $tvJwUrl, 'tv', [], false);
                                    endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($seriesStartEp)): ?>
                            <?php
                                $vsStartUrl = 'https://player.adnmovie.fr/embed/tv/' . (int)$tmdbId . '/'
                                    . (int)$seriesStartEp['season_number'] . '/' . (int)$seriesStartEp['episode_number']
                                    . '?ds_lang=fr,en&autonext=1';
                                $vsStartCtx = htmlspecialchars(json_encode([
                                    'type'    => 'tv',
                                    'tmdb_id' => (int)$tmdbId,
                                    'season'  => (int)$seriesStartEp['season_number'],
                                    'episode' => (int)$seriesStartEp['episode_number'],
                                ]), ENT_QUOTES);
                            ?>
                            <div class="provider-section" style="margin-top:10px;">
                                <span class="provider-type" style="opacity:0.4;">VIP</span>
                                <div class="provider-logos">
                                    <button data-url="<?= h($vsStartUrl) ?>" data-ctx="<?= $vsStartCtx ?>"
                                            onclick="openVidsrcModal(this.dataset.url, JSON.parse(this.dataset.ctx))"
                                            style="background:none; border:1px solid rgba(255,255,255,0.15); color:rgba(255,255,255,0.45); font-size:0.6rem; cursor:pointer; text-transform:uppercase; letter-spacing:1px; padding:7px 12px; border-radius:8px; white-space:nowrap;">
                                        ▶ Regarder la série
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if ($tvHasProviders): ?>
                        <div class="justwatch-attribution">
                            <small>Données fournies par JustWatch via TMDB</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="movie-streaming" style="margin-top:30px;">
                    <p class="no-providers">Non disponible en streaming actuellement.</p>
                </div>
                <?php endif; ?>

                <?php if (!empty($content['seasons'])): ?>
                <?php
                // Pré-charger les notes de saison de l'utilisateur pour cette série
                $userSeasonNotes = [];
                if ($userId && isset($seriesLocalId)) {
                    $snRows = db_fetch_all(
                        'SELECT season_number, scores FROM season_ratings
                         WHERE user_id = ? AND series_id = ?',
                        [$userId, $seriesLocalId]
                    );
                    foreach ($snRows as $snRow) {
                        $userSeasonNotes[(int)$snRow['season_number']] = json_decode($snRow['scores'], true);
                    }
                }
                ?>
                <div class="seasons-section" style="margin-top:30px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:15px;">SAISONS</h3>
                    <div class="seasons-grid" style="display:flex; flex-wrap:wrap; gap:12px;">
                        <?php foreach ($content['seasons'] as $s):
                            $sNum   = (int)$s['season_number'];
                            $sRated = isset($userSeasonNotes[$sNum]);
                        ?>
                        <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv&season=<?= $sNum ?>"
                           class="season-card"
                           style="display:flex; flex-direction:column; align-items:center; gap:6px; text-decoration:none; color:var(--text-main); background:var(--card-bg, rgba(255,255,255,0.04)); border-radius:10px; padding:10px; width:100px; text-align:center; transition:background 0.2s; position:relative;"
                           onmouseover="this.style.background='rgba(255,255,255,0.08)'"
                           onmouseout="this.style.background='var(--card-bg, rgba(255,255,255,0.04))'">
                            <?php if ($sRated): ?>
                                <span style="position:absolute; top:6px; right:6px; font-size:0.6rem; background:#4CAF8222; color:#4CAF82; border:1px solid #4CAF8255; border-radius:20px; padding:1px 5px;">✓</span>
                            <?php endif; ?>
                            <img alt="" src="<?= h($s['poster_path']) ?>"
                                 alt="<?= h($s['name']) ?>"
                                 style="width:80px; border-radius:8px; aspect-ratio:2/3; object-fit:cover;"
                                 onerror="this.src='assets/no-poster.jpg'">
                            <span style="font-size:0.78rem; font-weight:600;"><?= h($s['name']) ?></span>
                            <span style="font-size:0.68rem; color:var(--text-dim);"><?= (int)$s['episode_count'] ?> épisodes</span>
                            <?php if ($userId): ?>
                                <span style="font-size:0.62rem; color:var(--text-dim); margin-top:2px;">
                                    <?= $sRated ? '✏️ Modifier' : '+ Analyser' ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($content['cast'])): ?>
                <div class="movie-cast-section" style="margin-top:40px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim);">DISTRIBUTION</h3>
                    <div class="cast-grid">
                        <?php foreach (array_slice($content['cast'], 0, 6) as $actor) renderCastCard($actor); ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (feature_enabled('comments')) renderCommentSection('TV-' . $tmdbId, $currentUser, $userId); ?>

                <?php
                $seriesLocalIdForDna = isset($seriesLocalRow['id']) ? (int)$seriesLocalRow['id'] : 0;
                $refSeriesDna = $seriesLocalIdForDna ? array_column(
                    db_fetch_all('SELECT criterio, avg_score FROM series_dna WHERE series_id = ?', [$seriesLocalIdForDna]),
                    'avg_score', 'criterio'
                ) : [];
                $similarContent = get_similar_content_by_dna($refSeriesDna, 0, $seriesLocalIdForDna, 12, [
                    'type'   => 'tv',
                    'genres' => $content['genres'] ?? [],
                    'people' => $content['creator'] ?? null,
                    'year'   => $content['year'] ?? null,
                ]);
                if (!empty($similarContent)):
                ?>
                <div style="margin-top:50px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:16px;">DANS LE MÊME GENRE</h3>
                    <div class="h-scroll">
                        <?php foreach ($similarContent as $item):
                            renderMovieCard($item, [
                                'show_meta'    => true,
                                'show_badges'  => false,
                                'content_type' => $item['content_type'],
                            ]);
                        endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div style="margin-top:30px; opacity:0.3;">
                    <?php renderTMDBAttribution(); ?>
                </div>
            </section>

<?php elseif ($contentType === 'season'): ?>
            <!-- ══════════════════════════════════════════════════════════════ -->
            <!-- SAISON                                                         -->
            <!-- ══════════════════════════════════════════════════════════════ -->

            <header class="movie-mobile-header">
                <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv"
                   style="font-size:0.75rem; color:var(--text-dim); text-decoration:none; display:inline-block; margin-bottom:8px;">
                    ← Retour à la série
                </a>
                <h1>Saison <?= (int)$season ?><?= $seriesTitle ? ' — ' . h($seriesTitle) : '' ?></h1>
            </header>

            <aside class="movie-sidebar">
                <div class="poster-main">
                    <img alt="<?= h($content['title'] ?? '') ?>" src="<?= h($content['poster']) ?>"
                         alt="<?= h($content['name']) ?>"
                         onerror="this.src='assets/no-poster.jpg'">
                </div>
                <?php if ($currentUser && $seasonSeriesLocalId): ?>
                <div class="radar-block">
                    <?php
                    // Radar de la saison : ADN collectif depuis season_ratings pour cette saison
                    $seasonStats = get_season_stats($seasonSeriesLocalId, $season);
                    renderRadarChart(
                        $seasonStats['averages'] ?? [],
                        $seasonExistingScores,
                        $seasonStats['polarization'] ?? 0,
                        'seasonChart',
                        true,
                        $seasonStats['count'] ?? 0
                    );
                    ?>
                    <div style="margin-top:15px; display:flex; flex-direction:column; gap:8px;">
                        <button class="btn-base active" onclick="openRateModal()" style="width:100%;">
                            <?= $seasonExistingScores ? 'Modifier mon analyse' : 'Analyser cette saison' ?>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </aside>

            <section class="movie-info-content">
                <header class="movie-header">
                    <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv"
                       style="font-size:0.75rem; color:var(--text-dim); text-decoration:none; display:inline-block; margin-bottom:8px;">
                        ← Retour à la série
                    </a>
                    <h1>Saison <?= (int)$season ?><?= $seriesTitle ? ' — ' . h($seriesTitle) : '' ?></h1>
                </header>

                <?php if (!empty($content['synopsis'])): ?>
                <div class="movie-synopsis" style="margin-top:30px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:10px;">SYNOPSIS</h3>
                    <p style="line-height:1.6; color:var(--text-muted);"><?= h($content['synopsis']) ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($content['episodes'])): ?>
                <div class="episodes-list" style="margin-top:30px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:15px;">ÉPISODES</h3>
                    <div style="display:flex; flex-direction:column; gap:16px;">
                        <?php foreach ($content['episodes'] as $ep): ?>
                        <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv&season=<?= (int)$season ?>&episode=<?= (int)$ep['episode_number'] ?>"
                           style="display:flex; gap:14px; align-items:flex-start; text-decoration:none; color:var(--text-main); background:var(--card-bg, rgba(255,255,255,0.04)); border-radius:10px; padding:12px; transition:background 0.2s;"
                           onmouseover="this.style.background='rgba(255,255,255,0.08)'"
                           onmouseout="this.style.background='var(--card-bg, rgba(255,255,255,0.04))'">
                            <img alt="" src="<?= h($ep['still_path']) ?>"
                                 alt="Épisode <?= (int)$ep['episode_number'] ?>"
                                 style="width:120px; border-radius:8px; aspect-ratio:16/9; object-fit:cover; flex-shrink:0;"
                                 onerror="this.src='assets/no-poster.jpg'">
                            <div style="flex:1; min-width:0;">
                                <div style="font-size:0.72rem; color:var(--text-dim); margin-bottom:4px; letter-spacing:1px;">
                                    ÉPISODE <?= (int)$ep['episode_number'] ?>
                                    <?php if ($ep['air_date']): ?>
                                        · <?= h($ep['air_date']) ?>
                                    <?php endif; ?>
                                    <?php if ($ep['runtime']): ?>
                                        · <?= (int)$ep['runtime'] ?> min
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:0.9rem; font-weight:600; margin-bottom:6px;"><?= h($ep['name']) ?></div>
                                <?php if (!empty($ep['overview'])): ?>
                                    <p style="font-size:0.78rem; color:var(--text-muted); line-height:1.5; margin:0;
                                              display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden;">
                                        <?= h($ep['overview']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (feature_enabled('comments')) renderCommentSection('S-' . $tmdbId . '-' . $season, $currentUser, $userId); ?>

                <div style="margin-top:30px; opacity:0.3;">
                    <?php renderTMDBAttribution(); ?>
                </div>
            </section>

<?php elseif ($contentType === 'episode'): ?>
            <!-- ══════════════════════════════════════════════════════════════ -->
            <!-- ÉPISODE                                                        -->
            <!-- ══════════════════════════════════════════════════════════════ -->

            <?php
            $episodeLabel = 'S' . str_pad($season, 2, '0', STR_PAD_LEFT) . 'E' . str_pad($episode, 2, '0', STR_PAD_LEFT);
            ?>

            <header class="movie-mobile-header">
                <div style="display:flex; gap:16px; margin-bottom:8px;">
                    <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv&season=<?= (int)$season ?>"
                       style="font-size:0.75rem; color:var(--text-dim); text-decoration:none;">
                        ← Saison <?= (int)$season ?>
                    </a>
                    <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv"
                       style="font-size:0.75rem; color:var(--text-dim); text-decoration:none;">
                        ← Série<?= $seriesTitle ? ' : ' . h($seriesTitle) : '' ?>
                    </a>
                </div>
                <span class="director-tag"><?= $episodeLabel ?></span>
                <h1><?= h($content['name']) ?></h1>
                <?php if ($nextEpisode): ?>
                <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv&season=<?= $nextEpisode[0] ?>&episode=<?= $nextEpisode[1] ?>"
                   style="display:inline-flex;align-items:center;gap:5px;margin-top:6px;font-size:0.7rem;color:var(--text-dim);text-decoration:none;border:1px solid var(--border);border-radius:6px;padding:3px 10px;transition:border-color .15s,color .15s;"
                   onmouseover="this.style.color='var(--text-main)';this.style.borderColor='rgba(255,255,255,0.3)'"
                   onmouseout="this.style.color='var(--text-dim)';this.style.borderColor='var(--border)'">
                    Épisode suivant →
                </a>
                <?php endif; ?>
            </header>

            <aside class="movie-sidebar">
                <div class="poster-main">
                    <img alt="" src="<?= h($content['still']) ?>"
                         alt="<?= h($content['name']) ?>"
                         style="border-radius:10px; width:100%; aspect-ratio:16/9; object-fit:cover;"
                         onerror="this.src='assets/no-poster.jpg'">
                </div>
                <?php if ($content['runtime']): ?>
                <div style="margin-top:10px; text-align:center; font-size:0.78rem; color:var(--text-dim);">
                    ⏱️ <?= (int)$content['runtime'] ?> min
                </div>
                <?php endif; ?>
                <?php if ($nextEpisode): ?>
                <div style="margin-top:10px;">
                    <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv&season=<?= $nextEpisode[0] ?>&episode=<?= $nextEpisode[1] ?>"
                       class="btn-base active" style="display:block;text-align:center;text-decoration:none;">
                        Épisode suivant →
                    </a>
                </div>
                <?php endif; ?>
                <?php if ($currentUser && $episodeSeriesLocalId): ?>
                <div class="radar-block">
                    <?php
                    $episodeStats = get_episode_stats($episodeSeriesLocalId, $season, $episode);
                    renderRadarChart(
                        $episodeStats['averages'] ?? [],
                        $episodeExistingScores,
                        $episodeStats['polarization'] ?? 0,
                        'episodeChart',
                        true,
                        $episodeStats['count'] ?? 0
                    );
                    ?>
                    <div style="margin-top:15px; display:flex; flex-direction:column; gap:8px;">
                        <button class="btn-base active" onclick="openRateModal()" style="width:100%;">
                            <?= $episodeExistingScores ? 'Modifier mon analyse' : 'Analyser cet épisode' ?>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </aside>

            <section class="movie-info-content">
                <header class="movie-header">
                    <div style="display:flex; gap:16px; margin-bottom:8px;">
                        <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv&season=<?= (int)$season ?>"
                           style="font-size:0.75rem; color:var(--text-dim); text-decoration:none;">
                            ← Saison <?= (int)$season ?>
                        </a>
                        <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv"
                           style="font-size:0.75rem; color:var(--text-dim); text-decoration:none;">
                            ← Série<?= $seriesTitle ? ' : ' . h($seriesTitle) : '' ?>
                        </a>
                    </div>
                    <span class="director-tag"><?= $episodeLabel ?></span>
                    <h1><?= h($content['name']) ?></h1>
                    <?php if ($nextEpisode): ?>
                    <a href="fiche.php?id=<?= (int)$tmdbId ?>&type=tv&season=<?= $nextEpisode[0] ?>&episode=<?= $nextEpisode[1] ?>"
                       style="display:inline-flex;align-items:center;gap:5px;margin-top:8px;font-size:0.72rem;color:var(--text-dim);text-decoration:none;border:1px solid var(--border);border-radius:6px;padding:4px 12px;transition:border-color .15s,color .15s;"
                       onmouseover="this.style.color='var(--text-main)';this.style.borderColor='rgba(255,255,255,0.3)'"
                       onmouseout="this.style.color='var(--text-dim)';this.style.borderColor='var(--border)'">
                        Épisode suivant →
                    </a>
                    <?php endif; ?>
                    <div class="meta-row" style="display:flex; gap:10px; margin-top:10px;">
                        <?php if ($content['air_date']): ?>
                            <span class="badge-meta">📅 <?= h($content['air_date']) ?></span>
                        <?php endif; ?>
                        <?php if ($content['runtime']): ?>
                            <span class="badge-meta">⏱️ <?= (int)$content['runtime'] ?> min</span>
                        <?php endif; ?>
                    </div>
                </header>

                <?php if (!empty($content['synopsis'])): ?>
                <div class="movie-synopsis" style="margin-top:30px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim); margin-bottom:10px;">SYNOPSIS</h3>
                    <p style="line-height:1.6; color:var(--text-muted);"><?= h($content['synopsis']) ?></p>
                </div>
                <?php endif; ?>

                <?php if (function_exists('has_vip_access') && has_vip_access() && (!empty($content['tmdb_id']) || !empty($content['imdb_id']))): ?>
                <div class="movie-streaming" style="margin-top:20px;">
                    <div class="watch-providers">
                        <div class="provider-section">
                            <span class="provider-type" style="opacity:0.4;">VIP</span>
                            <div class="provider-logos">
                                <?php
                                    $vsEpUrl = 'https://player.adnmovie.fr/embed/tv/'
                                        . (int)$content['series_id'] . '/'
                                        . (int)$content['season_number'] . '/'
                                        . (int)$content['episode_number']
                                        . '?ds_lang=fr,en&autonext=1';
                                    $vsEpCtx = htmlspecialchars(json_encode([
                                        'type'    => 'tv',
                                        'tmdb_id' => (int)$content['series_id'],
                                        'season'  => (int)$content['season_number'],
                                        'episode' => (int)$content['episode_number'],
                                    ]), ENT_QUOTES);
                                ?>
                                <button data-url="<?= h($vsEpUrl) ?>" data-ctx="<?= $vsEpCtx ?>"
                                        onclick="openVidsrcModal(this.dataset.url, JSON.parse(this.dataset.ctx))"
                                        style="background:none; border:1px solid rgba(255,255,255,0.15); color:rgba(255,255,255,0.45); font-size:0.6rem; cursor:pointer; text-transform:uppercase; letter-spacing:1px; padding:7px 12px; border-radius:8px; white-space:nowrap;">
                                    ▶ Lire l'épisode
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($content['cast'])): ?>
                <div class="movie-cast-section" style="margin-top:40px;">
                    <h3 style="font-size:0.8rem; letter-spacing:2px; color:var(--text-dim);">DISTRIBUTION</h3>
                    <div class="cast-grid">
                        <?php foreach ($content['cast'] as $actor) renderCastCard($actor); ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (feature_enabled('comments')) renderCommentSection('E-' . $tmdbId . '-' . $season . '-' . $episode, $currentUser, $userId); ?>

                <div style="margin-top:30px; opacity:0.3;">
                    <?php renderTMDBAttribution(); ?>
                </div>
            </section>

<?php endif; ?>

        </main>
    </div>

    <div class="flex-spacer"></div>
    <?php renderFooter(); ?>

    <?php if ($contentType === 'movie' && $currentUser): ?>
        <?php renderRateModal($movieId, $stats['user_note_assoc'], $isLiked, $existingLikeScore); ?>
        <?php renderSignalModal(); ?>
        <script src="/assets/js/fiche.js?v=1" defer></script>
    <?php elseif ($contentType === 'tv' && $currentUser && !empty($seriesLocalId)): ?>
        <?php renderRateModal(
            $seriesLocalId,
            $seriesExistingScores,
            $seriesIsLiked ?? false,
            $seriesExistingLikeScore ?? null,
            'tv_full'
        ); ?>
        <?php renderSignalModal(); ?>
        <script>
            window.__seriesLocalId = <?= (int)$seriesLocalId ?>;
        </script>
        <script src="/assets/js/fiche.js?v=1" defer></script>
    <?php elseif ($contentType === 'season' && $currentUser && $seasonSeriesLocalId): ?>
        <?php renderRateModal(
            $seasonSeriesLocalId,
            $seasonExistingScores,
            $seasonIsLiked,
            $seasonExistingLikeScore ?? null,
            'tv',
            $season
        ); ?>
        <script src="/assets/js/fiche.js?v=1" defer></script>
    <?php elseif ($contentType === 'episode' && $currentUser && $episodeSeriesLocalId): ?>
        <?php renderRateModal(
            $episodeSeriesLocalId,
            $episodeExistingScores,
            $episodeIsLiked,
            null,
            'episode',
            $season
        ); ?>
        <script>
            window.__episodeSeriesLocalId = <?= (int)$episodeSeriesLocalId ?>;
            window.__episodeSeasonNumber  = <?= (int)$season ?>;
            window.__episodeNumber        = <?= (int)$episode ?>;
            window.__episodeTotalEpisodes = <?= (int)$episodeTotalEpisodes ?>;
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
        <script src="/assets/js/fiche.js?v=1" defer></script>
    <?php endif; ?>
</body>
</html>