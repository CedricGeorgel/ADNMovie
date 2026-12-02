<?php

require_once 'functions/utils.php';
require_once 'functions/api_tmdb.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';
require_once 'components/search-bar.php';
require_once 'components/movie-card.php';
require_once 'functions/core_db.php'; // Sécurité : ajout explicite de la connexion BDD

$currentUser = isset($_SESSION['user_id']) ? get_user_by_id($_SESSION['user_id']) : null;
$userId      = $_SESSION['user_id'] ?? null;

// ── CONTINUER À REGARDER ──────────────────────────────────────────────────────
$continueWatching = [];
if ($userId && has_vip_access()) {
    // Films et épisodes en cours (non terminés, > 60 s regardé)
    // Déduplique par tmdb_id en gardant la ligne la plus récente (bug MySQL NULL dans UNIQUE KEY).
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
        WHERE wp.user_id = ? AND wp.content_type = 'movie' AND wp.completed = 0 AND wp.progress > 60
        ORDER BY wp.updated_at DESC LIMIT 5
    ", [$userId, $userId]);

    $cwEps = db_fetch_all("
        SELECT 'tv' AS content_type, wp.tmdb_id, wp.season_number, wp.episode_number,
               wp.progress, wp.duration, wp.updated_at, 0 AS is_next, 0 AS is_waiting, 0 AS is_new_episode,
               s.title, s.poster, s.year
        FROM watch_progress wp
        JOIN series s ON s.tmdb_id = wp.tmdb_id
        WHERE wp.user_id = ? AND wp.content_type = 'tv' AND wp.completed = 0 AND wp.progress > 60
        ORDER BY wp.updated_at DESC LIMIT 5
    ", [$userId]);

    // Dernier épisode terminé par série (1 requête, pas de N+1)
    $inProgressSeriesIds = array_column($cwEps, 'tmdb_id');
    $lastDone = db_fetch_all("
        SELECT wp.tmdb_id, wp.season_number, wp.episode_number, wp.updated_at,
               s.title, s.poster, s.status AS series_status
        FROM watch_progress wp
        JOIN series s ON s.tmdb_id = wp.tmdb_id
        WHERE wp.user_id = ? AND wp.content_type = 'tv' AND wp.completed = 1
          AND NOT EXISTS (
              SELECT 1 FROM watch_progress wp2
              WHERE wp2.user_id = wp.user_id AND wp2.content_type = 'tv'
                AND wp2.tmdb_id = wp.tmdb_id AND wp2.completed = 1
                AND (wp2.season_number > wp.season_number
                     OR (wp2.season_number = wp.season_number AND wp2.episode_number > wp.episode_number))
          )
        ORDER BY wp.updated_at DESC LIMIT 10
    ", [$userId]);

    foreach ($lastDone as $ep) {
        $seriesId = $ep['tmdb_id'];
        if (in_array($seriesId, $inProgressSeriesIds)) continue;

        // Épisode suivant déjà diffusé, d'après TMDB (cache 24h)
        $_n   = find_next_episode((int)$seriesId, (int)$ep['season_number'], (int)$ep['episode_number']);
        $next = $_n ? ['season_number' => $_n['season'], 'episode_number' => $_n['episode'], 'air_date' => $_n['air_date']] : null;

        if (!$next) {
            // Dernier épisode diffusé visionné — décider selon le statut de la série
            $seriesStatus = $ep['series_status'] ?: (fetch_tmdb_series((int)$seriesId)['status'] ?? '');
            $isEnded = in_array($seriesStatus, ['Ended', 'Canceled', 'Cancelled'], true);
            if ($isEnded) continue; // Série terminée/annulée → retirer du continuer à regarder

            // Série en cours ou statut inconnu → afficher en attente de nouveaux épisodes
            $continueWatching[] = [
                'content_type'   => 'tv',
                'tmdb_id'        => $seriesId,
                'season_number'  => (int)$ep['season_number'],
                'episode_number' => (int)$ep['episode_number'],
                'progress'       => 0,
                'duration'       => 0,
                'updated_at'     => $ep['updated_at'],
                'is_next'        => 0,
                'is_waiting'     => 1,
                'is_new_episode' => 0,
                'title'          => $ep['title'],
                'poster'         => $ep['poster'],
                'year'           => null,
            ];
            continue;
        }

        // Épisode récent (sorti dans les 14 derniers jours) → glow
        $isNewEpisode = !empty($next['air_date'])
            && strtotime($next['air_date']) >= strtotime('-14 days');

        $continueWatching[] = [
            'content_type'   => 'tv',
            'tmdb_id'        => $seriesId,
            'season_number'  => (int)$next['season_number'],
            'episode_number' => (int)$next['episode_number'],
            'progress'       => 0,
            'duration'       => 0,
            'updated_at'     => $ep['updated_at'],
            'is_next'        => 1,
            'is_waiting'     => 0,
            'is_new_episode' => $isNewEpisode ? 1 : 0,
            'title'          => $ep['title'],
            'poster'         => $ep['poster'],
            'year'           => null,
        ];
    }

    $continueWatching = array_merge($cwMovies, $cwEps, $continueWatching);
    usort($continueWatching, fn($a, $b) => strtotime($b['updated_at']) - strtotime($a['updated_at']));
    $continueWatching = array_slice($continueWatching, 0, 10);
}

// ── EN CE MOMENT AU CINÉMA (Via table locale alimentée par le CRON) ───────────
$nowPlayingRows = db_fetch_all(
    "SELECT tmdb_id AS id, title, poster_path, release_date
     FROM movies_now_playing
     ORDER BY release_date DESC
     LIMIT 30"
);

$nowPlaying = [];
foreach ($nowPlayingRows as $m) {
    $nowPlaying[] = [
        'id'     => $m['id'],
        'title'  => $m['title'],
        'poster' => $m['poster_path'] ? 'https://image.tmdb.org/t/p/w300' . $m['poster_path'] : null,
        'year'   => $m['release_date'] ? substr($m['release_date'], 0, 4) : '',
    ];
}

// ── CACHE HELPER ──────────────────────────────────────────────────────────────
function homeCache(string $key, callable $fn, int $ttl = 3600): array {
    $file = sys_get_temp_dir() . '/adnmovie_home_' . $key . '.json';
    if (file_exists($file) && time() - filemtime($file) < $ttl) {
        $data = json_decode(file_get_contents($file), true);
        if (is_array($data)) return $data;
    }
    $data = $fn();
    @file_put_contents($file, json_encode($data));
    return $data;
}

// ── POLARISATION (films + séries) ─────────────────────────────────────────────
$agitating = homeCache('agitating', fn() => db_fetch_all(
    "(SELECT DISTINCT m.tmdb_id AS id, m.title, m.poster, m.year, m.polarization_index, 'movie' AS content_type
      FROM movies m
      INNER JOIN ratings r ON r.movie_id = m.tmdb_id
      WHERE m.polarization_index > 2 AND m.total_votes >= 3
        AND r.rated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
      ORDER BY m.polarization_index DESC LIMIT 12)
     UNION ALL
     (SELECT DISTINCT s.tmdb_id AS id, s.title, s.poster, s.year, s.polarization_index, 'tv' AS content_type
      FROM series s
      INNER JOIN series_ratings sr ON sr.series_id = s.id
      WHERE s.polarization_index > 2 AND s.total_votes >= 3
        AND sr.rated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
      ORDER BY s.polarization_index DESC LIMIT 12)
     ORDER BY polarization_index DESC LIMIT 12"
), 1800);

// ── ANGLES MORTS (films + séries) ─────────────────────────────────────────────
$blindSpots = homeCache('blind_spots', fn() => db_fetch_all(
    "(SELECT m.tmdb_id AS id, m.title, m.poster, m.year, m.total_votes,
             AVG(ABS(md.avg_score)) AS adn_strength, 'movie' AS content_type
      FROM movies m
      JOIN movie_dna md ON md.movie_id = m.tmdb_id
      WHERE m.total_votes < 5 AND m.total_votes > 0
      GROUP BY m.tmdb_id HAVING adn_strength > 4)
     UNION ALL
     (SELECT s.tmdb_id AS id, s.title, s.poster, s.year, s.total_votes,
             AVG(ABS(sd.avg_score)) AS adn_strength, 'tv' AS content_type
      FROM series s
      JOIN series_dna sd ON sd.series_id = s.id
      WHERE s.total_votes < 5 AND s.total_votes > 0
      GROUP BY s.tmdb_id HAVING adn_strength > 4)
     ORDER BY adn_strength DESC LIMIT 12"
));

