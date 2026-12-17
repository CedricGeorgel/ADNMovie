<?php
require_once __DIR__ . '/functions/i18n.php';
/**
 * ARCHIVES.PHP — Découverte des listes et critiques publiques
 */
require_once 'functions/utils.php';
require_once 'functions/auth.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';
require_once 'components/avatar.php';
require_once 'components/content-row.php';

$currentUserId = $_SESSION['user_id'] ?? null;
$currentUser   = $currentUserId ? get_user_by_id($currentUserId) : null;

$contents = db_fetch_all(
    "SELECT uc.id, uc.slug, uc.type, uc.title, uc.body, uc.created_at, uc.updated_at,
            u.id AS user_id, u.username, u.avatar, u.role,
            (SELECT COUNT(*) FROM user_content_items uci WHERE uci.content_id = uc.id) AS item_count,
            (SELECT COUNT(*) FROM content_comments cc WHERE cc.content_id = uc.id) AS comment_count,
            GREATEST(
                uc.updated_at,
                COALESCE((SELECT MAX(cc2.created_at) FROM content_comments cc2 WHERE cc2.content_id = uc.id), uc.updated_at)
            ) AS last_activity
     FROM user_content uc
     JOIN users u ON u.id = uc.user_id
     WHERE uc.is_public = 1
     ORDER BY
         (uc.type = 'guide') DESC,
         last_activity DESC
     LIMIT 60",
    []
) ?: [];
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title><?= _h('archives.titre_onglet_archives') ?></title>
    <link rel="canonical" href="https://adnmovie.fr/archives.php">
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta name="description" content="<?= _h('archives.listes_critiques_guides_cinema') ?>">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= _h('archives.titre_onglet_archives_listes_critiques_cinema') ?>">
    <meta property="og:description" content="<?= _h('archives.listes_critiques_guides_cinema_2') ?>">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta property="og:url" content="https://adnmovie.fr/archives.php">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= _h('archives.titre_onglet_archives') ?>">
    <meta name="twitter:description" content="<?= _h('archives.listes_critiques_guides_cinema_3') ?>">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <?php if (function_exists('renderScripts')) renderScripts(); ?>
    <meta name="theme-color" content="#050505">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
</head>
<body class="page-archives">
<div class="container">
    <?php renderHeader($currentUser); ?>

    <main class="main-untitled">
        <?php if ($currentUser): ?>
        <div style="margin-bottom:20px;">
            <a href="content-edit.php" class="btn-base active"><?= _h('archives.creer') ?></a>
        </div>
        <?php endif; ?>

        <?php if (empty($contents)): ?>
        <div style="text-align:center;padding:60px 20px;color:var(--text-dim);font-size:0.85rem;">
            <?= _h('archives.aucun_contenu_moment_soyez_premier') ?>

        </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($contents as $c): ?>
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="flex:1;min-width:0;"><?php renderContentRow($c); ?></div>
                <div style="flex-shrink:0;display:flex;align-items:center;gap:8px;">
                    <?php $mockUser = ['username' => $c['username'], 'avatar' => $c['avatar']]; ?>
                    <?php renderAvatar($mockUser, $c['user_id'], 22); ?>
                    <span style="font-size:0.7rem;color:var(--text-dim);"><?= h($c['username']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

<div class="flex-spacer"></div>
<?php renderFooter(); ?>
</body>
</html>
