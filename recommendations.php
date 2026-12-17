<?php
require_once __DIR__ . '/functions/i18n.php';

require_once 'functions/utils.php';
require_once 'functions/auth.php';
require_once 'functions/ratings_logic.php';
require_once 'functions/recommendation_logic.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';
require_once 'components/movie-card.php';

check_auth();
$userId = $_SESSION['user_id'];
$user   = get_user_by_id($userId);

// ── « Uniquement depuis mes abonnements » (préférence mémorisée 1 an dans un cookie) ──
if (isset($_GET['abos'])) {
    setcookie('reco_abos', $_GET['abos'] === '1' ? '1' : '0', [
        'expires' => time() + 365 * 86400, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
    ]);
    header('Location: recommendations.php');
    exit;
}
$userPlatforms = reco_user_platforms($userId);
$onlySubs      = !empty($userPlatforms) && ($_COOKIE['reco_abos'] ?? '0') === '1';

$adn       = get_user_adn($userId)        ?: [];
$seriesAdn = get_user_series_adn($userId) ?: [];

$filmVotes   = (int)($adn['count']       ?? 0);
$seriesVotes = (int)($seriesAdn['count'] ?? 0);

// Déverrouillage : 10 contenus notés (films + séries, avec appréciation et ADN) dont 3 aimés ; ensuite, jauge de
// précision du séquençage et message d'encouragement (voir reco_sequencing_progress)
$progress  = reco_sequencing_progress(reco_neighbours($userId), reco_user_axis_counts($userId));
$showRecos = $progress['unlocked'];

// Type peu noté, pour l'avertissement « basé sur votre profil films/séries »
// (les résonances utilisent toujours tous les contenus notés)
$typeMin         = 5;
$filmDnaSource   = ($filmVotes   >= $typeMin) ? 'film'   : 'series';
$seriesDnaSource = ($seriesVotes >= $typeMin) ? 'series' : 'film';

// ── Cache check AVANT génération (pour le loader) ────────────────────────────
$filmHasCached   = $showRecos && db_fetch_one(
    "SELECT 1 FROM recommendation_feedback WHERE user_id = ? AND movie_id > 0 AND is_active = 1 AND outcome = 'pending' LIMIT 1",
    [$userId]
) !== null;
$seriesHasCached = $showRecos && db_fetch_one(
    "SELECT 1 FROM recommendation_feedback WHERE user_id = ? AND movie_id < 0 AND is_active = 1 AND outcome = 'pending' LIMIT 1",
    [$userId]
) !== null;
// Mode abonnements : calculé à la volée, pas de liste mémorisée → pas de loader
$filmNeedsLoading   = $showRecos && !$onlySubs && !$filmHasCached;
$seriesNeedsLoading = $showRecos && !$onlySubs && !$seriesHasCached;

// Laboratoire de mutation : pendant une mutation active, les résonances de cet ADN sont calculées à la volée
// avec les mutagènes (rien de mémorisé, donc pas de chargement) ; une mention le signale.
$mutUntil = ['film' => mut_active_until($userId, 'film'), 'serie' => mut_active_until($userId, 'serie')];
if ($mutUntil['film'])  $filmNeedsLoading   = false;
if ($mutUntil['serie']) $seriesNeedsLoading = false;
$mutNote = function (string $media) use ($mutUntil, $userId): string {
    if (!$mutUntil[$media]) return '';
    $left = max(0, $mutUntil[$media] - time());
    $txt  = sprintf(__('sequencage.adn_mute_encore_h_02d'), $media === 'film' ? 'films' : __('commun.series'), intdiv($left, 3600), intdiv($left % 3600, 60));
    return '<p class="reco-mutated-note" style="font-size:0.6rem;color:#B8A7E7;margin:3px 0 0;letter-spacing:.5px;text-transform:uppercase;">'
         . h($txt) . (' <a href="user.php" style="color:inherit;">' . _h('commun.laboratoire') . '</a></p>');
};

$recos       = [];
$seriesRecos = [];