// ── ACTU SÉRIES (via table series_now_airing alimentée par le CRON) ──────────
$nowAiringRows = db_fetch_all(
    "SELECT tmdb_id AS id, title, poster_path, first_air_date
     FROM series_now_airing
     ORDER BY first_air_date DESC
     LIMIT 20"
) ?: [];

$nowAiringSeries = [];
foreach ($nowAiringRows as $s) {
    $nowAiringSeries[] = [
        'id'     => $s['id'],
        'title'  => $s['title'],
        'poster' => $s['poster_path'] ? 'https://image.tmdb.org/t/p/w300' . $s['poster_path'] : null,
        'year'   => $s['first_air_date'] ? substr($s['first_air_date'], 0, 4) : '',
    ];
}

// ── NOUVEAUX ÉPISODES (séries suivies par l'utilisateur) ─────────────────────
$recentSeriesEpisodes = [];
if ($userId) {
    $recentSeriesEpisodes = db_fetch_all(
        "SELECT s.tmdb_id AS id, s.title, s.poster, s.year,
                se.season_number, se.episode_number, se.air_date, se.name AS episode_name
         FROM user_series_follow f
         JOIN series s ON s.id = f.series_id
         JOIN series_episodes se ON se.series_id = f.series_id
         WHERE f.user_id = ?
           AND f.is_ended = 0
           AND se.air_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND CURDATE()
         ORDER BY se.air_date DESC
         LIMIT 20",
        [$userId]
    );
}

