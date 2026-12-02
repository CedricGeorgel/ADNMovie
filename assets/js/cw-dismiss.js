/**
 * cw-dismiss.js — croix « terminer cette lecture » sur les cartes de « Continuer à regarder ».
 * Un clic retire la carte (film ou série entière) ; elle reviendra si le membre regarde de nouveau.
 */
(function () {
    'use strict';

    function leave(card) {
        var section = card.closest('.h-section');
        var done = function () {
            card.remove();
            if (section && !section.querySelector('.cw-card')) {
                var hr = section.nextElementSibling;
                if (hr && hr.classList.contains('section-divider')) hr.remove();
                section.remove();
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
            if (!res.ok || !res.body || !res.body.success) throw new Error((res.body && res.body.message) || 'échec');
            if (card) leave(card);
            if (window.adnToast) window.adnToast('Lecture terminée : elle reviendra si vous la reprenez.', 'info');
        })
        .catch(function () {
            btn.disabled = false;
            if (window.adnToast) window.adnToast('Impossible de terminer cette lecture pour le moment. Réessayez dans un instant.', 'error');
        });
    }, true);
})();
