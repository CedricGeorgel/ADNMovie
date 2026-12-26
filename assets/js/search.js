/**
 * ASSETS/JS/SEARCH.JS - Templates de résultats + recherche de l'en-tête
 */

function escapeSearchHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function createMovieRowHTML(movie) {
    const isSeries = movie.content_type === 'tv';
    const id = parseInt(movie.id, 10);
    const url = isSeries
        ? `serie/${id}`
        : `film/${id}`;
    const badgeStyle = 'font-size:0.65rem;border-radius:4px;padding:1px 5px;margin-right:6px;vertical-align:middle;';
    const badge = isSeries
        ? `<span style="${badgeStyle}color:#93c5fd;background:rgba(147,197,253,0.12);border:1px solid rgba(147,197,253,0.25);">${__('recherche.serie')}</span>`
        : `<span style="${badgeStyle}color:#fcd34d;background:rgba(252,211,77,0.12);border:1px solid rgba(252,211,77,0.25);">FILM</span>`;
    return `
    <a href="${url}" class="movie-row-item">
        <div class="row-poster"><img src="${escapeSearchHTML(movie.poster)}" alt="" onerror="this.onerror=null;this.src='assets/no-poster.svg'"></div>
        <div class="row-content">
            <div class="row-header">
                <h4 class="row-title">${badge}${escapeSearchHTML(movie.title)}</h4>
                <span class="row-year">${escapeSearchHTML(movie.year)}</span>
            </div>
        </div>
        <div class="row-arrow">▶</div>
    </a>`;
}

document.addEventListener('DOMContentLoaded', () => {
    const header  = document.querySelector('.main-header');
    const input   = document.getElementById('headerSearchInput');
    const results = document.getElementById('headerSearchResults');
    const toggle  = document.getElementById('headerSearchToggle');
    if (!header || !input || !results) return;

    let timer = null;
    let lastQuery = '';
    let controller = null;

    const close = () => { results.hidden = true; };
    const show  = (html) => { results.innerHTML = html; results.hidden = false; };

    const HELP_HTML = `<div class="header-search-help">
        <div class="header-search-help-title">${__('recherche.affiner_recherche')}</div>
        ${['serie', 'film', 'annee', 'realisateur', 'acteur'].map(f =>
            `<div><code>${__(`recherche.filtre_${f}`)}</code> ${__(`recherche.filtre_${f}_nom`)} <span>${__(`recherche.filtre_${f}_exemple`)}</span></div>`).join('')}
        <div class="header-search-help-note">${__('recherche.titre_met_avant_mots_cles_combinent')}</div>
    </div>`;
    const showHelp = () => show(HELP_HTML);

    // Placeholder le plus complet qui tient dans le champ
    const placeholders = [input.placeholder, __('recherche.film_serie'), __('recherche.rechercher')];
    const fitPlaceholder = () => {
        const cs  = getComputedStyle(input);
        const ctx = document.createElement('canvas').getContext('2d');
        ctx.font  = `${cs.fontSize} ${cs.fontFamily}`;
        const room = input.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
        input.placeholder = placeholders.find(t => ctx.measureText(t).width <= room) ?? placeholders.at(-1);
    };
    fitPlaceholder();
    window.addEventListener('resize', fitPlaceholder);

    const setMobileOpen = (open) => {
        header.classList.toggle('search-open', open);
        toggle?.setAttribute('aria-expanded', String(open));
        if (open) { fitPlaceholder(); input.focus(); }
        else { close(); input.blur(); }
    };

    input.addEventListener('input', () => {
        const query = input.value.trim();
        clearTimeout(timer);
        // Filtre seul, pas encore de valeur : on garde l'aide sous les yeux
        if (/^[a-z]:$/i.test(query)) { controller?.abort(); lastQuery = ''; showHelp(); return; }
        if (query.length < 2) { lastQuery = ''; if (query.length === 0) showHelp(); else close(); return; }

        timer = setTimeout(async () => {
            if (query === lastQuery) return;
            lastQuery = query;
            controller?.abort();
            controller = new AbortController();
            show(('<div class="header-search-status">' + __('recherche.recherche') + '</div>'));
            try {
                const res  = await fetch(`api/api_search.php?q=${encodeURIComponent(query)}`, { signal: controller.signal });
                const data = await res.json();
                if (input.value.trim() !== query) return;
                show(data.length
                    ? data.map(createMovieRowHTML).join('')
                    : ('<div class="header-search-status">' + __('recherche.aucun_film_ni_serie_trouve') + '</div>'));
            } catch (err) {
                if (err.name !== 'AbortError') show(('<div class="header-search-status">' + __('recherche.recherche_echoue_reessaie') + '</div>'));
            }
        }, 300);
    });

    input.addEventListener('focus', () => {
        if (input.value.trim() === '') showHelp();
        else if (results.innerHTML && input.value.trim().length >= 2) results.hidden = false;
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (header.classList.contains('search-open')) setMobileOpen(false);
            else { close(); input.blur(); }
        } else if (e.key === 'Enter') {
            const first = results.querySelector('a.movie-row-item');
            if (first) { e.preventDefault(); window.location.href = first.href; }
        }
    });

    toggle?.addEventListener('click', () => setMobileOpen(!header.classList.contains('search-open')));

    document.addEventListener('click', (e) => {
        if (e.target.closest('#headerSearch') || e.target.closest('#headerSearchToggle')) return;
        close();
        if (header.classList.contains('search-open')) setMobileOpen(false);
    });
});

function createMovieRowSessionHTML(movie, roomId) {
    return `
    <div class="movie-row-item" onclick="proposeMovie('${movie.id}', '${roomId}')" style="cursor:pointer;">
        <div class="row-poster"><img alt="" src="${movie.poster}"></div>
        <div class="row-content">
            <div class="row-header">
                <h4 class="row-title">${movie.title}</h4>
                <span class="row-year">${movie.year}</span>
            </div>
            <p style="font-size:0.7em; color:#A7C7E7;">${__('recherche.cliquer_proposer_vote')}</p>
        </div>
        <div class="row-arrow">✚</div>
    </div>`;
}