// ── CLASSIQUES (films + séries) ───────────────────────────────────────────────
$classics = db_fetch_all(
    "(SELECT m.tmdb_id AS id, m.title, m.poster, m.year, m.total_votes,
             AVG(ABS(md.avg_score)) AS adn_strength, 'movie' AS content_type
      FROM movies m
      JOIN movie_dna md ON md.movie_id = m.tmdb_id
      WHERE m.total_votes >= 5
      GROUP BY m.tmdb_id
      HAVING adn_strength > 5)
     UNION ALL
     (SELECT s.tmdb_id AS id, s.title, s.poster, s.year, s.total_votes,
             AVG(ABS(sd.avg_score)) AS adn_strength, 'tv' AS content_type
      FROM series s
      JOIN series_dna sd ON sd.series_id = s.id
      WHERE s.total_votes >= 5
      GROUP BY s.tmdb_id
      HAVING adn_strength > 5)
     ORDER BY total_votes DESC, adn_strength DESC
     LIMIT 12"
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bibliothèque</title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="ADN Movie">
    <meta property="og:description" content="Découvrez vos résonances cinématographiques">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <link rel="stylesheet" href="assets/library.css?v=<?= filemtime('assets/library.css') ?>">
    
    <?php 
    if (function_exists('renderScripts')) {
        renderScripts();
    } else {
        echo '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
              <script src="assets/js/radars.js" defer></script>
              <script src="assets/js/ui.js" defer></script>
              <script src="assets/js/search.js" defer></script>';
    } 
    ?>
    <meta name="theme-color" content="#050505">

<meta name="apple-mobile-web-app-capable" content="yes">

