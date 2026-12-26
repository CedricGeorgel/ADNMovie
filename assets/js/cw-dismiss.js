/**
 * cw-dismiss.js — croix « terminer cette lecture » sur les lectures en cours de « À regarder ».
 * Un clic retire la carte (film ou série entière) ; elle reviendra si le membre regarde de nouveau.
 */
(function () {
    'use strict';

    function leave(card) {
        var section = card.closest('.h-section');
        var done = function () {
            card.remove();
            if (section && !section.querySelector('.movie-card')) {
                // Dernière carte retirée : le message « rien à regarder » prend la place
                var list = section.querySelector('.h-scroll-wrapper') || section.querySelector('.h-scroll');
                var empty = section.querySelector('.watch-empty');
                if (list) list.remove();
                if (empty) empty.hidden = false;
            }
        };
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return done();
        card.classList.add('is-leaving');
        setTimeout(done, 260);
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('.cw-end');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation(); // la carte entière lance la lecture : ce clic ne doit pas la déclencher
        if (btn.disabled) return;
        btn.disabled = true;

        var card = btn.closest('.cw-card');
        fetch('api/api_cw_dismiss.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: btn.dataset.type, tmdb_id: parseInt(btn.dataset.id, 10) })
        })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
        .then(function (res) {
            if (!res.ok || !res.body || !res.body.success) throw new Error((res.body && res.body.message) || __('decouvrir.echec'));
            if (card) leave(card);
        })
        .catch(function () {
            btn.disabled = false;
            if (window.adnToast) window.adnToast(__('decouvrir.impossible_terminer_lecture_moment'), 'error');
        });
    }, true);
})();
