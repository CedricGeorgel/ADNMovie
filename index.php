<?php
require_once 'functions/utils.php';
require_once 'functions/auth.php';
require_once 'components/header.php';
require_once 'components/footer.php';

$currentUser = isset($_SESSION['user_id']) ? get_user_by_id($_SESSION['user_id']) : null;

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isMobile = preg_match('/iPhone|iPad|iPod|Android/i', $ua);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>ADN Movie · Décodez votre cinéma</title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta name='impact-site-verification' value='402dd0c3-d3a8-4a27-a539-1534c3165f8e'>
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="ADN Movie">
    <meta property="og:description" content="Le cinéma qui vous ressemble : notez ce que vous avez vécu, le Séquenceur ADN trouve les films qui vous feront le même effet.">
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
                    <span class="tagline">PROJET : ADN Movie</span>
                    <h1>LE CINÉMA QUI VOUS RESSEMBLE.</h1>
                    <p class="manifesto-text">
                        Marre qu'on vous propose des comédies parce que vous avez regardé un dessin animé&nbsp;? Nous aussi.<br><br>
                        Ici, vous ne dites pas seulement si un film vous a plu&nbsp;: vous dites comment vous l'avez vécu. Haletant ou contemplatif, réconfortant ou dérangeant, limpide ou complexe. Le Séquenceur ADN apprend ce qui compte vraiment pour vous, puis vous propose des films qui vous feront le même effet. Même s'ils ne se ressemblent pas sur l'affiche.
                    </p>
                    <div class="hero-actions">
                        <a href="home.php" class="btn-base active">EXPLORER LA BIBLIOTHÈQUE</a>
                        <?php if (!$currentUser): ?>
                            <a href="login.php" class="btn-base">SE CONNECTER</a>
                        <?php endif; ?>
                        <?php if ($isMobile): ?>
                            <a href="install.php" class="btn-base">INSTALLER L'APPLICATION</a>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            <section class="visual-dna-split" style="position: relative; z-index: 1;">
                <div class="visual-text">
                    <h2>CHAQUE FILM <br>A UNE EMPREINTE.</h2>
                    <p>Huit traits la dessinent&nbsp;: complexité, prévisibilité, charge émotionnelle, malaise, stylisation, dynamique, dépaysement, ancrage dans le réel. Ce sont les spectateurs qui la tracent, film après film, en notant. Le Séquenceur cherche ensuite les films dont l'empreinte rappelle celle de vos coups de cœur.</p>
                </div>
                <div class="radar-wrapper" style="position: relative; width: 100%; max-width: 450px; margin: 0 auto;">
                    <canvas id="homeRadarDemo"></canvas>
                </div>
                <script src="/assets/js/index.js?v=1" defer></script>
            </section>
            <section class="algo-details" style="position: relative; z-index: 1;">
                <div class="section-title"><h2>COMMENT LE SÉQUENCEUR VOUS CONNAÎT</h2></div>
                <div class="algo-grid">
                    <div class="algo-card"><h3>Vous notez</h3><p>Une note pour dire si vous avez aimé, quelques curseurs pour dire comment vous l'avez vécu. Pas besoin de tout remplir. Plus vous notez, plus il vise juste.</p></div>
                    <div class="algo-card"><h3>Il apprend ce qui compte pour vous</h3><p>Certains ne jurent que par le suspense, d'autres par l'émotion. Le Séquenceur repère ce qui fait monter vos notes et ce qui vous laisse indifférent. Il lit vos notes à votre échelle&nbsp;: chez un spectateur sévère, un 5 est déjà un coup de cœur.</p></div>
                    <div class="algo-card"><h3>Il cherche le même effet</h3><p>Il compare l'empreinte de chaque film à celle de vos coups de cœur, et laisse de côté les navets et les films introuvables. Un film qui ne vous tente pas&nbsp;? Dites-le, il en tient compte.</p></div>
                    <div class="algo-card"><h3>Six propositions variées</h3><p>Jamais deux films de la même saga, ni six films tirés du même coup de cœur. Une liste qui couvre toute la largeur de vos goûts, pas un seul de leurs recoins.</p></div>
                    <div class="algo-card"><h3>Une pépite méconnue</h3><p>Glissé parmi les six, un film moins connu qui vous correspond particulièrement. Le genre de perle qu'aucune plateforme ne vous aurait montrée.</p></div>
                    <div class="algo-card"><h3>Un pas de côté</h3><p>Parfois, un film qui garde ce que vous aimez dans un autre emballage&nbsp;: le frisson d'un polar, dans un film lent et lointain. De quoi découvrir sans vous perdre.</p></div>
                </div>
            </section>
            <section class="landing-promise" style="position: relative; z-index: 1;">
                <h2>VOS NOTES RESTENT À VOUS.</h2>
                <p>Vos notes servent à faire tourner ADN Movie&nbsp;: vos recommandations et l'empreinte des films. <strong>En aucun cas nous ne vendrons vos données</strong>, à qui que ce soit.</p>
            </section>
            <section class="landing-start" style="position: relative; z-index: 1;">
                <h2>UNE DIZAINE DE FILMS NOTÉS SUFFIT.</h2>
                <p>Notez ce que vous avez vu, le Séquenceur s'allume et vous fait ses premières propositions. Et notez aussi vos déceptions&nbsp;: un film que vous n'avez pas aimé lui en apprend autant qu'un coup de cœur.</p>
                <div class="hero-actions">
                    <a href="home.php" class="btn-base active">COMMENCER À NOTER</a>
                    <?php if (!$currentUser): ?>
                        <a href="login.php" class="btn-base">SE CONNECTER</a>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
    <?php renderFooter(); ?>
</body>
</html>