<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-films">
<div class="container">
    <?php renderHeader($currentUser); ?>
    <?php renderNav('home'); ?>

    <main>
        <section class="rooms-header">
            <h1>BIBLIOTHÈQUE</h1>
        </section>
        <?php renderSearchBar(); ?>

        <div id="default-library-view">

            <?php if (!empty($continueWatching)): ?>
            <div class="h-section" style="margin-top:0;">
                <div class="h-section__header">
                    <span class="h-section__label">▶ Continuer à regarder</span>
                </div>
                <div class="h-scroll">
                    <?php foreach ($continueWatching as $item):
                        $isEp   = $item['content_type'] === 'tv';
                        $poster = $item['poster'] ?: 'assets/no-poster.svg';
                        $title  = $item['title'] ?? '';
                        $label  = $isEp
                            ? 'S' . str_pad($item['season_number'], 2, '0', STR_PAD_LEFT)
                              . 'E' . str_pad($item['episode_number'], 2, '0', STR_PAD_LEFT)
                            : ($item['year'] ?? '');
                        $pct = ($item['duration'] > 0)
                            ? min(100, round($item['progress'] / $item['duration'] * 100)) : 0;

                        $vsUrl = $isEp
                            ? 'https://player.adnmovie.fr/embed/tv/' . $item['tmdb_id']
                              . '/' . $item['season_number'] . '/' . $item['episode_number']
                              . '?ds_lang=fr,en&autonext=1'
                              . ($item['progress'] > 60 ? '&startAt=' . (int)$item['progress'] : '')
                            : 'https://player.adnmovie.fr/embed/movie/' . $item['tmdb_id']
                              . '?ds_lang=fr,en'
                              . ($item['progress'] > 60 ? '&startAt=' . (int)$item['progress'] : '');
                        $vsCtx = htmlspecialchars(json_encode([
                            'type'    => $item['content_type'],
                            'tmdb_id' => (int)$item['tmdb_id'],
                            'season'  => $isEp ? (int)$item['season_number']  : null,
                            'episode' => $isEp ? (int)$item['episode_number'] : null,
                        ]), ENT_QUOTES);
                    ?>
                    <?php
                        $isWaiting    = !empty($item['is_waiting']);
                        $isNewEpisode = !empty($item['is_new_episode']);
                        $cardStyle    = 'width:138px;min-width:138px;flex-shrink:0;display:flex;flex-direction:column;border-radius:12px;overflow:visible;background:none;cursor:pointer;';
                        $clickAttr    = $isWaiting ? '' : 'onclick="openVidsrcModal(this.dataset.url, JSON.parse(this.dataset.ctx))"';
                        if ($isWaiting) {
                            $fiche = 'fiche.php?id=' . (int)$item['tmdb_id'] . '&type=tv';
                            $clickAttr = 'onclick="location.href=\'' . $fiche . '\'"';
                        }
                    ?>
                    <div class="movie-card<?= $isNewEpisode ? ' card-new-episode' : '' ?>"
                         style="<?= $cardStyle ?>"
                         data-url="<?= h($vsUrl) ?>" data-ctx="<?= $vsCtx ?>"
                         <?= $clickAttr ?>>
                        <div class="poster-wrapper" style="position:relative;width:100%;aspect-ratio:2/3;overflow:hidden;border-radius:12px 12px 0 0;background:#111;">
                            <img src="<?= h($poster) ?>" alt="<?= h($title) ?>"
                                 onerror="this.onerror=null;this.src='assets/no-poster.svg'"
                                 style="width:100%;height:100%;object-fit:cover;display:block;">
                            <?php if ($pct > 0): ?>
                            <div style="position:absolute;bottom:0;left:0;right:0;height:3px;background:rgba(255,255,255,0.15);">
                                <div style="width:<?= $pct ?>%;height:100%;background:var(--pastel-blue);"></div>
                            </div>
                            <?php endif; ?>
                            <?php if ($item['is_next'] && !$isWaiting): ?>
                            <div style="position:absolute;top:6px;right:6px;background:rgba(0,0,0,0.75);font-size:0.5rem;padding:2px 6px;border-radius:4px;letter-spacing:1px;text-transform:uppercase;color:rgba(255,255,255,0.65);">SUIVANT</div>
                            <?php endif; ?>
                            <?php if ($isNewEpisode): ?>
                            <div style="position:absolute;top:6px;left:6px;background:rgba(74,222,128,0.85);font-size:0.5rem;padding:2px 6px;border-radius:4px;letter-spacing:1px;text-transform:uppercase;color:#000;font-weight:800;">NOUVEAU</div>
                            <?php endif; ?>
                            <?php if ($isWaiting): ?>
                            <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.5);">
                                <div style="font-size:1.3rem;">⏳</div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="movie-details" style="display:flex;flex-direction:column;background:var(--card-bg);border:1px solid var(--border);border-top:none;padding:10px;border-radius:0 0 12px 12px;min-height:75px;">
                            <h4 class="movie-title" style="margin:0 0 4px 0;font-size:0.85rem;line-height:1.25em;height:2.5em;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-weight:700;color:var(--text-main);"><?= h($title) ?></h4>
                            <?php if ($isWaiting): ?>
                            <p class="movie-meta" style="margin:0;font-size:0.65rem;color:var(--text-dim);font-weight:600;font-style:italic;">En attente…</p>
                            <?php else: ?>
                            <p class="movie-meta" style="margin:0;font-size:0.7rem;color:var(--text-dim);font-weight:600;"><?= h($label) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <hr class="section-divider">
            <?php endif; ?>

            <?php if (!empty($recentSeriesEpisodes)): ?>
            <div class="h-section">
                <div class="h-section__header">
                    <span class="h-section__label">Nouveaux épisodes</span>
                    <span class="h-section__count">Séries que vous suivez · 7 derniers jours</span>
                </div>
                <div class="h-scroll">
                    <?php foreach ($recentSeriesEpisodes as $m):
                        $epLabel = 'S' . str_pad($m['season_number'], 2, '0', STR_PAD_LEFT)
                                 . 'E' . str_pad($m['episode_number'], 2, '0', STR_PAD_LEFT);
                    ?>
                        <?php renderMovieCard($m, [
                            'show_meta'    => true,
                            'show_badges'  => false,
                            'content_type' => 'tv',
                            'extra_label'  => '📺 ' . $epLabel,
                        ]); ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <hr class="section-divider">
            <?php endif; ?>

            <?php if (!empty($nowPlaying)): ?>
            <div class="h-section">
                <div class="h-section__header">
                    <span class="h-section__label">En ce moment au cinéma</span>
                    <span class="h-section__count"><?= count($nowPlaying) ?> films</span>
                </div>
                <div class="h-scroll">
                    <?php
                    foreach ($nowPlaying as $m) {
                        renderMovieCard($m, ['show_meta' => true, 'show_badges' => false]);
                    }
                    ?>
                </div>
            </div>
            <hr class="section-divider">
            <?php endif; ?>

            <?php if (!empty($nowAiringSeries)): ?>
            <div class="h-section">
                <div class="h-section__header">
                    <span class="h-section__label">Actu séries</span>
                    <span class="h-section__count">Nouveaux épisodes des 14 derniers jours</span>
                </div>
                <div class="h-scroll">
                    <?php foreach ($nowAiringSeries as $s):
                        renderMovieCard($s, [
                            'show_meta'    => true,
                            'show_badges'  => false,
                            'content_type' => 'tv',
                            'extra_label'  => '📺 ' . ($s['year'] ?: ''),
                        ]);
                    endforeach; ?>
                </div>
            </div>
            <hr class="section-divider">
            <?php endif; ?>

            <?php if (!empty($agitating)): ?>
                    <?php if (true): ?>
                        <div class="h-section">
                            <div class="h-section__header">
                                <span class="h-section__label">Ce qui agite la communauté</span>
                                <span class="h-section__count">Les avis polarisés sur les 30 derniers jours </span>
                            </div>
                            <div class="h-scroll">
                                <?php foreach ($agitating as $m): ?>
                                    <?php renderMovieCard($m, [
                                        'show_meta'    => true,
                                        'show_badges'  => false,
                                        'content_type' => $m['content_type'] ?? 'movie',
                                        'extra_label'  => '⚡ ' . round($m['polarization_index'], 1)
                                    ]); ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <hr class="section-divider">
                    <?php endif; ?>
                <?php endif; ?>
            <?php if (!empty($blindSpots)): ?>
            <div class="h-section">
                <div class="h-section__header">
                    <span class="h-section__label">Souches Instables</span>
                    <span class="h-section__count">Un ADN fort sur peu de votes, des pépites à découvrir </span>
                </div>
                <div class="h-scroll">
                    <?php 
                    foreach ($blindSpots as $m) {
                        renderMovieCard($m, [
                            'show_meta'    => true,
                            'show_badges'  => false,
                            'content_type' => $m['content_type'] ?? 'movie',
                            'extra_label'  => '🔭 ' . $m['total_votes'] . ' vote' . ($m['total_votes'] > 1 ? 's' : ''),
                        ]);
                    }
                    ?>
                </div>
            </div>
            <hr class="section-divider">
            <?php endif; ?>

            <?php if (!empty($classics)): ?>
            <div class="h-section">
                <div class="h-section__header">
                    <span class="h-section__label">ADN Piliers</span>
                    <span class="h-section__count">Un ADN fort sur beaucoup de votes, à voir absolument ! </span>
                </div>
                <div class="h-scroll">
                    <?php 
                    foreach ($classics as $m) {
                        renderMovieCard($m, [
                            'show_meta'    => true,
                            'show_badges'  => false,
                            'content_type' => $m['content_type'] ?? 'movie',
                        ]);
                    }
                    ?>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <div id="moviesGrid" class="movie-grid"></div>

    </main>
