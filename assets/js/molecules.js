/* ==========================================================================
   Molécules des mutagènes : une par mutagène, une grammaire par famille.
     AX  agit sur un seul axe        → une chaîne linéaire (l'axe), un atome marqué
     GN  réécrit le génome entier     → des cycles (le génome bouclé sur lui-même)
     LN  passe par un lien            → deux motifs reliés (un dimère)
     FL  filtre le flux               → un atome central et ses branches (un carrefour)
     EX  expression, cosmétique       → un réseau cristallin ou une chaîne colorante
     CAS9 la purge                    → le double brin coupé en deux, en rouge
     AU  Aurum, réservé aux Symbiotes → un atome de métal et ce qu'il tient, en or
   Dessin en currentColor (couleur de la famille) ; .hi = atome actif, .h = atome vide.
   ========================================================================== */
window.MUT_MOL = (() => {
    'use strict';
    const R = { sm: 1.7, md: 2.5, big: 4.1 };
    const f = n => Math.round(n * 100) / 100;

    // atome
    const a = (x, y, k = '') => {
        const r = k.includes('big') ? R.big : k.includes('sm') ? R.sm : R.md;
        return `<circle class="a ${k}" cx="${f(x)}" cy="${f(y)}" r="${r}"/>`;
    };
    // liaison : simple, double (dbl), pointillée (dash) ou estompée (faint)
    const b = (p, q, k = '') => {
        const [x1, y1] = p, [x2, y2] = q;
        if (!k.includes('dbl')) return `<line class="b ${k}" x1="${f(x1)}" y1="${f(y1)}" x2="${f(x2)}" y2="${f(y2)}"/>`;
        const dx = x2 - x1, dy = y2 - y1, l = Math.hypot(dx, dy), ox = -dy / l * 1.5, oy = dx / l * 1.5;
        return `<line class="b" x1="${f(x1 + ox)}" y1="${f(y1 + oy)}" x2="${f(x2 + ox)}" y2="${f(y2 + oy)}"/>`
             + `<line class="b" x1="${f(x1 - ox)}" y1="${f(y1 - oy)}" x2="${f(x2 - ox)}" y2="${f(y2 - oy)}"/>`;
    };
    // polygone régulier (sommets), pointe en haut par défaut
    const poly = (cx, cy, r, n = 6, rot = -90) => Array.from({ length: n }, (_, i) => {
        const t = (rot + i * 360 / n) * Math.PI / 180;
        return [cx + r * Math.cos(t), cy + r * Math.sin(t)];
    });
    const ring = (pts, dbl = [], k = '') => pts.map((p, i) => b(p, pts[(i + 1) % pts.length], dbl.includes(i) ? 'dbl' : k)).join('');
    const chain = (pts, dbl = [], k = '') => pts.slice(1).map((p, i) => b(pts[i], p, dbl.includes(i) ? 'dbl' : k)).join('');
    const atoms = (pts, k = '') => pts.map(p => a(p[0], p[1], k)).join('');
    const polar = (cx, cy, deg, len) => [cx + len * Math.cos(deg * Math.PI / 180), cy + len * Math.sin(deg * Math.PI / 180)];

    const ZIG = [[5, 25], [12.5, 17], [20, 25], [27.5, 17], [35, 25]];   // l'axe

    const M = {
        /* ── AX : la chaîne ───────────────────────────────────────────────── */
        // Surexpression : l'atome central gonfle, cerné d'un halo
        amp: () => chain(ZIG) + `<circle class="halo" cx="20" cy="25" r="7.5"/>` + atoms([ZIG[0], ZIG[1], ZIG[3], ZIG[4]]) + a(20, 25, 'hi big'),
        // Allèle miroir : la chaîne et son reflet de l'autre côté d'un plan
        inv: () => {
            const top = ZIG.map(([x, y]) => [x, y - 6]), bot = top.map(([x, y]) => [x, 40 - y]);
            return `<line class="b plane" x1="3" y1="20" x2="37" y2="20"/>` + chain(top) + chain(bot, [], 'dash') + atoms(top) + atoms(bot, 'h sm') + a(20, 19, 'hi sm');
        },
        // Silenceur : l'atome central est éteint et barré
        neu: () => chain(ZIG, [], '') + atoms([ZIG[0], ZIG[1], ZIG[3], ZIG[4]]) + a(20, 25, 'h') + `<line class="b cut" x1="15" y1="31" x2="25" y2="19"/>`,
        // Mutation spontanée : un atome a sauté de sa place, son fantôme reste
        rnd: () => chain(ZIG.slice(0, 3)) + b(ZIG[2], [29, 8], 'dash') + b([29, 8], ZIG[4], 'dash')
                 + atoms(ZIG.slice(0, 3)) + a(ZIG[4][0], ZIG[4][1]) + a(27.5, 17, 'h sm') + a(29, 8, 'hi'),

        /* ── GN : le cycle ────────────────────────────────────────────────── */
        // Négatif : le cycle plein, les atomes vides (tout s'inverse)
        ant: () => { const p = poly(20, 21, 11); return `<polygon class="fillpoly" points="${p.map(q => q.map(f).join(',')).join(' ')}"/>` + ring(p) + atoms(p, 'h'); },
        // Génome de synthèse : trois cycles soudés, la structure la plus construite
        scu: () => {
            const w = 6.4 * Math.sqrt(3), rings = [-w, 0, w].map(dx => poly(20 + dx, 20, 6.4));
            const seen = new Set(), pts = [];
            rings.flat().forEach(p => { const k = p.map(v => Math.round(v)).join(); if (!seen.has(k)) { seen.add(k); pts.push(p); } });
            return rings.map((r, i) => ring(r, i === 1 ? [] : [0, 2, 4])).join('') + atoms(pts, 'sm') + a(20, 13.6, 'hi') + a(20, 26.4, 'hi');
        },
        // Greffe de genre : un cycle sur lequel on a greffé une branche étrangère
        gen: () => { const p = poly(15, 22, 8.5); return ring(p, [1, 3, 5]) + chain([p[1], [29, 13], [36, 17]], [0]) + atoms(p) + a(29, 13) + a(36, 17, 'hi'); },
        // Rétromutation : le cycle et la flèche qui revient en arrière
        reg: () => { const p = poly(20, 23, 8.5); return ring(p, [0, 2, 4]) + atoms(p, 'sm') + `<path class="b arc" d="M33 13 A 15 15 0 0 0 7 13"/><polyline class="b arc" points="5,9 7,13.5 11.5,12"/>` + a(20, 14.5, 'hi'); },
        /* ── LN : le dimère ───────────────────────────────────────────────── */
        // Hybridation : deux motifs qui partagent le même atome
        fus: () => ring([[6, 12], [6, 28], [20, 20]]) + ring([[34, 12], [34, 28], [20, 20]]) + atoms([[6, 12], [6, 28], [34, 12], [34, 28]]) + a(20, 20, 'hi big'),
        // Clonage : le motif et sa copie, reliés sans se mélanger
        emp: () => ring([[5, 13], [5, 27], [14, 20]]) + ring([[26, 13], [26, 27], [35, 20]], [], 'dash') + b([14, 20], [26, 20], 'dash')
                 + atoms([[5, 13], [5, 27]]) + a(14, 20, 'hi') + atoms([[26, 13], [26, 27], [35, 20]], 'h'),

        /* ── FL : le carrefour ────────────────────────────────────────────── */
        // Datation : un cadran, deux aiguilles
        epo: () => `<circle class="b dial" cx="20" cy="20" r="14"/>` + b([20, 20], [20, 10]) + b([20, 20], [27, 20], 'dbl')
                 + atoms([[20, 6], [34, 20], [20, 34], [6, 20]], 'h sm') + a(20, 10) + a(27, 20) + a(20, 20, 'hi'),
        // Empreinte d'auteur : cinq branches de longueurs inégales, une signature unique
        sig: () => { const e = [[-90, 13], [-20, 10], [50, 14], [125, 9], [195, 12]].map(([d, l]) => polar(20, 21, d, l));
                     return e.map((p, i) => b([20, 21], p, i === 2 ? 'dbl' : '')).join('') + atoms(e.filter((_, i) => i !== 2)) + a(e[2][0], e[2][1], 'hi') + a(20, 21); },
        // Dose courte : la chaîne est coupée net
        fmt: () => b([20, 20], [20, 9]) + b([20, 20], [11, 27]) + b([20, 20], [27, 20]) + b([30, 20], [35, 20], 'faint')
                 + `<line class="b cut" x1="27.6" y1="16" x2="29.6" y2="24"/>` + atoms([[20, 9], [11, 27], [27, 20]]) + a(35, 20, 'h sm') + a(20, 20, 'hi'),
        // Souche B : une branche finit sur un petit cycle bancal
        srb: () => { const t = [[28, 12], [36, 19], [29, 27]]; return b([20, 20], [10, 11]) + b([20, 20], [10, 29]) + b([20, 20], [28, 20]) + ring(t, [1])
                     + b([28, 20], t[0]) + atoms([[10, 11], [10, 29], [28, 20]]) + atoms(t, 'sm') + a(36, 19, 'hi sm') + a(20, 20); },
        // Entropie : des atomes se sont détachés et flottent librement
        ins: () => b([20, 20], [20, 10]) + b([20, 20], [12, 26]) + b([20, 20], [28, 26], 'dash') + atoms([[20, 10], [12, 26]]) + a(28, 26, 'h')
                 + atoms([[7, 8], [33, 9], [35, 33], [6, 34]], 'sm drift') + a(20, 20, 'hi'),
        // Polarité : un pôle plein, un pôle vide, de part et d'autre du centre
        pol: () => b([20, 20], [7, 20]) + b([20, 20], [33, 20]) + b([20, 20], [20, 13]) + b([20, 20], [20, 27])
                 + a(7, 20, 'hi') + a(33, 20, 'h') + atoms([[20, 13], [20, 27]], 'sm') + a(20, 20, 'sm')
                 + `<path class="b sign" d="M5 10h4M7 8v4M31 10h4"/>`,

        /* ── CAS9 : la purge ──────────────────────────────────────────────── */
        // Purge : un fragment de double brin, coupé net en son milieu par l'enzyme
        purge: () => {
            const L = [[4, 11], [10, 15], [16, 13]], Lb = [[4, 29], [10, 25], [16, 27]];
            const Rr = [[24, 13], [30, 15], [36, 11]], Rb = [[24, 27], [30, 25], [36, 29]];
            return chain(L) + chain(Lb) + chain(Rr) + chain(Rb)
                 + [0, 1, 2].map(i => b(L[i], Lb[i], 'faint') + b(Rr[i], Rb[i], 'faint')).join('')
                 + atoms([...L, ...Lb, ...Rr, ...Rb], 'sm')
                 + `<line class="b cut" x1="17" y1="6" x2="23" y2="34"/><line class="b cut" x1="23" y1="6" x2="17" y2="34"/>`
                 + a(20, 20, 'hi big');
        },

        /* ── AU : le métal ────────────────────────────────────────────────── */
        // Catalyseur : un atome de métal au centre, six atomes qu'il active autour de lui
        cat: () => { const p = poly(20, 20, 13); return p.map(q => b([20, 20], q, 'dash')).join('') + ring(p, [], 'faint') + atoms(p, 'sm')
                     + `<circle class="halo" cx="20" cy="20" r="7"/>` + a(20, 20, 'hi big'); },
        // Fixateur : une chaîne tenue entre deux mâchoires, elle ne bougera plus
        fix: () => { const c = [[12, 24], [20, 16], [28, 24]];
                     return `<path class="b" d="M9 10H5v20h4M31 10h4v20h-4"/>` + chain(c, [0]) + atoms([c[0], c[2]]) + a(20, 16, 'hi'); },

        /* ── EX : le cristal ──────────────────────────────────────────────── */
        // Phénotype : une maille cristalline, ce qui se voit de l'extérieur
        mrk: () => { const F = [[9, 15], [24, 15], [24, 30], [9, 30]], B = F.map(([x, y]) => [x + 7, y - 7]);
                     return ring(B, [], 'faint') + ring(F) + F.map((p, i) => b(p, B[i], 'faint')).join('') + atoms(B, 'h sm') + atoms(F.slice(1)) + a(9, 15, 'hi'); },
        // Pigment : une chaîne conjuguée, liaisons doubles alternées, comme les colorants
        stn: () => { const p = [[4, 24], [10, 16], [17, 24], [23, 16], [30, 24], [36, 16]]; return chain(p, [0, 2, 4]) + atoms(p) + a(36, 16, 'hi'); },
    };

    return (id, cls = '') => M[id]
        ? `<svg class="mol ${cls}" viewBox="0 0 40 40" aria-hidden="true" focusable="false">${M[id]()}</svg>`
        : '';
})();
