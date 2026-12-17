<?php
require_once __DIR__ . '/../functions/i18n.php';
function renderTMDBAttribution() {
    ?>
    <div class="tmdb-attribution">
        <div class="tmdb-content">
            <img src="https://www.themoviedb.org/assets/2/v4/logos/v2/blue_square_1-5bdc75aaebeb75dc7ae79426ddd9be3b2be1e342510f8202baf6bffa71d7f5c4.svg" 
                 alt="TMDB Logo" 
                 class="tmdb-logo-small">
            <p><?= _h('pied_de_page.produit_utilise_api_tmdb_mais_ni') ?></p>
        </div>
    </div>
    <?php
}