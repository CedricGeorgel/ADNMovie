<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * COMPONENTS/NAV.PHP - Liens du menu principal, affichés dans l'en-tête (voir header.php)
 */
function nav_menu_items(): array {
    $menu = [
        'home' => ['label' => __('entete.decouvrir'), 'url' => 'home.php', 'pages' => ['home.php']],
    ];

    if (isset($_SESSION['user_id'])) {
        //$menu['communaute']      = ['label' => 'Communauté',     'url' => 'communaute.php'];
        //$menu['rooms']           = ['label' => 'Séances',        'url' => 'rooms.php'];
        $menu['recommendations'] = ['label' => __('entete.sequencage_adn'), 'url' => 'recommendations.php', 'pages' => ['recommendations.php']];
        //$menu['mood']            = ['label' => 'Ce soir...',     'url' => 'mood.php'];
    }

    //$menu['Archives'] = ['label' => 'Archives', 'url' => 'archives.php'];
    return $menu;
}

function render_nav_links(): void {
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    ?>
    <nav class="nav-menu" id="navMenu" aria-label="<?= _h('entete.menu_principal') ?>">
        <?php foreach (nav_menu_items() as $item): ?>
            <a href="<?= h($item['url']) ?>"
               class="nav-link <?= in_array($current, $item['pages'], true) ? 'active' : '' ?>">
                <?= h($item['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php
}