if ($showRecos) {
    // Les deux s'appuient sur TOUS les contenus notés (films + séries) : voir reco_neighbours()
    // Aucune raison ni badge « Découverte » affichés : l'exploration reste invisible (cheval de Troie).
    if ($onlySubs) {
        $recos       = getRecommendationsOnPlatforms($userId, 'movie', RECO_LIMIT);
        $seriesRecos = getRecommendationsOnPlatforms($userId, 'tv', RECO_LIMIT);
    } else {
        $recos       = getRecommendations($userId, RECO_LIMIT);
        $seriesRecos = getSeriesRecommendations($userId, RECO_LIMIT);
    }
}


// Progression des prélèvements films en attente
$pendingCount = $showRecos ? (int)db_fetch_one(
    "SELECT COUNT(*) AS cnt FROM recommendation_feedback
     WHERE user_id = ? AND is_active = 1 AND outcome = 'pending'",
    [$userId]
)['cnt'] : 0;

// ── État des boutons de recalibrage ───────────────────────────────────────────
function get_refresh_state(string $userId, string $type): array {
    $table      = ($type === 'series') ? 'user_series_dna' : 'user_dna';
    $adnRows    = db_fetch_all(
        "SELECT criterio, avg_score FROM {$table} WHERE user_id = ? ORDER BY criterio",
        [$userId]
    );
    $currentHash = md5(json_encode($adnRows));

    $last = db_fetch_one(
        "SELECT refreshed_at, adn_hash FROM reco_refresh_log
         WHERE user_id = ? AND type = ? ORDER BY refreshed_at DESC LIMIT 1",
        [$userId, $type]
    );

    $cooldownOk = !$last || (strtotime($last['refreshed_at']) + 7 * 24 * 3600) <= time();
    $adnChanged = !$last || $last['adn_hash'] !== $currentHash;
    $daysLeft   = 0;

    if ($last && !$cooldownOk) {
        $daysLeft = (int)ceil((strtotime($last['refreshed_at']) + 7 * 24 * 3600 - time()) / 86400);
    }

    $canRefresh = $cooldownOk && $adnChanged;
    $reason     = '';
    if (!$canRefresh) {
        $reason = !$cooldownOk ? __('sequencage.dispo_dans', ['daysLeft' => $daysLeft]) : __('sequencage.adn_inchange');
    }

    return ['can_refresh' => $canRefresh, 'reason' => $reason];
}

$filmRefreshState   = $showRecos ? get_refresh_state($userId, 'film')   : ['can_refresh' => false, 'reason' => ''];
$seriesRefreshState = $showRecos ? get_refresh_state($userId, 'series') : ['can_refresh' => false, 'reason' => ''];

?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title><?= _h('sequencage.titre_onglet_sequencage_adn') ?></title>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="assets/js/radars.js" defer></script>
    <meta name="theme-color" content="#050505">

<meta name="apple-mobile-web-app-capable" content="yes">

