<?php
require_once __DIR__ . '/functions/i18n.php';
require_once 'functions/utils.php';
require_once 'functions/auth.php';
require_once 'components/header.php';
require_once 'components/footer.php';

$currentUser = isset($_SESSION['user_id']) ? get_user_by_id($_SESSION['user_id']) : null;

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isMobile = preg_match('/iPhone|iPad|iPod|Android/i', $ua);
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title><?= _h('accueil.adn_movie_decodez_cinema') ?></title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta name='impact-site-verification' value='402dd0c3-d3a8-4a27-a539-1534c3165f8e'>
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="ADN Movie">
    <meta property="og:description" content="<?= _h('accueil.cinema_ressemble_notez_avez_vecu') ?>">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <link rel="stylesheet" href="assets/index.style.css?v=<?= filemtime('assets/index.style.css') ?>">
    <?php if (function_exists('renderScripts')) renderScripts(); ?>
    <meta name="theme-color" content="#050505">

<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-landing">
    <div class="container">
        <?php renderHeader($currentUser); ?>
        <main class="landing-layout" style="position: relative;">
            <section class="hero-manifesto" style="position: relative; z-index: 1;">
                <div class="hero-content">
                    <span class="tagline"><?= _h('accueil.projet_adn_movie') ?></span>
                    <h1><?= _h('accueil.cinema_ressemble') ?></h1>
                    <p class="manifesto-text">
                        <?= __('accueil.marre_propose_comedies_parce_avez') ?>

                    </p>
                    <div class="hero-actions">
                        <a href="home.php" class="btn-base active"><?= _h('accueil.explorer_bibliotheque') ?></a>
                        <?php if (!$currentUser): ?>
                            <a href="login.php" class="btn-base"><?= _h('accueil.se_connecter') ?></a>
                        <?php endif; ?>
                        <?php if ($isMobile): ?>
                            <a href="install.php" class="btn-base"><?= _h('accueil.installer_application') ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <section class="visual-dna-split" style="position: relative; z-index: 1;">
                <div class="visual-text">
                    <h2><?= __('accueil.chaque_film_empreinte') ?></h2>
                    <p><?= _h('accueil.huit_traits_dessinent_complexite') ?></p>
                </div>
                <div class="radar-wrapper" style="position: relative; width: 100%; max-width: 450px; margin: 0 auto;">
                    <canvas id="homeRadarDemo"></canvas>
                </div>
                <script src="/assets/js/index.js?v=1" defer></script>
            </section>
            <section class="algo-details" style="position: relative; z-index: 1;">
                <div class="section-title"><h2><?= _h('accueil.comment_sequenceur_connait') ?></h2></div>
                <div class="algo-grid">
                    <div class="algo-card"><h3><?= _h('accueil.vous_notez') ?></h3><p><?= _h('accueil.note_dire_si_avez_aime_quelques') ?></p></div>
                    <div class="algo-card"><h3><?= _h('accueil.apprend_compte') ?></h3><p><?= _h('accueil.certains_jurent_suspense_autres') ?></p></div>
                    <div class="algo-card"><h3><?= _h('accueil.cherche_meme_effet') ?></h3><p><?= _h('accueil.compare_empreinte_chaque_film_celle') ?></p></div>
                    <div class="algo-card"><h3><?= _h('accueil.six_propositions_variees') ?></h3><p><?= _h('accueil.jamais_deux_films_meme_saga_ni_six') ?></p></div>
                    <div class="algo-card"><h3><?= _h('accueil.pepite_meconnue') ?></h3><p><?= _h('accueil.glisse_parmi_six_film_moins_connu') ?></p></div>
                    <div class="algo-card"><h3><?= _h('accueil.un_pas_de_cote') ?></h3><p><?= _h('accueil.parfois_film_garde_aimez_dans_autre') ?></p></div>
                </div>
            </section>
            <section class="landing-promise" style="position: relative; z-index: 1;">
                <h2><?= _h('accueil.notes_restent') ?></h2>
                <p><?= __('accueil.notes_servent_faire_tourner_adn') ?></p>
            </section>
            <section class="landing-start" style="position: relative; z-index: 1;">
                <h2><?= _h('accueil.dizaine_films_notes_suffit') ?></h2>
                <p><?= _h('accueil.notez_avez_vu_sequenceur_allume_fait') ?></p>
                <div class="hero-actions">
                    <a href="home.php" class="btn-base active"><?= _h('accueil.commencer_noter') ?></a>
                    <?php if (!$currentUser): ?>
                        <a href="login.php" class="btn-base"><?= _h('accueil.se_connecter') ?></a>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
    <?php renderFooter(); ?>
</body>
</html>