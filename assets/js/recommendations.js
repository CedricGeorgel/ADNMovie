// ── Skip d'une reco ───────────────────────────────────────────────────────────
function skipReco(movieId, btn) {
    if (!confirm('Écarter ce spécimen de votre profil ?')) return;

    fetch('api/api_skip_reco.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ movie_id: movieId })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) return;
        const card = btn.closest('.movie-card').parentElement;
        card.style.transition = 'opacity 0.4s, transform 0.4s';
        card.style.opacity    = '0';
        card.style.transform  = 'scale(0.9)';
        setTimeout(function () {
            card.remove();
            if (document.querySelectorAll('.movie-card').length === 0) {
                location.reload();
            }
        }, 400);
    });
}


// ── Recalibrage manuel ────────────────────────────────────────────────────────
function recoRefresh(type) {
    const btn = document.querySelector(
        '.reco-refresh-btn[onclick*="' + type + '"]'
    );
    if (btn) {
        btn.disabled     = true;
        btn.textContent  = '↺ Recalibrage…';
        btn.style.opacity = '0.5';
    }

    fetch('api/api_reco_refresh.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body:    'type=' + encodeURIComponent(type)
    })
    .then(r => r.json())
    .then(function (data) {
        if (!data.success) {
            if (btn) {
                btn.disabled      = false;
                btn.textContent   = '↺ ' + (data.message || 'Erreur');
                btn.style.opacity = '0.4';
            }
            return;
        }
        // Succès : reload avec le loading overlay naturel
        location.reload();
    })
    .catch(function () {
        if (btn) {
            btn.disabled     = false;
            btn.textContent  = '↺ Erreur réseau';
            btn.style.opacity = '0.4';
        }
    });
}
