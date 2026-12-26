<?php
require_once __DIR__ . '/functions/i18n.php';

require_once 'functions/utils.php';
require_once 'functions/api_tmdb.php';
require_once 'functions/continue_watching.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';
require_once 'components/movie-card.php';
require_once 'functions/core_db.php'; // Sécurité : ajout explicite de la connexion BDD

$currentUser = isset($_SESSION['user_id']) ? get_user_by_id($_SESSION['user_id']) : null;
$userId      = $_SESSION['user_id'] ?? null;

// ── À REGARDER : lectures en cours (VIP), watchlist (derniers ajouts d'abord), puis séries à jour ─
$continueWatching = ($userId && has_vip_access()) ? get_continue_watching($userId) : [];
$homeWatchlist    = $userId ? get_home_watchlist($userId, $continueWatching) : [];
$cwWaiting        = array_filter($continueWatching, fn($c) => !empty($c['is_waiting']));
$toWatch          = array_merge(array_diff_key($continueWatching, $cwWaiting), $homeWatchlist, $cwWaiting);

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

// Sections communautaires masquées tant que le site a peu d'activité.
// Passer à true pour réafficher : Nouveaux épisodes, Ce qui agite la communauté, Souches Instables, ADN Piliers.
const HOME_SHOW_COMMUNITY_SECTIONS = false;

$agitating = $blindSpots = $recentSeriesEpisodes = $classics = [];

if (HOME_SHOW_COMMUNITY_SECTIONS) {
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
}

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

if (HOME_SHOW_COMMUNITY_SECTIONS) {
// ── NOUVEAUX ÉPISODES (séries suivies par l'utilisateur) ─────────────────────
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
}
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title><?= _h('decouvrir.titre_onglet_decouvrir') ?></title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="ADN Movie">
    <meta property="og:description" content="<?= _h('commun.decouvrez_resonances') ?>">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    
    <?php 
    if (function_exists('renderScripts')) {
        renderScripts();
    } else {
        echo '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
              <script src="assets/js/radars.js" defer></script>
              <script src="assets/js/toast.js" defer></script><script src="assets/js/ui.js" defer></script>';
    } 
    ?>
    <meta name="theme-color" content="#050505">

<meta name="apple-mobile-web-app-capable" content="yes">

