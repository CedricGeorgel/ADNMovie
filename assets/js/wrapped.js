/* WRAPPED.PHP : défilement façon story (touche droite / gauche, appui long = pause, flèches du clavier),
   animations par écran et image de partage (canvas 1080 × 1920, dessinée ici : aucune image externe). */
(function () {
    const wr = document.getElementById('wr');
    if (!wr || !window.WR) return;
    const WR = window.WR;
    const slides = [...wr.querySelectorAll('.wr-slide')];
    const bar = document.getElementById('wrProgress');
    bar.innerHTML = slides.map(() => '<i><b></b></i>').join('');
    const segs = [...bar.children];
    let cur = -1, timer = null, start = 0, left = 0, paused = false;

    function show(i) {
        if (i < 0 || i >= slides.length) return;
        clearTimeout(timer);
        paused = false;
        slides.forEach((s, k) => s.classList.toggle('on', k === i));
        segs.forEach((g, k) => {
            const b = g.firstChild;
            b.style.transition = 'none';
            b.style.width = k < i ? '100%' : '0%';
        });
        cur = i;
        const dur = +slides[i].dataset.dur || 0;
        onEnter(slides[i]);
        if (dur > 0) run(dur);
        else segs[i].firstChild.style.width = '100%';
    }
    function run(ms) {
        const b = segs[cur].firstChild;
        void b.offsetWidth;
        b.style.transition = `width ${ms}ms linear`;
        b.style.width = '100%';
        start = Date.now(); left = ms;
        timer = setTimeout(() => show(cur + 1), ms);
    }
    function pause() {
        if (paused || !left) return;
        paused = true; clearTimeout(timer);
        left -= Date.now() - start;
        const b = segs[cur].firstChild;
        b.style.width = getComputedStyle(b).width;
        b.style.transition = 'none';
    }
    function resume() {
        if (!paused) return;
        paused = false;
        if (left > 0) run(left);
    }

    /* Touches : court = navigation, long = pause */
    let downAt = 0;
    wr.querySelectorAll('.wr-tap').forEach(z => {
        z.addEventListener('pointerdown', () => {
            downAt = Date.now();
            setTimeout(() => { if (downAt && Date.now() - downAt >= 220) pause(); }, 230);
        });
        z.addEventListener('pointerup', () => {
            const long = Date.now() - downAt > 220; downAt = 0;
            if (long) { resume(); return; }
            show(z.classList.contains('next') ? cur + 1 : cur - 1);
        });
        z.addEventListener('pointerleave', () => { if (downAt) { downAt = 0; resume(); } });
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight' || e.key === ' ') { e.preventDefault(); show(cur + 1); }
        if (e.key === 'ArrowLeft') show(cur - 1);
        if (e.key === 'Escape') { const x = wr.querySelector('.wr-x'); if (x) location.href = x.href; }
    });
    wr.querySelectorAll('[data-restart]').forEach(a => a.addEventListener('click', e => { e.preventDefault(); show(0); }));

    /* Radar : 8 valeurs −10..+10 → points du polygone */
    const pts = (vals, R) => vals.map((v, i) => {
        const a = -Math.PI / 2 + i * Math.PI / 4, r = (v + 10) / 20 * R;
        return (Math.cos(a) * r).toFixed(1) + ',' + (Math.sin(a) * r).toFixed(1);
    }).join(' ');
    const cardRadar = document.getElementById('cardRadar');
    if (cardRadar && WR.radar) cardRadar.setAttribute('points', pts(WR.radar, 100));

    let radarRaf = null;
    function onEnter(s) {
        s.querySelectorAll('.count').forEach(el => {
            const to = +el.dataset.to, t0 = performance.now();
            (function step(t) {
                const p = Math.min(1, (t - t0) / 1400), e = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.round(to * e);
                if (p < 1) requestAnimationFrame(step);
            })(t0);
        });
        if (s.classList.contains('s-mutation') && WR.from && WR.to) {
            const from = document.getElementById('radarFrom'), now = document.getElementById('radarNow'), lbl = document.getElementById('radarLbl');
            from.setAttribute('points', pts(WR.from, 100));
            now.setAttribute('points', pts(WR.from, 100));
            cancelAnimationFrame(radarRaf);
            const m0 = WR.fromM, span = 11 - m0;
            const t0 = performance.now() + 700, D = 4200;
            (function step(t) {
                const p = Math.max(0, Math.min(1, (t - t0) / D)), e = p < .5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2;
                now.setAttribute('points', pts(WR.from.map((v, i) => v + (WR.to[i] - v) * e), 100));
                lbl.textContent = WR.months[Math.min(11, m0 + Math.floor(p * (span + 0.999)))];
                if (p < 1) radarRaf = requestAnimationFrame(step);
            })(performance.now());
        }
    }

    /* ── Image de partage ────────────────────────────────────────────────── */
    const S = WR.share;
    function drawCard() {
        const c = S.card, W = 1080, H = 1920;
        const cv = document.createElement('canvas'); cv.width = W; cv.height = H;
        const g = cv.getContext('2d');
        const font = (w, px) => `${w} ${px}px Inter, system-ui, -apple-system, "Segoe UI", sans-serif`;

        let bg = g.createLinearGradient(0, 0, 0, H);
        bg.addColorStop(0, '#0f1218'); bg.addColorStop(1, '#050505');
        g.fillStyle = bg; g.fillRect(0, 0, W, H);
        const glow = (x, y, r, col) => { const rg = g.createRadialGradient(x, y, 0, x, y, r); rg.addColorStop(0, col); rg.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = rg; g.fillRect(0, 0, W, H); };
        glow(900, 160, 700, 'rgba(184,167,231,0.20)');
        glow(120, 1700, 700, 'rgba(167,199,231,0.14)');

        g.textBaseline = 'alphabetic';
        g.fillStyle = '#9ca3af'; g.font = font(800, 30);
        if ('letterSpacing' in g) g.letterSpacing = '10px';
        g.fillText('ADN MOVIE', 90, 150);
        if ('letterSpacing' in g) g.letterSpacing = '0px';

        g.fillStyle = '#eeeeee'; g.font = font(900, 80); g.fillText(c.title, 90, 300);
        const yg = g.createLinearGradient(90, 0, 600, 0);
        yg.addColorStop(0, '#A7C7E7'); yg.addColorStop(.5, '#B8A7E7'); yg.addColorStop(1, '#E8C07A');
        g.fillStyle = yg; g.font = font(900, 190); g.fillText(c.year, 82, 480);

        g.fillStyle = '#eeeeee'; g.font = font(900, 64); g.fillText(fit(g, c.name, 900), 90, 620);
        if (c.arche) { g.fillStyle = c.color; g.font = font(800, 40); g.fillText(c.arche.toUpperCase(), 90, 680); }

        if (WR.radar) {
            const cx = W / 2, cy = 1060, R = 290;
            g.strokeStyle = 'rgba(255,255,255,0.09)'; g.lineWidth = 2;
            for (let r = 1; r <= 4; r++) { g.beginPath(); g.arc(cx, cy, R * r / 4, 0, Math.PI * 2); g.stroke(); }
            g.beginPath();
            WR.radar.forEach((v, i) => {
                const a = -Math.PI / 2 + i * Math.PI / 4, r = (v + 10) / 20 * R;
                const x = cx + Math.cos(a) * r, y = cy + Math.sin(a) * r;
                i ? g.lineTo(x, y) : g.moveTo(x, y);
            });
            g.closePath();
            g.fillStyle = 'rgba(167,199,231,0.20)'; g.fill();
            g.shadowColor = 'rgba(167,199,231,0.6)'; g.shadowBlur = 24;
            g.strokeStyle = '#A7C7E7'; g.lineWidth = 5; g.stroke();
            g.shadowBlur = 0;
        }

        const cols = c.stats.length, colW = (W - 180) / cols;
        c.stats.forEach(([v, l], i) => {
            const x = 90 + colW * i + colW / 2;
            g.textAlign = 'center';
            g.fillStyle = '#A7C7E7'; g.font = font(900, 84); g.fillText(v, x, 1500);
            g.fillStyle = '#9ca3af'; g.font = font(700, 28); g.fillText(l.toUpperCase(), x, 1550);
        });
        g.textAlign = 'left';

        let y = 1650;
        g.font = font(600, 38); g.fillStyle = '#eeeeee';
        if (c.loved) { g.fillText(fit(g, '❤ ' + c.loved, 900), 90, y); y += 58; }
        if (c.gem)   { g.fillText(fit(g, '✦ ' + c.gem, 900), 90, y); }

        g.textAlign = 'center';
        g.fillStyle = '#9ca3af'; g.font = font(500, 34); g.fillText(c.cta, W / 2, 1810);
        g.fillStyle = '#A7C7E7'; g.font = font(800, 40); g.fillText('adnmovie.fr', W / 2, 1866);
        return cv;
    }
    function fit(g, txt, max) {
        if (g.measureText(txt).width <= max) return txt;
        while (txt.length > 1 && g.measureText(txt + '…').width > max) txt = txt.slice(0, -1);
        return txt + '…';
    }
    const toBlob = cv => new Promise(res => cv.toBlob(res, 'image/png'));
    function download(blob) {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob); a.download = S.file;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(() => URL.revokeObjectURL(a.href), 4000);
    }
    function copyLink() {
        const done = () => toast(S.copied);
        if (navigator.clipboard) navigator.clipboard.writeText(S.url).then(done, () => prompt('', S.url));
        else prompt('', S.url);
    }
    function toast(msg) {
        let t = document.querySelector('.wr-toast');
        if (!t) { t = document.createElement('div'); t.className = 'wr-toast'; document.body.appendChild(t); }
        t.textContent = msg; t.classList.add('on');
        clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('on'), 2200);
    }

    if (S) {
        const shareBtn = document.getElementById('wrShare');
        shareBtn && shareBtn.addEventListener('click', async () => {
            const blob = await toBlob(drawCard());
            const file = new File([blob], S.file, { type: 'image/png' });
            try {
                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({ files: [file], text: S.text + ' ' + S.url });
                    return;
                }
                if (navigator.share) { await navigator.share({ text: S.text, url: S.url }); return; }
            } catch (e) {
                if (e && e.name === 'AbortError') return;
            }
            download(blob); copyLink();
        });
        const dl = document.getElementById('wrDownload');
        dl && dl.addEventListener('click', async () => download(await toBlob(drawCard())));
        const cp = document.getElementById('wrCopy');
        cp && cp.addEventListener('click', copyLink);
    }

    show(0);
})();
