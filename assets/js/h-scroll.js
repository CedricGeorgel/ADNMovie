/**
 * H-SCROLL.JS — Flèches des lignes défilantes (.h-scroll).
 * Partagé par l'accueil et la fiche (distribution, saisons, épisodes, « même genre »…).
 * Sur écran tactile les flèches sont masquées en CSS : on glisse au doigt.
 */
(function () {
    'use strict';

    function enhance(scroll) {
        if (!scroll || (scroll.parentNode && scroll.parentNode.classList.contains('h-scroll-wrapper'))) return;

        var wrapper = document.createElement('div');
        wrapper.className = 'h-scroll-wrapper';
        scroll.parentNode.insertBefore(wrapper, scroll);
        wrapper.appendChild(scroll);

        var prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'h-scroll-arrow prev is-hidden';
        prev.innerHTML = '<span class="h-scroll-arrow__icon">&#8249;</span>';
        prev.setAttribute('aria-label', __('commun.precedent'));

        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'h-scroll-arrow next';
        next.innerHTML = '<span class="h-scroll-arrow__icon">&#8250;</span>';
        next.setAttribute('aria-label', __('commun.suivant'));

        wrapper.appendChild(prev);
        wrapper.appendChild(next);

        function step() { return Math.max(260, Math.round(scroll.clientWidth * 0.8)); }
        function sync() {
            var max = scroll.scrollWidth - scroll.clientWidth - 4;
            prev.classList.toggle('is-hidden', scroll.scrollLeft <= 4);
            next.classList.toggle('is-hidden', max <= 0 || scroll.scrollLeft >= max);
        }

        prev.addEventListener('click', function () { scroll.scrollBy({ left: -step(), behavior: 'smooth' }); });
        next.addEventListener('click', function () { scroll.scrollBy({ left:  step(), behavior: 'smooth' }); });
        scroll.addEventListener('scroll', sync, { passive: true });
        window.addEventListener('resize', sync);
        // les images se chargent après coup : la largeur totale change
        window.addEventListener('load', sync);
        sync();
    }

    function init(root) {
        (root || document).querySelectorAll('.h-scroll').forEach(enhance);
    }

    window.initHScroll = init;
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(); });
    else init();
})();