</div>

<div class="flex-spacer"></div>
<?php renderFooter(); ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Gestion de l'affichage (Bascule Vue par défaut / Recherche)
    const searchInput = document.getElementById('movieSearchInput');
    const defaultView = document.getElementById('default-library-view');
    const moviesGrid = document.getElementById('moviesGrid');

    if (searchInput && defaultView && moviesGrid) {
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();
            if (query.length > 0) {
                defaultView.style.display = 'none';
            } else {
                defaultView.style.display = 'block';
                moviesGrid.innerHTML = '';
                moviesGrid.classList.remove('search-results-mode');
            }
        });
    }

    document.querySelectorAll('.h-scroll').forEach(scroll => {
        const wrapper = document.createElement('div');
        wrapper.className = 'h-scroll-wrapper';
        scroll.parentNode.insertBefore(wrapper, scroll);
        wrapper.appendChild(scroll);

        const prev = document.createElement('button');
        prev.className = 'h-scroll-arrow prev is-hidden';
        prev.innerHTML = '&#8249;';
        prev.setAttribute('aria-label', 'Précédent');

        const next = document.createElement('button');
        next.className = 'h-scroll-arrow next';
        next.innerHTML = '&#8250;';
        next.setAttribute('aria-label', 'Suivant');

        wrapper.appendChild(prev);
        wrapper.appendChild(next);

        const amt = 420;

        function sync() {
            prev.classList.toggle('is-hidden', scroll.scrollLeft <= 4);
            next.classList.toggle('is-hidden', scroll.scrollLeft >= scroll.scrollWidth - scroll.clientWidth - 4);
        }

        prev.addEventListener('click', () => scroll.scrollBy({ left: -amt, behavior: 'smooth' }));
        next.addEventListener('click', () => scroll.scrollBy({ left:  amt, behavior: 'smooth' }));
        scroll.addEventListener('scroll', sync, { passive: true });
        sync();
    });
});
</script>
</body>
</html>