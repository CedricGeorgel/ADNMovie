<?php
require_once __DIR__ . '/functions/i18n.php';
require_once 'config/settings.php';
require_once 'functions/utils.php';
require_once 'functions/auth.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';
require_once 'components/movie-card.php';

if (session_status() === PHP_SESSION_NONE) session_start();
$user = isset($_SESSION['user_id']) ? get_user_by_id($_SESSION['user_id']) : null;
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title><?= _h('envie.titre_onglet_soir_ai_envie') ?></title>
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
    <meta name="theme-color" content="#050505">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-mood">
<div class="container">
    <?php renderHeader($user); ?>

    <main class="main-untitled">

        <!-- Onglets -->
        <div class="mood-tabs">
            <button class="mood-tab-btn active" data-tab="sequenceur"><?= _h('envie.sequenceur') ?></button>
            <button class="mood-tab-btn" data-tab="anomalie"><?= _h('envie.anomalie') ?></button>
        </div>

        <!-- ── Tab 1 : Séquenceur ─────────────────────────────────────── -->
        <div class="mood-tab-panel" id="tab-sequenceur">

        <section class="mood-sliders">

            <!-- Slider 1 : Énergie -->
            <div class="mood-slider-group">
                <div class="mood-slider-meta">
                    <div class="mood-slider-title">
                        <span>⚡</span> <?= _h('envie.energie') ?>

                    </div>
                    <span class="mood-slider-value" id="val-energie">5</span>
                </div>
                <div class="mood-slider-labels">
                    <span><?= _h('envie.detente_totale') ?></span>
                    <span><?= _h('envie.pur_adrenaline') ?></span>
                </div>
                <input type="range" class="mood-range" id="slider-energie"
                       min="0" max="10" step="1" value="5"
                       oninput="onMoodSliderChange('energie', this.value)">
            </div>

            <!-- Slider 2 : Émotion -->
            <div class="mood-slider-group">
                <div class="mood-slider-meta">
                    <div class="mood-slider-title">
                        <span>💙</span> <?= _h('commun.emotion') ?>

                    </div>
                    <span class="mood-slider-value" id="val-emotion">5</span>
                </div>
                <div class="mood-slider-labels">
                    <span><?= _h('envie.legerete_fun') ?></span>
                    <span><?= _h('envie.profondeur_drame') ?></span>
                </div>
                <input type="range" class="mood-range" id="slider-emotion"
                       min="0" max="10" step="1" value="5"
                       oninput="onMoodSliderChange('emotion', this.value)">
            </div>

            <!-- Slider 3 : Réalité -->
            <div class="mood-slider-group">
                <div class="mood-slider-meta">
                    <div class="mood-slider-title">
                        <span>🌍</span> <?= _h('envie.realite') ?>

                    </div>
                    <span class="mood-slider-value" id="val-realite">5</span>
                </div>
                <div class="mood-slider-labels">
                    <span><?= _h('envie.fantastique_evasion') ?></span>
                    <span><?= _h('commun.ancre_dans_reel') ?></span>
                </div>
                <input type="range" class="mood-range" id="slider-realite"
                       min="0" max="10" step="1" value="5"
                       oninput="onMoodSliderChange('realite', this.value)">
            </div>

        </section>

        <!-- Zone résultat -->
        <section class="mood-result-section">
            <?php
            $hasPlatforms = $user && !empty(json_decode($user['user_platforms'] ?? '[]', true));
            if ($hasPlatforms): ?>
            <label class="mood-platform-switch">
                <input type="checkbox" id="toggle-my-platforms">
                <span class="mood-platform-switch-track"></span>
                <span class="mood-platform-switch-label"><?= _h('envie.mes_abonnements_uniquement') ?></span>
            </label>
            <?php endif; ?>
            <p class="mood-result-label"><?= _h('envie.meilleure_correspondance') ?></p>

            <div class="mood-loading" id="mood-loading">
                <div class="mood-loading-dots"></div>
            </div>

            <div class="mood-empty" id="mood-empty">
                <?= _h('envie.aucun_film_correspondant_moment') ?>

            </div>

            <div id="mood-result"></div>
        </section>

        </div><!-- /tab-sequenceur -->

        <!-- ── Tab 2 : Anomalie ───────────────────────────────────────── -->
        <div class="mood-tab-panel" id="tab-anomalie" hidden>
            <div class="anomaly-panel">
                <div class="anomaly-log">
                    <?= __('envie.inversion_adn_cours_selection_films') ?>

                </div>
                <span class="label-glitch anomaly-title" data-text="ANTI-RÉSONANCE"><?= _h('envie.anti_resonance') ?></span>
                <p class="anomaly-desc"><?= _h('envie.films_contredisent_genome') ?></p>
            </div>
            <div class="anomaly-result-wrap">
                <div class="mood-loading" id="anomaly-loading" style="display:none;"><div class="mood-loading-dots"></div></div>
                <div class="mood-empty" id="anomaly-empty" style="display:none;"><?= _h('envie.aucune_anomalie_detectable_moment') ?></div>
                <div id="anomaly-result"></div>
            </div>
        </div><!-- /tab-anomalie -->

    </main>

    <?php renderFooter(); ?>
</div>
</body>
</html>