<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-films">
<div class="container">
    <?php renderHeader($currentUser); ?>

    <main class="main-untitled">
        <div id="default-library-view">

            <?php if ($userId): ?>
            <div class="h-section" style="margin-top:0;">
                <div class="h-section__header">
                    <span class="h-section__label"><?= _h('decouvrir.a_regarder') ?></span>
                    <?php if ($homeWatchlist): ?>
                    <a class="h-section__count" href="collection.php?filter=wishlist"><?= _h('commun.watchlist') ?></a>
                    <?php endif; ?>
                </div>
                <p class="watch-empty"<?= $toWatch ? ' hidden' : '' ?>>
                    <?= _h('decouvrir.watchlist_vide') ?>
                    <a href="recommendations.php"><?= _h('decouvrir.trouver_film') ?></a>
                </p>
                <?php if ($toWatch): ?>
                <div class="h-scroll">
                    <?php foreach ($toWatch as $item):
                        if (isset($item['added_at'])) { // carte de la watchlist
                            renderMovieCard($item, ['show_badges' => false, 'content_type' => $item['content_type']]);
                            continue;
                        }
                        $isEp   = $item['content_type'] === 'tv';
                        $poster = $item['poster'] ?: 'assets/no-poster.svg';
                        $title  = $item['title'] ?? '';
                        $epCode = $isEp
                            ? 'S' . str_pad($item['season_number'], 2, '0', STR_PAD_LEFT)
                              . 'E' . str_pad($item['episode_number'], 2, '0', STR_PAD_LEFT)
                            : '';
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
                            $fiche = content_url('tv', (int)$item['tmdb_id']);
                            $clickAttr = 'onclick="location.href=\'' . $fiche . '\'"';
                        }
                    ?>
                    <div class="movie-card cw-card<?= $isNewEpisode ? ' card-new-episode' : '' ?><?= $isWaiting ? ' cw-card--waiting' : '' ?>"
                         style="<?= $cardStyle ?>"
                         <?= $isWaiting ? 'title="Vous êtes à jour : ' . h(cw_next_episode_label($item['next_air_date'] ?? null)) . '"' : '' ?>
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
                            <button type="button" class="cw-end" aria-label="<?= _h('decouvrir.terminer_lecture_retirer') ?>"
                                    title="<?= _h('decouvrir.terminer_lecture') ?>" data-type="<?= h($item['content_type']) ?>" data-id="<?= (int)$item['tmdb_id'] ?>">
                                <svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2 2l8 8M10 2l-8 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" fill="none"/></svg>
                            </button>
                            <?php if ($item['is_next'] && !$isWaiting): ?>
                            <div style="position:absolute;bottom:8px;left:6px;background:rgba(0,0,0,0.75);font-size:0.5rem;padding:2px 6px;border-radius:4px;letter-spacing:1px;text-transform:uppercase;color:rgba(255,255,255,0.65);">SUIVANT</div>
                            <?php endif; ?>
                            <?php if ($isNewEpisode): ?>
                            <div style="position:absolute;top:6px;left:6px;background:rgba(74,222,128,0.85);font-size:0.5rem;padding:2px 6px;border-radius:4px;letter-spacing:1px;text-transform:uppercase;color:#000;font-weight:800;">NOUVEAU</div>
                            <?php endif; ?>
                            <?php if ($isWaiting): ?>
                            <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.5);">
                                <span class="cw-uptodate"><?= _h('decouvrir.a_jour') ?></span>
                            </div>
                            <?php else: ?>
                            <div class="cw-hover" aria-hidden="true">
                                <span class="cw-play">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
                                </span>
                                <?php if ($pct > 0): ?><span class="cw-pct"><?= _h('decouvrir.vu_a', ['pct' => (int)$pct]) ?></span><?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="movie-details" style="display:flex;flex-direction:column;background:var(--card-bg);border:1px solid var(--border);border-top:none;padding:10px;border-radius:0 0 12px 12px;min-height:75px;">
                            <h4 class="movie-title" style="margin:0 0 4px 0;font-size:0.85rem;line-height:1.25em;height:2.5em;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-weight:700;color:var(--text-main);">
                                <?php if ($isEp && !$isWaiting): ?><span class="cw-ep-code"><?= $epCode ?></span><?= h($item['episode_title'] ?? $title) ?><?php else: ?><?= h($title) ?><?php endif; ?>
                            </h4>
                            <?php if ($isWaiting): ?>
                            <p class="movie-meta" style="margin:0;font-size:0.65rem;color:var(--text-dim);font-weight:600;"><?= h(cw_next_episode_label($item['next_air_date'] ?? null)) ?></p>
                            <?php else: ?>
                            <p class="movie-meta" style="margin:0;font-size:0.7rem;color:var(--text-dim);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= h($isEp ? (!empty($item['episode_title']) ? $title : '') : ($item['year'] ?? '')) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <hr class="section-divider">
            <?php endif; ?>

            <?php if (!empty($recentSeriesEpisodes)): ?>
            <div class="h-section">
                <div class="h-section__header">
                    <span class="h-section__label"><?= _h('decouvrir.nouveaux_episodes') ?></span>
                    <span class="h-section__count"><?= _h('decouvrir.series_suivez_7_derniers_jours') ?></span>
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
                    <span class="h-section__label"><?= _h('decouvrir.moment_cinema') ?></span>
                    <span class="h-section__count"><?= _h('decouvrir.films', ['nowPlaying' => count($nowPlaying)]) ?></span>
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
                    <span class="h-section__label"><?= _h('decouvrir.actu_series') ?></span>
                    <span class="h-section__count"><?= _h('decouvrir.nouveaux_episodes_14_derniers_jours') ?></span>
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
                                <span class="h-section__label"><?= _h('decouvrir.agite_communaute') ?></span>
                                <span class="h-section__count"><?= _h('decouvrir.avis_polarises_30_derniers_jours') ?> </span>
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
                    <span class="h-section__label"><?= _h('decouvrir.souches_instables') ?></span>
                    <span class="h-section__count"><?= _h('decouvrir.adn_fort_peu_votes_pepites_decouvrir') ?> </span>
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
                    <span class="h-section__label"><?= _h('decouvrir.adn_piliers') ?></span>
                    <span class="h-section__count"><?= _h('decouvrir.adn_fort_beaucoup_votes_voir') ?> </span>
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

});
</script>
<script src="assets/js/h-scroll.js?v=<?= filemtime('assets/js/h-scroll.js') ?>" defer></script>
<script src="assets/js/cw-dismiss.js?v=<?= filemtime('assets/js/cw-dismiss.js') ?>" defer></script>
</body>
</html>