<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-recommendations">
<div class="container">
    <?php renderHeader($user); ?>

    <main class="main-untitled">
        <?php if (!empty($adn['meta']['primary_dna'])): ?>
        <div class="genre-chips" style="margin-bottom:24px;">
            <?php foreach ($adn['meta']['primary_dna'] as $trait => $val): ?>
                <span class="criteria-chip active" style="text-transform:uppercase; cursor:default; pointer-events:none;">
                    <?= h($trait) ?> <?= $val > 0 ? '+' : '' ?><?= round($val, 2) ?>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="position:relative; margin-bottom:40px;">

        <!-- Helix animation — background layer -->
        <div style="position:absolute; top:0; left:0; width:100%; height:100%; z-index:0; overflow:hidden; pointer-events:none; opacity:0.45; mask-image:linear-gradient(to bottom, black 65%, transparent 100%); -webkit-mask-image:linear-gradient(to bottom, black 65%, transparent 100%);">
            <?php if (file_exists('components/dna-animation.php')) include 'components/dna-animation.php'; ?>
        </div>

        <!-- Foreground content — on top of helix -->
        <div style="position:relative; z-index:1; padding-bottom:60px;">

        <section class="reco-results">
            <?php if (!$showRecos): ?>
                <div style="text-align:center; padding:60px 20px; background:var(--card-bg); border-radius:20px; border:1px solid var(--border);">
                    <div style="font-size:3rem; margin-bottom:20px;">🔒</div>
                    <h3 style="color:var(--pastel-blue); margin-bottom:12px;"><?= _h('sequencage.sequencage_incomplet') ?></h3>
                    <p style="color:var(--text-dim); max-width:450px; margin:0 auto 20px; font-size:0.9rem;">
                        <?= __('sequencage.analysez_films_series_dont_avez', ['RECO_UNLOCK_NOTES' => RECO_UNLOCK_NOTES, 'RECO_UNLOCK_LIKED' => RECO_UNLOCK_LIKED, 'RECO_UNLOCK_AXES' => RECO_UNLOCK_AXES]) ?>

                    </p>
                    <div style="display:flex; flex-direction:column; gap:10px; max-width:320px; margin:0 auto 28px;">
                        <?php foreach ([[__('commun.analyses'), $progress['n'], RECO_UNLOCK_NOTES], [__('sequencage.contenus_aimes'), $progress['liked'], RECO_UNLOCK_LIKED],
                                        [__('sequencage.criteres_decrits'), $progress['axes'], RECO_UNLOCK_AXES]] as [$label, $have, $need]): ?>
                        <div>
                            <div style="display:flex; justify-content:space-between; font-size:0.65rem; color:var(--text-dim); margin-bottom:4px; text-transform:uppercase; letter-spacing:1px;">
                                <span><?= $label ?></span><span><?= min($have, $need) ?> / <?= $need ?></span>
                            </div>
                            <div style="background:var(--border); border-radius:4px; height:5px; overflow:hidden;">
                                <div style="background:var(--pastel-blue); height:100%; width:<?= min(100, round($have / $need * 100)) ?>%; transition:width .4s;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($progress['axes_missing']): ?>
                    <p style="color:var(--text-dim); max-width:420px; margin:0 auto 12px; font-size:0.75rem;">
                        <?= __('sequencage.encore_jamais_decrit_sequenceur', ['progress' => count($progress['axes_missing']) > 1 ? 's' : '', 'progress2' => h(implode(', ', array_map(fn($k) => criterion_name($k), $progress['axes_missing'])))]) ?>

                    </p>
                    <?php endif; ?>
                    <p style="color:var(--text-dim); max-width:420px; margin:0 auto 20px; font-size:0.72rem; opacity:.8;">
                        <?= _h('sequencage.films_series_comptent_ensemble', ['RECO_LIKED_MIN' => RECO_LIKED_MIN]) ?>

                    </p>
                    <a href="home.php" class="btn-base active"><?= _h('sequencage.completez_adn') ?></a>
                </div>

            <?php else: ?>

                <?php /* ── Précision du séquençage (progression, encouragement) ─────────── */ ?>
                <div class="reco-precision" style="margin-bottom:24px; max-width:480px;">
                    <div style="display:flex; justify-content:space-between; align-items:baseline; gap:12px; margin-bottom:6px;">
                        <span style="font-size:0.6rem; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:var(--text-dim);"><?= _h('sequencage.precision_sequencage') ?></span>
                        <span style="font-size:0.7rem; color:var(--pastel-blue); font-weight:700;"><?= $progress['percent'] ?> % · <?= h($progress['level']) ?></span>
                    </div>
                    <div style="background:var(--border); border-radius:4px; height:5px; overflow:hidden;" role="progressbar"
                         aria-valuenow="<?= $progress['percent'] ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= _h('sequencage.precision_sequencage') ?>">
                        <div style="background:var(--pastel-blue); height:100%; width:<?= $progress['percent'] ?>%; transition:width .4s;"></div>
                    </div>
                    <p style="font-size:0.68rem; color:var(--text-dim); margin:6px 0 0; line-height:1.5;"><?= h($progress['nudge']) ?></p>
                </div>

                <?php /* ── Filtre abonnements ────────────────────────────────── */ ?>
                <?php if ($userPlatforms): ?>
                <label class="mood-platform-switch" style="margin-bottom:24px;">
                    <input type="checkbox" <?= $onlySubs ? 'checked' : '' ?>
                           onchange="location.href = 'recommendations.php?abos=' + (this.checked ? 1 : 0)">
                    <span class="mood-platform-switch-track"></span>
                    <span class="mood-platform-switch-label"><?= _h('sequencage.uniquement_depuis_mes_abonnements') ?></span>
                </label>
                <?php else: ?>
                <a href="user.php?edit=plateformes" class="mood-platform-switch-label"
                   style="display:inline-block;margin-bottom:24px;text-decoration:underline;text-underline-offset:3px;">
                    <?= _h('sequencage.renseignez_abonnements_voir') ?>

                </a>
                <?php endif; ?>

                <?php /* ── FILMS ─────────────────────────────────────────────── */ ?>
                <?php if ($filmNeedsLoading): ?>
                <div id="reco-loading-film" style="padding:40px 0;text-align:center;">
                    <div style="display:inline-flex;flex-direction:column;align-items:center;gap:14px;">
                        <div class="reco-loader-dna"></div>
                        <span style="font-size:0.6rem;letter-spacing:3px;color:var(--text-dim);font-family:monospace;text-transform:uppercase;"><?= _h('sequencage.analyse_films') ?></span>
                    </div>
                </div>
                <div id="reco-content-film" style="display:none;">
                <?php endif; ?>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:12px;">
                    <div>
                        <?php if ($filmDnaSource === 'series'): ?>
                            <h3 class="h-section__label label-glitch" data-text="RÉSONANCES FILMS" style="font-size:0.75rem;letter-spacing:2px;"><?= _h('sequencage.resonances_films') ?></h3>
                            <p style="font-size:0.6rem;color:#FA6B6B;opacity:.85;margin:3px 0 0;letter-spacing:.5px;">
                                <?= _h('sequencage.adn_insuffisant_base_profil_series') ?>

                            </p>
                        <?php else: ?>
                            <h3 class="h-section__label" style="font-size:0.75rem;letter-spacing:2px;"><?= _h('sequencage.resonances_films') ?></h3>
                        <?php endif; ?>
                        <?= $mutNote('film') ?>
                    </div>
                    <?php if (!$onlySubs): ?>
                    <button onclick="recoRefresh('film')"
                            <?= $filmRefreshState['can_refresh'] ? '' : 'disabled' ?>
                            title="<?= $filmRefreshState['can_refresh'] ? __('sequencage.recalibrer_resonances_films') : h($filmRefreshState['reason']) ?>"
                            class="reco-refresh-btn <?= $filmRefreshState['can_refresh'] ? '' : 'reco-refresh-btn--disabled' ?>">
                        ↺ <?= $filmRefreshState['can_refresh'] ? __('sequencage.recalibrer') : h($filmRefreshState['reason']) ?>
                    </button>
                    <?php endif; ?>
                </div>

                <?php if (empty($recos)): ?>
                    <p style="color:var(--text-dim); font-size:0.85rem; margin-bottom:40px;"><?= $onlySubs ? __('sequencage.aucune_resonance_film_disponible') : __('sequencage.aucune_resonance_film_detectee') ?></p>
                <?php else: ?>
                <div class="movie-grid" style="margin-bottom:48px;">
                    <?php foreach ($recos as $reco):
                        $mObj = get_movie_smart((int)$reco['id']);
                        if (!$mObj) continue;
                        $scoreDisplay = $reco['score'] > 0 ? reco_match_percent((float)$reco['score']) . __('commun.match') : null;
                    ?>
                    <div class="reco-item-wrapper" style="display:flex; flex-direction:column; gap:8px;">
                        <?php renderMovieCard($mObj, [
                            'extra_label'    => $scoreDisplay,
                            'is_reco'        => true,
                            'show_meta'      => true,
                            'glitch'         => ($filmDnaSource === 'series'),
                        ]); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if ($filmNeedsLoading): ?></div><!-- /reco-content-film --><?php endif; ?>

                <?php /* ── SÉRIES ────────────────────────────────────────────── */ ?>
                <?php if ($seriesNeedsLoading): ?>
                <div id="reco-loading-series" style="padding:40px 0;text-align:center;">
                    <div style="display:inline-flex;flex-direction:column;align-items:center;gap:14px;">
                        <div class="reco-loader-dna"></div>
                        <span style="font-size:0.6rem;letter-spacing:3px;color:var(--text-dim);font-family:monospace;text-transform:uppercase;"><?= _h('sequencage.analyse_series') ?></span>
                    </div>
                </div>
                <div id="reco-content-series" style="display:none;">
                <?php endif; ?>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:12px;">
                    <div>
                        <?php if ($seriesDnaSource === 'film'): ?>
                            <h3 class="h-section__label label-glitch" data-text="RÉSONANCES SÉRIES" style="font-size:0.75rem;letter-spacing:2px;"><?= _h('sequencage.resonances_series') ?></h3>
                            <p style="font-size:0.6rem;color:#FA6B6B;opacity:.85;margin:3px 0 0;letter-spacing:.5px;">
                                <?= _h('sequencage.adn_insuffisant_base_profil_films') ?>

                            </p>
                        <?php else: ?>
                            <h3 class="h-section__label" style="font-size:0.75rem;letter-spacing:2px;"><?= _h('sequencage.resonances_series') ?></h3>
                        <?php endif; ?>
                        <?= $mutNote('serie') ?>
                    </div>
                    <?php if (!$onlySubs): ?>
                    <button onclick="recoRefresh('series')"
                            <?= $seriesRefreshState['can_refresh'] ? '' : 'disabled' ?>
                            title="<?= $seriesRefreshState['can_refresh'] ? __('sequencage.recalibrer_resonances_series') : h($seriesRefreshState['reason']) ?>"
                            class="reco-refresh-btn <?= $seriesRefreshState['can_refresh'] ? '' : 'reco-refresh-btn--disabled' ?>">
                        ↺ <?= $seriesRefreshState['can_refresh'] ? __('sequencage.recalibrer') : h($seriesRefreshState['reason']) ?>
                    </button>
                    <?php endif; ?>
                </div>

                <?php if (empty($seriesRecos)): ?>
                    <p style="color:var(--text-dim); font-size:0.85rem;"><?= $onlySubs ? __('sequencage.aucune_resonance_serie_disponible') : __('sequencage.aucune_resonance_serie_detectee') ?></p>
                <?php else: ?>
                <div class="movie-grid">
                    <?php foreach ($seriesRecos as $reco):
                        $scoreDisplay = $reco['score'] > 0 ? reco_match_percent((float)$reco['score']) . __('commun.match') : null;
                    ?>
                    <div class="reco-item-wrapper" style="display:flex; flex-direction:column; gap:8px;">
                        <?php renderMovieCard([
                            'id'      => $reco['id'],
                            'tmdb_id' => $reco['id'],
                            'title'   => $reco['title'],
                            'poster'  => $reco['poster'],
                            'year'    => $reco['year'] ?? null,
                        ], [
                            'extra_label'    => $scoreDisplay,
                            'content_type'   => 'tv',
                            'is_reco'        => true,
                            'show_meta'      => true,
                            'glitch'         => ($seriesDnaSource === 'film'),
                        ]); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if ($seriesNeedsLoading): ?></div><!-- /reco-content-series --><?php endif; ?>

            <?php endif; ?>
        </section>


        </div><!-- /foreground -->
        </div><!-- /layered container -->
    </main>
</div>

<div class="flex-spacer"></div>
<?php renderFooter(); ?>

<script src="/assets/js/recommendations.js?v=1" defer></script>
</body>
</html>