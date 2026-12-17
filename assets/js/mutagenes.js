/* ==========================================================================
   LABORATOIRE DE MUTATION (page ADN, onglet « Laboratoire », son propre profil seulement)
   L'état vient du serveur (window.MUT_DATA.state, puis api/api_mutations.php) et chaque geste
   y est enregistré : le serveur vérifie tout (niveau, badges, ports, délais) et renvoie l'état.
   L'aperçu des barres est calculé ici ; l'effet réel sur les recos est calculé par le Séquenceur
   (functions/mutations_logic.php, mut_apply_to_engine).
   ========================================================================== */
(() => {
'use strict';

const C       = window.ADN_CRITERIA;
const AXES    = Object.keys(C);
const D       = window.MUT_DATA;
let   S       = D.state;                     // état serveur (mut_state) : le niveau de séquence n'y figure jamais
let   PORTS   = S.ports_open;                // ports ordinaires ouverts par côté
const AURUM   = !!S.aurum;                   // Aurum : port doré et mutagènes AU (Symbiotes et staff)
const GOLD    = 3;                           // index du port doré
const itemOf  = m => S.items[m.id] || {};
const lvlOk   = m => m.purge || itemOf(m).lock !== 'seq';   // la purge ne dépend pas du niveau
const REDUCED = matchMedia('(prefers-reduced-motion: reduce)').matches;
const HOLD_MS   = 7000;   // maintien de la purge : volontairement long

const $  = (s, r = document) => r.querySelector(s);
const el = (tag, cls, html) => { const e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; };
const clamp = v => Math.max(-10, Math.min(10, v));
const fmt   = v => (v > 0.05 ? '+' : v < -0.05 ? '−' : '') + Math.abs(v).toFixed(1).replace('.', ',');
const fmtV  = v => (v < -0.05 ? '−' : '') + Math.abs(v).toFixed(1).replace('.', ',');
const esc   = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const LOCK  = '<svg class="mut-lock" viewBox="0 0 12 12" aria-hidden="true"><rect x="2.5" y="5.5" width="7" height="5" rx="1" fill="none" stroke="currentColor"/><path d="M4 5.5V4a2 2 0 0 1 4 0v1.5" fill="none" stroke="currentColor"/></svg>';

/* ── Données annexes ───────────────────────────────────────────── */
const adn = a => Object.fromEntries(AXES.map((k, i) => [k, a[i]]));
const REAL0 = { ...D.real };
let REAL    = { ...D.real };
let FILM    = { ...D.film };
let SERIE   = { ...D.serie };
const PURGED = { film: false, serie: false };   // côté remis à zéro par une purge

const BADGE_AXIS = {
    complexite: [__('commun.chercheur_sens'), __('commun.esprit_lineaire')],      previsibilite: [__('commun.algorithme_stable'), __('commun.chasseur_entropie')],
    intensite:  [__('commun.emetteur_empathique'), __('commun.cur_silicium')],   malaise:       [__('commun.cobaye_angoisse'), __('commun.zone_confort')],
    stylisation:[__('commun.esthete_radical'), __('commun.puriste_du')],        dynamique:     [__('commun.accro_adrenaline'), __('commun.chrono_dilatateur')],
    depaysement:[__('commun.explorateur_orbital'), __('commun.gardien_sas')],     coherence:     [__('commun.ancrage_terrestre'), __('commun.vibreur_etrange')],
};
const hasBadge = k => D.badges.includes(k);
const ampDir   = a => hasBadge(`DNA_${a.toUpperCase()}_POS`) ? 1 : hasBadge(`DNA_${a.toUpperCase()}_NEG`) ? -1 : 0;

/* Effets secondaires (coupables côté par côté) : l'axe lié de chaque axe.
   Surexpression : il bouge de 2 points dans l'autre sens ; Allèle miroir : il compte moitié moins. */
const SIDE = { complexite: 'dynamique', previsibilite: 'malaise', intensite: 'coherence', malaise: 'complexite',
               stylisation: 'coherence', dynamique: 'complexite', depaysement: 'previsibilite', coherence: 'depaysement' };

// Liens (Clonage, Hybridation) : amis acceptés dont l'ADN est public, avec leurs deux ADN pour l'aperçu
const FRIENDS = (S.friends || []).map(f => ({ value: f.value, label: f.label, adn: { film: f.film, serie: f.serie } }));
const friendOf = v => FRIENDS.find(o => o.value === v) || { label: __('laboratoire.un_lien'), adn: null };
// Empreinte d'auteur : réalisateurs dont vous avez aimé au moins 2 films
const AUTHORS = (S.authors || []).map(a => ({ value: a.value, label: `${a.label} (${a.count})` }));
const authorOf = v => (AUTHORS.find(o => o.value === v) || { label: v }).label.replace(/ \(\d+\)$/, '');
// Rétromutation : 3, 6 ou 12 mois en arrière, s'il y avait au moins 10 notes à cette date
const RETRO = (S.retro || []).map(r => ({ value: r.value, label: __('laboratoire.il_y_a_mois', {x: r.value}), locked: !r.open,
                                           cond: __('laboratoire.n10_notes_date'), progress: r.open ? null : [r.count, 10] }));
const cap = t => t.charAt(0).toUpperCase() + t.slice(1);
// Greffe de genre : un genre s'ouvre après 10 notes dans ce genre (vérifié par le serveur)
const GENRES = S.genres.slice(0, 12).map(g => ({
    value: g.value, label: cap(g.value), adn: g.adn || null,
    locked: !g.open, cond: __('laboratoire.notez_10_contenus_genre'), progress: g.open ? null : [g.count, 10],
}));
const DECADES = S.decades.map(y => ({ value: y, label: __('laboratoire.annees', {y: y >= 2000 ? y : String(y).slice(2)}) }));
const STRAINS = {   // teinte des barres de l'hélice (voir .mut-dna[data-strain] dans le CSS)
    native:  { label: __('laboratoire.native') },
    cryo:    { label: __('laboratoire.cryo') },
    spectre: { label: __('laboratoire.spectre') },
    fossile: { label: __('laboratoire.ambre_fossile'), locked: true, cond: __('laboratoire.niveau_sequence_5') },
};

/* Mutation spontanée : l'axe du jour est tiré une fois par jour, caché au spécimen */
const DAY = Math.floor(Date.now() / 864e5);
const RANDOM_AXIS = AXES[(DAY * 5 + 3) % AXES.length];
const RANDOM_D    = DAY % 2 ? 4 : -4;

/* ── Catalogue ──────────────────────────────────────────────────────────── */
// Codes : FAMILLE-NN
//   AX  agit sur un seul axe          GN  réécrit le génome entier (8 axes)
//   LN  passe par un lien             FL  filtre le flux de recos, sans toucher l'ADN
//   EX  expression, cosmétique, n'occupe aucun port
// prio : ordre d'application (remplacements → mélanges → inversions → axe par axe → filtres)
const CATALOG = [
    { id: 'amp', code: 'AX-01', fam: 'axes', name: __('laboratoire.surexpression'), prio: 3, dur: '24h',
      effect: __('laboratoire.renforce_traits_axe_gagne_5_points'),
      side: __('laboratoire.axe_lie_perd_2_points'),
      cond: __('laboratoire.badge_trait_correspondant'), unlocked: () => AXES.some(ampDir),
      config: 'axis', axisLocked: a => !ampDir(a),
      axisTitle: a => ampDir(a) ? __('laboratoire.vers', {ampDir: C[a][ampDir(a) > 0 ? 'pos' : 'neg']}) : __('laboratoire.badge_requis', {BADGE_AXIS: BADGE_AXIS[a].join(' ou ')}),
      apply(s, p) {
          const d = ampDir(p.axis);
          s.v[p.axis] = clamp(s.v[p.axis] + (s.boost ? 8 : 5) * d);
          if (s.sideOn) { s.v[SIDE[p.axis]] = clamp(s.v[SIDE[p.axis]] - (s.boost ? 3 : 2) * d); s.sides.add(SIDE[p.axis]); }
      },
      param: p => `${C[p.axis].name} ${ampDir(p.axis) > 0 ? '+5' : '−5'}` },

    { id: 'inv', code: 'AX-02', fam: 'axes', name: __('laboratoire.allele_miroir'), prio: 4, dur: '24h',
      effect: __('laboratoire.inverse_seul_axe_si_aimez_lent'), cond: '', unlocked: () => true,
      side: __('laboratoire.axe_lie_compte_moitie_moins'),
      config: 'axis', apply(s, p) {
          s.v[p.axis] = -s.v[p.axis];
          if (s.sideOn) s.filters.push({ text: __('laboratoire.compte_moitie_moins', {name: C[SIDE[p.axis]].name}), side: true });
      }, param: p => __('laboratoire.en_miroir', {name: C[p.axis].name}) },

    { id: 'neu', code: 'AX-03', fam: 'axes', name: __('laboratoire.silenceur'), prio: 6, dur: '24h',
      effect: __('laboratoire.retire_axe_calcul_compte_plus_dans'), cond: '', unlocked: () => true,
      config: 'axis', apply(s, p) { s.ignored.add(p.axis); }, param: p => __('laboratoire.ignore', {name: C[p.axis].name}) },

    { id: 'ant', code: 'GN-01', fam: 'genome', name: __('laboratoire.negatif'), prio: 2, dur: '24h',
      effect: __('laboratoire.inverse_8_axes_propose_oppose_gouts'), cond: '', unlocked: () => true,
      config: null, apply(s) { AXES.forEach(a => s.v[a] = -s.v[a]); }, param: () => __('laboratoire.n8_axes_miroir') },

    { id: 'scu', code: 'GN-02', fam: 'genome', name: __('laboratoire.genome_synthese'), prio: 0, dur: '24h',
      effect: __('laboratoire.reglez_meme_8_axes_adn_reel_touche'), cond: '', unlocked: () => true,
      config: 'sculpt', apply(s, p) { AXES.forEach(a => s.v[a] = p.values[a]); }, param: () => __('laboratoire.reglage_manuel_8_axes') },

    { id: 'gen', code: 'GN-03', fam: 'genome', name: __('laboratoire.greffe_genre'), prio: 1, dur: '24h',
      effect: __('laboratoire.melange_adn_profil_type_genre'), cond: __('laboratoire.notez_10_contenus_meme_genre'), unlocked: () => GENRES.some(g => !g.locked),
      config: 'options', options: GENRES, optLabel: __('laboratoire.genre'),
      side: __('laboratoire.autres_contenus_aimes_pesent_peu'),
      apply(s, p) {
          const g = GENRES.find(o => o.value === p.opt), k = s.boost ? 2 / 3 : 1 / 2;
          if (g && g.adn) AXES.forEach(a => { if (g.adn[a] != null) s.v[a] = clamp(s.v[a] + (g.adn[a] - s.v[a]) * k); });
          if (s.sideOn) s.filters.push({ text: __('laboratoire.autres_contenus_aimes_pesent_peu_2'), side: true });
      },
      param: p => (GENRES.find(o => o.value === p.opt) || { label: p.opt }).label },

    { id: 'epo', code: 'FL-01', fam: 'flux', name: __('laboratoire.datation'), prio: 7, dur: '24h',
      effect: __('laboratoire.privilegie_decennie_dans_recos'), cond: '', unlocked: () => true,
      config: 'options', options: DECADES, optLabel: __('laboratoire.decennie'),
      apply(s, p) { s.filters.push({ text: __('laboratoire.datation_2', {label: (DECADES.find(o => o.value === +p.opt) || { label: p.opt }).label}) }); },
      param: p => (DECADES.find(o => o.value === +p.opt) || { label: p.opt }).label },

    { id: 'sig', code: 'FL-02', fam: 'flux', name: __('laboratoire.empreinte_auteur'), prio: 1, dur: '24h', media: ['film'],
      effect: __('laboratoire.privilegie_realisateur_dont_avez'),
      side: __('laboratoire.moins_recos_exploration'),
      cond: __('laboratoire.aimer_moins_2_films_meme_realisateur'), unlocked: () => AUTHORS.length > 0,
      config: 'options', options: AUTHORS, optLabel: __('laboratoire.realisateur'),
      apply(s, p) {
          s.filters.push({ text: __('laboratoire.empreinte_places', {opt: authorOf(p.opt), boost: s.boost ? 3 : 2}) });
          if (s.sideOn) s.filters.push({ text: __('laboratoire.moins_recos_exploration_2'), side: true });
      },
      param: p => authorOf(p.opt) },

    { id: 'fmt', code: 'FL-03', fam: 'flux', name: __('laboratoire.dose_courte'), prio: 7, dur: '24h', media: ['film'],
      effect: __('laboratoire.uniquement_films_moins_90_min'), cond: '', unlocked: () => true,
      config: null, apply(s) { s.filters.push({ text: __('laboratoire.dose_courte_moins_90_min') }); }, param: () => __('laboratoire.moins_90_min') },

    { id: 'srb', code: 'FL-04', fam: 'flux', name: __('laboratoire.souche'), prio: 7, dur: '24h',
      effect: __('laboratoire.plus_place_nanars_films_bancals_aime'), cond: '', unlocked: () => true,
      side: __('laboratoire.moins_recos_exploration'),
      config: null, apply(s) {
          s.filters.push({ text: s.boost ? __('laboratoire.souche_trois_places') : __('laboratoire.souche_elargie') });
          if (s.sideOn) s.filters.push({ text: __('laboratoire.moins_recos_exploration_2'), side: true });
      }, param: () => __('laboratoire.place_elargie') },

    { id: 'ins', code: 'FL-05', fam: 'flux', name: __('laboratoire.entropie'), prio: 7, dur: '24h',
      effect: __('laboratoire.double_facteur_chaos_plus_recos_hors'), cond: '', unlocked: () => true,
      side: __('laboratoire.plus_place_serie'),
      config: null, apply(s) {
          s.filters.push({ text: s.boost ? __('laboratoire.facteur_chaos_3') : __('laboratoire.facteur_chaos_2') });
          if (s.sideOn) s.filters.push({ text: __('laboratoire.plus_place_serie_2'), side: true });
      }, param: () => __('laboratoire.facteur_chaos_2') },

    { id: 'rnd', code: 'AX-04', fam: 'axes', name: __('laboratoire.mutation_spontanee'), prio: 5, dur: '24h',
      effect: __('laboratoire.decale_axe_hasard_saurez_lequel'), cond: '', unlocked: () => true,
      config: null, apply(s) { s.hidden = { axis: RANDOM_AXIS, d: RANDOM_D * (s.boost ? 1.5 : 1) }; s.filters.push({ text: __('laboratoire.n1_axe_decale_revele_demain'), secret: true }); },
      param: () => __('laboratoire.axe_jour') },

    { id: 'pol', code: 'FL-06', fam: 'flux', name: __('laboratoire.polarite'), prio: 7, dur: '24h', media: ['film'],
      effect: __('laboratoire.uniquement_films_divisent_uniquement'), cond: __('laboratoire.badges_anticonformiste_maitre'),
      unlocked: () => hasBadge('POLARIZED') || hasBadge('MASTER_CONSENSUS'),
      config: 'options', optLabel: __('laboratoire.mode'),
      options: [
          { value: 'disc', label: __('laboratoire.discorde'), locked: !hasBadge('POLARIZED'), cond: __('laboratoire.badge_anticonformiste') },
          { value: 'unan', label: __('laboratoire.unanimite'), locked: !hasBadge('MASTER_CONSENSUS'), cond: __('laboratoire.badge_maitre_consensus') },
      ],
      apply(s, p) { s.filters.push({ text: p.opt === 'disc' ? __('laboratoire.discorde_films_divisent') : __('laboratoire.unanimite_films_rassemblent') }); },
      param: p => p.opt === 'disc' ? __('laboratoire.films_divisent') : __('laboratoire.films_rassemblent') },

    { id: 'emp', code: 'LN-02', fam: 'liens', name: __('laboratoire.clonage'), prio: 0, dur: '24h',
      effect: __('laboratoire.empruntez_adn_lien_tel_quel_voir'),
      cond: __('laboratoire.tisser_lien_specimen_dont_adn_public'), unlocked: () => FRIENDS.length > 0,
      config: 'options', options: FRIENDS, optLabel: __('laboratoire.sequence_liee'),
      apply(s, p) {
          const f = friendOf(p.opt).adn;
          if (f && f[s.med]) AXES.forEach(a => s.v[a] = clamp(f[s.med][a] ?? 0));
          s.filters.push({ text: __('laboratoire.recos_tirees_notes', {label: friendOf(p.opt).label}) });
      },
      param: p => __('laboratoire.adn_de', {label: friendOf(p.opt).label}) },

    // Aurum : Symbiotes seulement, dans le port doré seulement ; invisibles pour les autres membres
    { id: 'cat', code: 'AU-01', fam: 'aurum', name: __('commun.catalyseur'), prio: -1, gold: true, hidden: !AURUM,
      effect: __('laboratoire.renforce_mutagenes_cote'),
      cond: '', unlocked: () => true, config: null, apply(s) { s.boost = true; }, param: () => __('laboratoire.mutagenes_renforces') },
    { id: 'fix', code: 'AU-02', fam: 'aurum', name: __('commun.fixateur'), prio: -1, gold: true, hidden: !AURUM,
      effect: __('laboratoire.mutation_cote_tient_48_h_lieu_24_h'),
      cond: '', unlocked: () => true, config: null, apply(s) { s.filters.push({ text: __('laboratoire.mutation_fixee_48_h') }); }, param: () => __('laboratoire.mutation_fixee_48_h') },
    { id: 'fus', code: 'AU-03', fam: 'aurum', name: __('laboratoire.hybridation'), prio: 1, gold: true, core: true, hidden: !AURUM, dur: '24h',
      effect: __('laboratoire.melange_adn_celui_lien_trouver_quoi'),
      cond: __('laboratoire.tisser_lien_specimen_dont_adn_public'), unlocked: () => FRIENDS.length > 0,
      config: 'options', options: FRIENDS, optLabel: __('laboratoire.sequence_liee'),
      apply(s, p) {
          const f = friendOf(p.opt).adn;
          if (f && f[s.med]) AXES.forEach(a => s.v[a] = clamp((s.v[a] + (f[s.med][a] ?? 0)) / 2));
          s.filters.push({ text: __('laboratoire.notes_celles_poids_egal', {label: friendOf(p.opt).label}) });
      },
      param: p => __('laboratoire.hybridation_avec', {label: friendOf(p.opt).label}) },

    { id: 'purge', code: 'CAS9', fam: 'purge', name: __('laboratoire.purge'), prio: 99, purge: true, noBoth: true,
      effect: __('laboratoire.efface_adn_series_films_repart_zero'),
      cond: '', unlocked: () => true, config: null, apply() {}, param: () => __('laboratoire.dose_purge') },

    { id: 'reg', code: 'GN-04', fam: 'genome', name: __('laboratoire.retromutation'), prio: 0, dur: '24h',
      effect: __('laboratoire.revenez_adn_3_6_12_mois_seules_notes'),
      cond: __('laboratoire.avoir_10_notes_3_mois_plus'), unlocked: () => RETRO.some(o => !o.locked),
      config: 'options', options: RETRO, optLabel: __('laboratoire.revenir_a'),
      apply(s, p) { s.filters.push({ text: __('laboratoire.notes_mois_seulement', {opt: p.opt}) }); },
      param: p => __('laboratoire.adn_mois', {opt: p.opt}) },

    { id: 'mrk', code: 'EX-01', fam: 'expr', name: __('laboratoire.phenotype'), expr: true,
      effect: __('laboratoire.affiche_sous_pseudo_titre_badges'), cond: __('laboratoire.obtenir_badge'), unlocked: () => D.badges.length > 0,
      config: 'options', optLabel: __('laboratoire.badge_affiche'),
      options: D.badges.map(k => ({ value: k, label: D.badgeLabels[k] })) },

    // Masqué tant que les visuels de souches ne sont pas refaits
    { id: 'stn', code: 'EX-02', fam: 'expr', name: __('laboratoire.pigment'), expr: true, hidden: true,
      effect: __('laboratoire.change_couleur_helice_profil_public'), cond: __('laboratoire.paliers_niveau'), unlocked: () => true,
      config: 'options', optLabel: __('laboratoire.souche_2'),
      options: Object.entries(STRAINS).map(([value, s]) => ({ value, label: s.label, locked: s.locked, cond: s.cond })) },
];
const byId = id => CATALOG.find(m => m.id === id);

const FAMILIES = [
    { value: 'all',    label: __('laboratoire.tous') },
    { value: 'axes',   label: 'AX', title: __('laboratoire.axe_agit_seul_axe') },
    { value: 'genome', label: 'GN', title: __('laboratoire.genome_reecrit_8_axes') },
    { value: 'liens',  label: 'LN', title: __('laboratoire.lien_passe_adn_lien') },
    { value: 'flux',   label: 'FL', title: __('laboratoire.flux_filtre_recos_toucher_adn') },
    { value: 'expr',   label: 'EX', title: __('laboratoire.expression_cosmetique_port') },
    ...(AURUM ? [{ value: 'aurum', label: 'AU', title: __('laboratoire.aurum_port_dore_reserve_symbiotes') }] : []),
];
const FAM_ORDER = FAMILIES.map(f => f.value);
// code en deux étages (famille au-dessus, numéro en dessous), coloré par famille
const MOL = window.MUT_MOL;   // molécule SVG du mutagène (molecules.js)
const DURATION = __('laboratoire.n24_h_effet_fois_applique');

/* ── État ───────────────────────────────────────────────────────────────── */
// Deux groupes de 3 ports : séries à gauche de l'hélice, films à droite (même ordre que le profil)
const MEDIA = ['serie', 'film'];
const MEDIA_LABEL = { serie: __('laboratoire.series'), film: __('commun.films') };
const MEDIA_SIDE  = { serie: __('laboratoire.cote_series'), film: __('laboratoire.cote_films') };
const BASE = () => ({ film: FILM, serie: SERIE });

const state = {
    ports:  { serie: [null, null, null, null], film: [null, null, null, null] },   // { id, params, at } ; index 3 = port doré
    expr:   { mrk: null, stn: 'native' },
    params: {},                          // réglage en cours par mutagène
    target: {},                          // cible choisie dans le réglage : 'serie' | 'film' | 'both'
    open:   null,
    family: 'all',
    view:   'film',                      // ADN affiché dans l'écart génomique
    hot:    -1,
    drag:   null,                        // { m, med, slot } pendant un glisser-déposer
    // chaque ADN (séries, films) a sa propre mutation et son propre délai de 24 h
    applied:        { serie: false, film: false },   // validé par « Appliquer » : ports verrouillés 24 h
    appliedAt:      { serie: 0, film: 0 },
    appliedUntil:   { serie: 0, film: 0 },           // fin de la mutation (24 h, 48 h avec le Fixateur)
    applyLockUntil: { serie: 0, film: 0 },           // après une réinitialisation, pas de nouvelle mutation avant cette date
    purgeLocked: { serie: false, film: false },   // ADN purgé : recharge 30 jours, côté par côté
    sideFx:      { serie: true, film: true },     // effets secondaires actifs, côté par côté
    purging: false,
};

/* ── Serveur ────────────────────────────────────────────────────────────────
   L'état affiché est recopié de l'état serveur ; chaque geste est envoyé à l'API, qui renvoie
   l'état à jour. En cas de refus (délai, niveau, badge perdu…), on se recale sur le serveur. */
const API = '/api/api_mutations.php';
function fromServer() {
    PORTS = S.ports_open;
    MEDIA.forEach(med => {
        const sd = S.sides[med];
        state.ports[med] = sd.ports.map(p => p ? { id: p.id, params: p.params || {}, at: 0 } : null);
        state.applied[med]        = !!sd.applied_until;
        state.appliedUntil[med]   = (sd.applied_until || 0) * 1000;
        state.appliedAt[med]      = sd.applied_until ? Date.now() : 0;
        state.applyLockUntil[med] = (sd.cooldown_until || 0) * 1000;
        state.purgeLocked[med]    = !!sd.purge_lock_until;
        state.sideFx[med]         = sd.side_effects !== false;
    });
    state.expr.mrk = S.phenotype || null;
}
fromServer();
async function api(body) {
    let j;
    try {
        const r = await fetch(API, { method: 'POST', credentials: 'same-origin',
                                     headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
        j = await r.json();
    } catch (_) {
        j = { success: false, message: __('laboratoire.liaison_sequenceur_perdue_reessayez') };
    }
    if (j.state) S = j.state;
    if (!j.success) {
        log(j.message || __('laboratoire.manipulation_refusee_sequenceur'), 'danger');
        if (j.state) { fromServer(); rebuildOpen(); refresh(true); }
    }
    return !!j.success;
}

// côté refusé : mutagène réservé à un média, ou purge en recharge sur cet ADN
const allowed   = (m, med) => (!m.media || m.media.includes(med)) && !(m.purge && state.purgeLocked[med]);
// état d'un ADN : mutation active, délai en cours après une réinitialisation, ou libre
const cooling   = med => !state.applied[med] && Date.now() < state.applyLockUntil[med];
const sideBusy  = med => state.applied[med] || cooling(med);
// le mutagène peut-il entrer de ce côté maintenant ? (la purge passe pendant le délai, pas sur une mutation active)
const canGo     = (m, med) => allowed(m, med) && !(m.purge ? state.applied[med] : sideBusy(med));
const busyText  = med => state.applied[med] ? __('laboratoire.adn_mute_encore', {med: MEDIA_LABEL[med].toLowerCase(), med2: hLeft(state.appliedUntil[med])})
                                            : __('laboratoire.adn_nouvelle_mutation_dans', {med: MEDIA_LABEL[med].toLowerCase(), med2: hLeft(state.applyLockUntil[med])});
function defaultParams(m) {
    if (m.config === 'axis')    return { axis: AXES.find(a => !(m.axisLocked && m.axisLocked(a))) };
    if (m.config === 'options') { const o = m.options.find(o => !o.locked); return { opt: o ? o.value : null }; }
    if (m.config === 'sculpt')  return { values: { ...REAL } };
    return {};
}
const paramsOf  = m => (state.params[m.id] ??= defaultParams(m));
const soloDefault = m => m.media ? m.media[0] : (m.purge && state.purgeLocked.film ? 'serie' : 'film');   // mutagène qui ne se pose que d'un côté à la fois
const targetOf  = m => { const t = state.target[m.id] ?? (m.media || m.noBoth ? soloDefault(m) : 'both'); return t === 'both' && (m.media || m.noBoth) ? soloDefault(m) : t; };
const targetsOf = m => targetOf(m) === 'both' ? MEDIA.slice() : [targetOf(m)];
const portIndex = (id, med) => state.ports[med].findIndex(p => p && p.id === id);
const portsUsed = med => (med ? state.ports[med] : [...state.ports.serie, ...state.ports.film]).filter(Boolean).length;
const freeSlot  = med => state.ports[med].findIndex((p, i) => i < PORTS && !p);   // les ports scellés ne comptent pas
const doses     = med => state.ports[med].filter(p => p && p.id === 'purge').length;
/* Port où poser une dose de purge : la purge force aussi les ports scellés.
   D'abord un port ouvert libre, puis un port scellé, puis un port occupé (le mutagène est remplacé). */
const purgeSlot = med => {
    const P = state.ports[med], idx = [0, 1, 2];
    const pick = idx.find(i => i < PORTS && !P[i]) ?? idx.find(i => i >= PORTS && !P[i]) ?? idx.find(i => P[i] && P[i].id !== 'purge');
    return pick ?? -1;
};
const slotFor   = (m, med) => m.gold ? (AURUM ? GOLD : -1) : m.purge ? purgeSlot(med) : freeSlot(med);   // Aurum : le port doré, et lui seul
const copyParams = m => JSON.parse(JSON.stringify(paramsOf(m)));

/* Applique les mutagènes d'un groupe de ports, dans l'ordre de priorité */
function compute(ports, base, med) {
    const s = { v: { ...base }, ignored: new Set(), filters: [], hidden: null, sides: new Set(), med, sideOn: state.sideFx[med] !== false };
    ports.filter(Boolean)
        .map(p => ({ p, m: byId(p.id) }))
        .sort((x, y) => x.m.prio - y.m.prio)
        .forEach(({ p, m }) => m.apply(s, p.params));
    return s;   // s.v est la séquence visible : le décalage caché (s.hidden) n'y figure pas
}
const seq = med => compute(state.ports[med], BASE()[med], med);

/* Intégrité : même calcul que le comparateur ADN entre spécimens (adn.php),
   similarité cosinus entre l'ADN réel et la séquence mutée, ramenée de [−1, 1] à [0, 100 %].
   Un axe neutralisé compte pour 0 ; le Négatif (tout en miroir) donne 0 %. */
function integrity(s, real) {
    let dot = 0, nr = 0, nm = 0;
    AXES.forEach(a => {
        const r = real[a], m = s.ignored.has(a) ? 0 : s.v[a];
        dot += r * m; nr += r * r; nm += m * m;
    });
    if (nr === 0 || nm === 0) return nr === nm ? 100 : 0;
    return Math.round((dot / Math.sqrt(nr * nm) + 1) / 2 * 100);
}

/* ── Pistes ─────────────────────────────────────────────────────────────── */
const tracksEl = $('#mutTracks');
const tracks = AXES.map((a, i) => {
    const t = el('div', 'mut-track');
    t.style.setProperty('--i', i);
    t.dataset.axis = a;
    const ticks = [-10, -5, 0, 5, 10].map(n => `<span class="mut-bar-tick${n === 0 ? ' is-zero' : ''}" style="left:${(n + 10) * 5}%"></span>`).join('');
    t.innerHTML = `
        <div class="mut-track-name">
            <span class="mut-track-axis">${esc(C[a].name)}</span>
            <span class="mut-track-pole"></span>
        </div>
        <div class="mut-bar" aria-hidden="true">
            <span class="mut-bar-line"></span>${ticks}
            <span class="mut-bar-fill"></span>
            <span class="mut-ghost"></span>
            <span class="mut-live"></span>
            <span class="mut-preview"></span>
            <span class="mut-bar-ends"><span>${esc(C[a].neg)}</span><span>${esc(C[a].pos)}</span></span>
        </div>
        <div class="mut-track-delta"></div>`;
    t.addEventListener('mouseenter', () => { state.hot = i; t.classList.add('is-hot'); helix.hot(i); });
    t.addEventListener('mouseleave', () => { state.hot = -1; t.classList.remove('is-hot'); helix.hot(-1); });
    tracksEl.appendChild(t);
    return t;
});
const pct = v => `${(clamp(v) + 10) * 5}%`;

function renderTracks(s, real, preview = null) {
    tracks.forEach((t, i) => {
        const a = AXES[i], r = real[a], m = s.v[a], d = m - r, ign = s.ignored.has(a);
        const prevX = t.style.getPropertyValue('--x');
        t.style.setProperty('--x', pct(m));
        t.querySelector('.mut-ghost').style.left = pct(r);
        const live = t.querySelector('.mut-live');
        live.style.left = pct(m);
        live.style.setProperty('--c', d > 0.05 ? 'var(--mut-pos)' : d < -0.05 ? 'var(--mut-neg)' : 'var(--text-main)');
        live.style.setProperty('--glow', Math.abs(d) > 0.05 ? (d > 0 ? 'rgba(184,167,231,.55)' : 'rgba(232,192,122,.55)') : 'transparent');

        const fill = t.querySelector('.mut-bar-fill');
        fill.style.setProperty('--from', pct(Math.min(r, m)));
        fill.style.setProperty('--len', `${Math.abs(clamp(m) - clamp(r)) * 5}%`);
        fill.style.setProperty('--c1', d >= 0 ? 'rgba(184,167,231,0.15)' : 'var(--mut-neg)');
        fill.style.setProperty('--c2', d >= 0 ? 'var(--mut-pos)' : 'rgba(232,192,122,0.15)');
        fill.style.setProperty('--glow', d >= 0 ? 'rgba(184,167,231,.35)' : 'rgba(232,192,122,.35)');
        fill.style.opacity = Math.abs(d) > 0.05 ? 1 : 0;

        const pole = t.querySelector('.mut-track-pole');
        if (ign)                  { pole.textContent = __('laboratoire.ignore_sequenceur'); pole.className = 'mut-track-pole'; }
        else if (Math.abs(m) < .5){ pole.textContent = __('commun.equilibre'); pole.className = 'mut-track-pole'; }
        else { pole.textContent = C[a][m > 0 ? 'pos' : 'neg']; pole.className = 'mut-track-pole ' + (m > 0 ? 'is-pos' : 'is-neg'); }

        const delta = t.querySelector('.mut-track-delta');
        if (ign) { delta.innerHTML = __('laboratoire.ignore_2'); delta.className = 'mut-track-delta'; }
        else {
            delta.innerHTML = `${Math.abs(d) > 0.05 ? fmt(d) : '0,0'}<small>${fmtV(m)}</small>`;
            delta.className = 'mut-track-delta' + (d > 0.05 ? ' is-pos' : d < -0.05 ? ' is-neg' : '');
        }
        t.classList.toggle('is-ignored', ign);

        const pv = preview && !preview.ignored.has(a) && Math.abs(preview.v[a] - m) > 0.05;
        t.classList.toggle('has-preview', !!pv);
        if (pv) t.querySelector('.mut-preview').style.left = pct(preview.v[a]);

        if (prevX && prevX !== pct(m) && !REDUCED) {
            t.classList.remove('is-shifted'); void t.offsetWidth; t.classList.add('is-shifted');
        }
    });
    tracksEl.classList.toggle('is-scrambled', !!s.hidden && !REDUCED);

    // 3 emplacements fixes (autant que de ports) : la colonne ne saute pas quand un filtre arrive
    const fEl = $('#mutFilters');
    const key = s.filters.map(f => f.text).join('|');
    if (fEl.dataset.key !== key) {
        fEl.dataset.key = key;
        fEl.innerHTML = [0, 1, 2].map(i => {
            const f = s.filters[i];
            return f ? `<span class="mut-filter-chip${f.secret ? ' is-secret' : ''}" title="${esc(f.text)}">${esc(f.text)}</span>`
                     : '<span class="mut-filter-slot" aria-hidden="true"></span>';
        }).join('');
    }
}

/* Bascule Séries / Films de l'écart génomique */
const mediaEl = $('#mutMedia');
function setView(med) {
    if (state.view === med) return;
    state.view = med;
    mediaEl.dataset.media = med;
    mediaEl.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b.dataset.media === med));
    refresh(false);
}
mediaEl.dataset.media = state.view;
mediaEl.querySelectorAll('button').forEach(b => b.addEventListener('click', () => setView(b.dataset.media)));

/* ── Intégrité (une jauge par média) ────────────────────────────────────── */
const integ = {};
document.querySelectorAll('.mut-integrity-row').forEach(row => {
    const bar = row.querySelector('.mut-integrity-bar');
    for (let i = 0; i < 20; i++) bar.appendChild(document.createElement('i'));
    integ[row.dataset.media] = { bar, out: row.querySelector('.mut-integrity-val'), shown: 100 };
});
function renderIntegrity(med, val) {
    const g = integ[med], on = Math.round(val / 5);
    [...g.bar.children].forEach((c, i) => { c.className = i < on ? 'on' + (val < 45 ? ' low' : val < 80 ? ' warn' : '') : ''; });
    const from = g.shown; g.shown = val;
    if (REDUCED || from === val) { g.out.textContent = `${val} %`; return; }
    const t0 = performance.now();
    const step = now => {
        const k = Math.min(1, (now - t0) / 600), e = 1 - Math.pow(1 - k, 3);
        g.out.textContent = `${Math.round(from + (val - from) * e)} %`;
        if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

/* ── Hélice du profil ───────────────────────────────────────────────────────
   Mêmes calques que components/adn-chart.php : fond, reflets (blend hue) puis barres.
   Barres de gauche = séries, de droite = films. Chaque demi-barreau prend la variante
   positif / negatif / null de la valeur mutée ; un changement de variante se fait en fondu,
   axe après axe du haut vers le bas, avec un éclair sur la barre qui change. */
const helix = (() => {
    const wrap = $('#mutHelixWrap'), dna = $('#mutDna');
    const refL = $('#mutDnaReflets'), barL = $('#mutDnaBars'), tag = $('#mutDnaTag');
    // centre vertical de chaque barreau dans l'image (mesuré sur les PNG, en % de la hauteur)
    const ROW_Y = { complexite: 27.4, previsibilite: 33.5, intensite: 39.8, malaise: 46.3, stylisation: 52.8, dynamique: 59.3, depaysement: 65.7, coherence: 71.9 };
    const EXC = 'coherence';
    const NORMAL = AXES.filter(a => a !== EXC);
    const url = (kind, variant, axis, media) => {
        const key = kind === 'Barres' ? `Barres/${variant}_${axis}_${media}.png` : `Reflets/${variant}_${media}_${axis}.png`;
        return D.files[key] || '';
    };
    // ordre des calques identique au profil (Cohérence : série puis film)
    const slots = [];
    const add = (layer, kind, axis, media) => {
        const img = new Image(); img.alt = ''; img.className = 'mut-dna-img';
        img.dataset.axis = axis; img.dataset.kind = kind;
        img.style.setProperty('--row', AXES.indexOf(axis));
        layer.appendChild(img);
        slots.push({ kind, axis, media, img, variant: null });
    };
    NORMAL.forEach(a => add(refL, __('laboratoire.reflets'), a, 'film'));
    NORMAL.forEach(a => add(refL, __('laboratoire.reflets'), a, 'serie'));
    add(refL, __('laboratoire.reflets'), EXC, 'serie'); add(refL, __('laboratoire.reflets'), EXC, 'film');
    NORMAL.forEach(a => add(barL, __('laboratoire.barres'), a, 'film'));
    NORMAL.forEach(a => add(barL, __('laboratoire.barres'), a, 'serie'));
    add(barL, __('laboratoire.barres'), EXC, 'serie'); add(barL, __('laboratoire.barres'), EXC, 'film');

    // précharge les 96 variantes pour que les fondus ne clignotent pas
    Object.values(D.files).forEach(u => { const i = new Image(); i.src = u; });

    let first = true, last = { film: null, serie: null };
    const variantOf = (s, a, purged) => s.ignored.has(a) || (purged && Math.abs(s.v[a]) < 0.05) ? 'null' : s.v[a] < 0 ? 'negatif' : 'positif';

    function swap(slot, variant, delay) {
        const src = url(slot.kind, variant, slot.axis, slot.media);
        slot.variant = variant;
        if (first || REDUCED) { slot.img.src = src; slot.img.hidden = !src; return; }
        const old = slot.img, next = old.cloneNode();
        next.src = src; next.hidden = !src;
        next.style.opacity = '0';
        old.after(next);
        slot.img = next;
        setTimeout(() => {
            const flash = slot.kind === 'Barres'
                ? [{ opacity: 0, filter: 'brightness(3) saturate(0.4)', transform: 'scaleX(0.92)' },
                   { opacity: 1, filter: 'brightness(1.8)', transform: 'scaleX(1.03)', offset: 0.35 },
                   { opacity: 1, filter: 'none', transform: 'none' }]
                : [{ opacity: 0 }, { opacity: 1 }];
            next.animate(flash, { duration: 620, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' })
                .finished.then(() => { next.style.opacity = ''; next.getAnimations().forEach(x => x.cancel()); });
            old.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 380, fill: 'forwards' }).finished.then(() => old.remove());
        }, delay);
    }

    function set(sFilm, sSerie, purged = {}) {
        const changedRows = new Set();
        slots.forEach(slot => {
            const s = slot.media === 'film' ? sFilm : sSerie;
            const v = variantOf(s, slot.axis, !!purged[slot.media]);
            if (v !== slot.variant) { changedRows.add(slot.axis); swap(slot, v, AXES.indexOf(slot.axis) * 55); }
            slot.img.classList.toggle('is-ignored', s.ignored.has(slot.axis));
        });
        last = { film: sFilm, serie: sSerie };
        if (changedRows.size && !first) pulseRows([...changedRows]);
        first = false;
        if (state.hot >= 0) hot(state.hot);
    }

    // anneau lumineux sur la hauteur des barreaux qui ont changé
    function pulseRows(axes) {
        if (REDUCED) return;
        axes.forEach(a => {
            const r = el('span', 'mut-dna-pulse');
            r.style.top = ROW_Y[a] + '%';
            r.style.animationDelay = AXES.indexOf(a) * 55 + 'ms';
            dna.appendChild(r);
            setTimeout(() => r.remove(), 1200 + AXES.indexOf(a) * 55);
        });
    }

    function hot(i) {
        dna.classList.toggle('has-hot', i >= 0);
        dna.querySelectorAll('.mut-dna-img').forEach(img => img.classList.toggle('is-hot', i >= 0 && img.dataset.axis === AXES[i]));
        if (i < 0 || !last.film) { tag.classList.remove('is-on'); return; }
        const a = AXES[i];
        const val = s => s.ignored.has(a) ? __('laboratoire.ignore_3') : fmtV(s.v[a]);
        tag.style.top = ROW_Y[a] + '%';
        tag.innerHTML = `<b>${esc(C[a].short)}</b><span>${__('laboratoire.serie', {serie: val(last.serie)})}</span><span>${__('laboratoire.films', {film: val(last.film)})}</span>`;
        tag.classList.add('is-on');
    }

    function glitch() {
        if (REDUCED) return;
        wrap.classList.remove('is-glitch'); void wrap.offsetWidth; wrap.classList.add('is-glitch');
    }
    function boot() { dna.classList.add('is-booted'); setTimeout(() => dna.classList.add('is-settled'), REDUCED ? 0 : 1400); }
    function strain(name) { dna.dataset.strain = name; }
    return { set, hot, glitch, boot, strain };
})();

/* ── Journal ────────────────────────────────────────────────────────────── */
const logEl = $('#mutLog');
function log(msg, kind = '') {
    const line = el('div', `mut-log-line ${kind ? 'is-' + kind : ''}`);
    const time = new Date().toLocaleTimeString('fr-FR');
    line.innerHTML = `<time>${time}</time><span class="mut-log-msg"></span>`;
    logEl.appendChild(line);
    while (logEl.children.length > 6) logEl.firstElementChild.remove();
    const span = line.querySelector('.mut-log-msg');
    if (REDUCED) { span.textContent = msg; return; }
    let k = 0;
    const tick = () => { k += 2; span.textContent = msg.slice(0, k); if (k < msg.length) setTimeout(tick, 14); };
    tick();
}

/* ── Ports ──────────────────────────────────────────────────────────────── */
const portCols = { serie: $('#mutPortsSerie'), film: $('#mutPortsFilm') };
const portEls = {};
MEDIA.forEach(med => {
    portEls[med] = (AURUM ? [0, 1, 2, GOLD] : [0, 1, 2]).map(i => {
        const p = el('div', i === GOLD ? 'mut-port is-gold' : 'mut-port');
        p.dataset.media = med; p.dataset.slot = i;
        portCols[med].appendChild(p);
        return p;
    });
});

// durée restante en toutes lettres : « 23 h 59 »
const hLeft = until => { const [h, m] = hhmm(until).split(':'); return `${+h} h ${m}`; };
const hhmm = until => {
    const left = Math.max(0, until - Date.now());
    return `${String(Math.floor(left / 36e5)).padStart(2, '0')}:${String(Math.floor(left / 6e4) % 60).padStart(2, '0')}`;
};
function timerText(p, med) {
    if (p.id === 'purge') return 'DOSE';
    return state.applied[med] ? hhmm(state.appliedUntil[med]) : __('laboratoire.pret');
}

function renderPorts() {
    // cible mise en avant pendant un réglage ou un glisser-déposer
    const om = state.open ? byId(state.open) : null;
    const want = {};
    if (state.drag && state.drag.med != null) want[state.drag.med] = state.drag.slot;
    else if (om && !om.expr) targetsOf(om).forEach(med => { if (om.purge || portIndex(om.id, med) < 0) want[med] = slotFor(om, med); });

    // côté refusé par le mutagène tenu ou ouvert (Dose courte, Polarité : films seulement) : grisé
    const ref = dnd.mutagen() || (om && !om.expr ? om : null);
    MEDIA.forEach(med => {
        portCols[med].classList.toggle('is-disallowed', !!ref && !canGo(ref, med));
        portCols[med].classList.toggle('is-applied', state.applied[med]);
    });

    MEDIA.forEach(med => portEls[med].forEach((pe, i) => {
        const p = state.ports[med][i];
        if (pe.classList.contains('is-draining')) return;
        // port scellé : s'ouvre en montant en niveau, sans dire quand ; seule une dose de purge peut y entrer
        const sealed = i >= PORTS && i !== GOLD && !p;
        pe.classList.toggle('is-sealed', sealed);
        if (sealed) {
            pe.classList.remove('is-full', 'is-purge');
            pe.classList.toggle('is-target', want[med] === i);
            if (pe.dataset.id !== 'sealed') {
                pe.dataset.id = 'sealed'; pe.title = __('laboratoire.port_scelle_sequence_incomplete');
                pe.innerHTML = `${LOCK}<span class="mut-sr">${__('laboratoire.port_scelle', {med: MEDIA_LABEL[med], x: i + 1})}</span>`;
            }
            return;
        }
        pe.classList.toggle('is-full', !!p);
        pe.classList.toggle('is-purge', !!p && p.id === 'purge');
        pe.classList.toggle('is-target', want[med] === i);
        if (!p) {
            if (pe.dataset.id !== '') {
                pe.dataset.id = ''; pe.title = i === GOLD ? __('laboratoire.port_dore_mutagenes_aurum_seulement') : '';
                pe.innerHTML = `<span class="mut-port-empty" aria-hidden="true"></span><span class="mut-sr">${i === GOLD ? __('laboratoire.port_dore_libre', {med: MEDIA_LABEL[med]}) : __('laboratoire.port_libre', {med: MEDIA_LABEL[med], x: i + 1})}</span>`;
            }
            return;
        }
        const m = byId(p.id);
        if (pe.dataset.id !== p.id) {
            pe.dataset.id = p.id;
            pe.title = `${m.code} ${m.name} : ${m.param(p.params)}`;
            pe.dataset.fam = m.fam;
            if (m.purge) pe.dataset.purge = ''; else delete pe.dataset.purge;
            pe.innerHTML = `
                <span class="mut-port-fluid"></span>
                <span class="mut-vial" data-fam="${m.fam}" aria-label="${m.code}, ${esc(m.name)}">${MOL(m.id)}</span>
                <span class="mut-port-code">${m.code}</span>
                <span class="mut-port-timer" title="${esc(DURATION)}"></span>
                <button type="button" class="mut-eject" aria-label="${__('laboratoire.retirer', {code: m.code, med: MEDIA_SIDE[med]})}">
                    <svg viewBox="0 0 12 12" width="10" height="10" aria-hidden="true"><path d="M3 3l6 6M9 3l-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </button>`;
            pe.querySelector('.mut-eject').addEventListener('click', () => eject(med, i));
        }
        pe.querySelector('.mut-port-timer').textContent = timerText(p, med);
    }));
    const hud = med => doses(med) ? __('laboratoire.purge_3', {med: doses(med)}) : `${state.ports[med].filter((p, i) => p && i !== GOLD).length}/${PORTS}`;
    $('#mutHudSerie').textContent = hud('serie');
    $('#mutHudFilm').textContent  = hud('film');
    $('#mutReset').disabled = portsUsed() === 0;
}
setInterval(() => {
    MEDIA.forEach(med => state.ports[med].forEach((p, i) => {
        const tEl = p && portEls[med][i].querySelector('.mut-port-timer'); if (tEl) tEl.textContent = timerText(p, med);
    }));
    renderAction();
}, 1000 * 20);

/* ── Glisser-déposer ────────────────────────────────────────────────────────
   Souris : le glisser démarre après 5 px. Tactile : appui long (250 ms), pour laisser défiler la réserve.
   Cibles : un port précis, la colonne de ports d'un média (premier libre) ou une moitié de l'hélice.
   Déposer sur un port occupé remplace le mutagène qui s'y trouve. Échap annule. */
const dnd = (() => {
    let d = null, raf = 0, scrollRaf = 0;
    const api = { justDropped: false, bind, mutagen: () => (d && d.active ? d.m : null) };

    function bind(head, m) {
        head.addEventListener('pointerdown', e => {
            if (e.button !== 0 || d || MEDIA.every(med => !canGo(m, med))) return;
            d = { m, head, id: e.pointerId, x0: e.clientX, y0: e.clientY, x: e.clientX, y: e.clientY, gx: e.clientX, gy: e.clientY, vx: 0, active: false, touch: e.pointerType === 'touch', timer: 0 };
            if (d.touch) d.timer = setTimeout(() => d && start(), 250);
            document.addEventListener('pointermove', move);
            document.addEventListener('pointerup', up);
            document.addEventListener('pointercancel', cancel);
        });
        head.addEventListener('contextmenu', e => { if (d) e.preventDefault(); });
    }

    function start() {
        if (!d || d.active) return;
        d.active = true;
        d.prevView = state.view;
        d.from = d.head.getBoundingClientRect();
        try { d.head.setPointerCapture(d.id); } catch (_) {}
        const g = el('div', 'mut-drag', `<span class="mut-capsule-in" data-fam="${d.m.fam}"${d.m.purge ? ' data-purge' : ''}>${MOL(d.m.id)}</span><span class="mut-drag-name"><b>${d.m.code}</b> ${esc(d.m.name)}</span>`);
        document.body.appendChild(g);
        d.ghost = g;
        if (navigator.vibrate && d.touch) navigator.vibrate(12);
        document.body.classList.add('mut-dragging');
        $('#mutPanel').classList.add('is-dragging');
        g.animate([{ transform: `translate(${d.x - 17}px, ${d.y - 17}px) scale(0.4)`, opacity: 0 }, { transform: `translate(${d.x - 17}px, ${d.y - 17}px) scale(1)`, opacity: 1 }], { duration: REDUCED ? 1 : 180, easing: 'cubic-bezier(0.34, 1.36, 0.64, 1)' });
        d.gx = d.x; d.gy = d.y;
        loop();
        autoScroll();
    }

    // le fantôme suit le pointeur avec un peu d'inertie et s'incline selon la vitesse
    function loop() {
        if (!d || !d.active) return;
        const k = REDUCED ? 1 : 0.32;
        const nx = d.gx + (d.x - d.gx) * k, ny = d.gy + (d.y - d.gy) * k;
        d.vx = d.vx * 0.8 + (nx - d.gx) * 0.2;
        d.gx = nx; d.gy = ny;
        const tilt = REDUCED ? 0 : Math.max(-18, Math.min(18, d.vx * 2.2));
        const sc = d.over ? 1.12 : 1;
        d.ghost.style.transform = `translate(${d.gx - 17}px, ${d.gy - 17}px) rotate(${tilt}deg) scale(${sc})`;
        raf = requestAnimationFrame(loop);
    }

    function autoScroll() {
        if (!d || !d.active) return;
        const edge = 70, y = d.y, h = innerHeight;
        const v = y < edge ? -(edge - y) / 4 : y > h - edge ? (y - (h - edge)) / 4 : 0;
        if (v) { window.scrollBy(0, v); hitTest(); }
        scrollRaf = requestAnimationFrame(autoScroll);
    }

    function hitTest() {
        const hit = document.elementFromPoint(d.x, d.y);
        let target = null;
        const port = hit && hit.closest('.mut-port');
        const col  = hit && hit.closest('.mut-port-col');
        const dna  = hit && hit.closest('.mut-dna, .mut-helix');
        if (port) target = { med: port.dataset.media, slot: +port.dataset.slot };
        else if (col) target = { med: col.dataset.media, slot: slotFor(d.m, col.dataset.media) };
        else if (dna) {
            const r = $('#mutDna').getBoundingClientRect();
            const med = d.x < r.left + r.width / 2 ? 'serie' : 'film';
            target = { med, slot: slotFor(d.m, med) };
        }
        if (target) {
            const occ = state.ports[target.med][target.slot];
            const ok = canGo(d.m, target.med) && target.slot >= 0
                && (d.m.gold ? target.slot === GOLD                  // Aurum : le port doré seulement
                   : d.m.purge ? !(occ && occ.id === 'purge') && target.slot !== GOLD   // la purge force les ports scellés, pas deux doses au même endroit
                              : target.slot < PORTS);                 // les autres mutagènes n'entrent pas dans un port scellé
            if (!ok) target = null;
        }
        const key = target ? `${target.med}:${target.slot}` : '';
        if (key === d.key) return;
        d.key = key; d.over = target;
        state.drag = target ? { ...target } : { med: null };
        MEDIA.forEach(med => portCols[med].classList.toggle('is-over', !!target && target.med === med));
        if (target) setView(target.med);
        d.ghost.classList.toggle('is-over', !!target);
        d.ghost.classList.toggle('is-replace', !!target && !!state.ports[target.med][target.slot]);
        refresh(false);
    }

    function move(e) {
        if (!d || e.pointerId !== d.id) return;
        d.x = e.clientX; d.y = e.clientY;
        if (!d.active) {
            const dist = Math.hypot(d.x - d.x0, d.y - d.y0);
            if (d.touch) { if (dist > 10) cancel(); return; }       // le doigt bouge avant l'appui long : on laisse défiler
            if (dist > 5) start(); else return;
        }
        e.preventDefault();
        hitTest();
    }

    function finish() {
        cancelAnimationFrame(raf); cancelAnimationFrame(scrollRaf);
        clearTimeout(d && d.timer);
        document.removeEventListener('pointermove', move);
        document.removeEventListener('pointerup', up);
        document.removeEventListener('pointercancel', cancel);
        document.body.classList.remove('mut-dragging');
        $('#mutPanel').classList.remove('is-dragging');
        MEDIA.forEach(med => portCols[med].classList.remove('is-over', 'is-disallowed'));
        state.drag = null;
    }

    function up(e) {
        if (!d || e.pointerId !== d.id) return;
        if (!d.active) { finish(); d = null; return; }          // simple clic : le bouton ouvre le réglage
        const { m, over, ghost } = d;
        api.justDropped = true; setTimeout(() => { api.justDropped = false; }, 0);
        const cur = d;
        finish();
        d = null;
        if (over) {
            const params = copyParams(m);
            const pe = portEls[over.med][over.slot];
            const gr = ghost.getBoundingClientRect();
            ghost.remove();
            const cap = el('div', 'mut-capsule', MOL(m.id)); cap.dataset.fam = m.fam; if (m.purge) cap.dataset.purge = '';
            cap.style.left = `${gr.left + gr.width / 2 - 15}px`; cap.style.top = `${gr.top + gr.height / 2 - 15}px`;
            document.body.appendChild(cap);
            const go = REDUCED ? Promise.resolve(cap.remove()) : flyCapsule(m, gr, pe, 0, cap);
            go.then(() => {
                land(m, over.med, over.slot, params);
                helix.glitch();
                rebuildOpen();
                refresh(true);
            });
        } else {
            // rien sous le doigt : la capsule retourne dans la réserve
            const back = cur.head.getBoundingClientRect();
            const anim = ghost.animate([
                { transform: ghost.style.transform, opacity: 1 },
                { transform: `translate(${back.left + 17}px, ${back.top + back.height / 2 - 17}px) scale(0.5)`, opacity: 0 },
            ], { duration: REDUCED ? 1 : 340, easing: 'cubic-bezier(0.65, 0, 0.35, 1)', fill: 'forwards' });
            anim.finished.then(() => ghost.remove());
            setView(cur.prevView);
            refresh(false);
        }
    }

    function cancel() {
        if (!d) return;
        const cur = d;
        finish();
        d = null;
        if (cur.active) {
            cur.ghost.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 160, fill: 'forwards' }).finished.then(() => cur.ghost.remove());
            setView(cur.prevView);
            refresh(false);
        }
    }

    // pendant un glisser tactile, on empêche la page de défiler
    document.addEventListener('touchmove', e => { if (d && d.active) e.preventDefault(); }, { passive: false });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && d && d.active) cancel(); });
    return api;
})();

/* ── Réserve ────────────────────────────────────────────────────────────── */
const reserveEl = $('#mutReserve');
const tabsEl = $('#mutTabs');
FAMILIES.forEach(f => {
    const b = el('button', 'mut-tab', esc(f.label));
    b.type = 'button';
    if (f.title) { b.title = f.title; b.setAttribute('aria-label', f.title); b.dataset.fam = f.value; }
    b.setAttribute('aria-pressed', f.value === state.family);
    b.addEventListener('click', () => {
        state.family = f.value;
        tabsEl.querySelectorAll('.mut-tab').forEach(x => x.setAttribute('aria-pressed', x === b));
        let n = 0;
        itemEls.forEach(({ m, node }) => {
            const show = f.value === 'all' || m.fam === f.value || m.purge;   // la purge reste toujours en bas
            node.hidden = !show;
            if (show) { node.style.setProperty('--i', n++); node.style.animation = 'none'; void node.offsetWidth; node.style.animation = ''; }
        });
    });
    tabsEl.appendChild(b);
});

const lockOf   = m => m.purge ? null : !lvlOk(m) ? 'seq' : (itemOf(m).lock === 'badge' || !m.unlocked()) ? 'badge' : (m.soon || itemOf(m).lock === 'soon') ? 'soon' : null;
const isLocked = m => lockOf(m) ? 1 : 0;
const itemEls = CATALOG.filter(m => !m.hidden)
    // purge tout en bas ; au-dessus, les mutagènes disponibles d'abord, puis par famille et par code
    .sort((x, y) => (!!x.purge - !!y.purge)
        || (isLocked(x) - isLocked(y))
        || FAM_ORDER.indexOf(x.fam) - FAM_ORDER.indexOf(y.fam) || x.code.localeCompare(y.code))
    .map((m, i) => {
    // verrou : niveau de séquence d'abord (sans le révéler), puis badge, puis mutagène pas encore prêt
    const lock = lockOf(m);
    const unlocked = !lock;
    const draggable = unlocked && !m.expr;
    const node = el('div', `mut-item${unlocked ? '' : ' is-locked'}${draggable ? ' is-draggable' : ''}`);
    node.dataset.fam = m.fam; node.dataset.id = m.id;
    if (m.purge) node.dataset.purge = '';
    node.style.setProperty('--i', i);
    const head = el(unlocked ? 'button' : 'div', 'mut-item-head');
    if (unlocked) { head.type = 'button'; head.setAttribute('aria-expanded', 'false'); head.setAttribute('aria-controls', `mutCfg_${m.id}`); }
    head.innerHTML = `
        <span class="mut-glyph" data-fam="${m.fam}">${MOL(m.id)}${unlocked ? '' : `<span class="mut-glyph-lock">${LOCK}</span>`}</span>
        <span>
            <span class="mut-item-code">${m.code}</span><span class="mut-item-name">${esc(m.name)}</span>
            <span class="mut-item-effect" style="display:block">${esc(m.effect)}</span>
            ${m.side ? `<span class="mut-item-side">${__('laboratoire.effet_secondaire', {side: esc(m.side)})}</span>` : ''}
            ${lock === 'seq' ? `<span class="mut-item-seq"><span class="mut-seq-bar" aria-hidden="true"><i style="width:${Math.round((itemOf(m).progress ?? 0) * 100)}%"></i></span>${__('laboratoire.sequence_incomplete')}</span><span class="mut-item-cond">${__('laboratoire.continuez_noter_commenter_completer')}</span>` : ''}
            ${lock === 'badge' && m.cond ? `<span class="mut-item-cond">${__('laboratoire.deblocage', {cond: esc(m.cond)})}</span>` : ''}
            ${lock === 'soon' ? ('<span class="mut-item-cond">' + __('laboratoire.cours_synthese') + '</span>') : ''}
        </span>
        <span class="mut-item-state">${lock === 'soon' ? __('commun.bientot') : lock ? __('laboratoire.verrouille') : ''}</span>`;
    node.appendChild(head);
    if (unlocked) {
        const cfg = el('div', 'mut-config');
        cfg.id = `mutCfg_${m.id}`;
        cfg.innerHTML = '<div class="mut-config-inner"><div class="mut-config-body"></div></div>';
        cfg.inert = true;   // replié : rien de focusable à l'intérieur
        node.appendChild(cfg);
        head.addEventListener('click', () => { if (dnd.justDropped) return; toggleOpen(m.id); });
    }
    if (draggable) dnd.bind(head, m);
    reserveEl.appendChild(node);
    return { m, node, head, unlocked };
});
$('#mutReserveCount').textContent = __('laboratoire.sur_disponibles', {unlocked: itemEls.filter(x => x.unlocked).length, itemEls: itemEls.length});

function updateItemStates() {
    itemEls.forEach(({ m, node, unlocked }) => {
        if (!unlocked) return;
        const st = node.querySelector('.mut-item-state');
        const on = MEDIA.filter(med => portIndex(m.id, med) >= 0);
        const exprOn = m.expr && (m.id === 'mrk' ? !!state.expr.mrk : state.expr.stn !== 'native');
        if (m.purge) {
            const parts = MEDIA.map(med => state.purgeLocked[med] ? `${MEDIA_LABEL[med]} 30 j` : doses(med) ? `${MEDIA_LABEL[med]} ${doses(med)}/3` : '').filter(Boolean);
            const dosing = MEDIA.some(med => doses(med));
            st.textContent = parts.join(', '); st.className = 'mut-item-state' + (dosing ? ' is-danger' : '');
            node.classList.toggle('is-spent', MEDIA.every(med => state.purgeLocked[med]));
            return;
        }
        if (on.length)     { st.textContent = on.length === 2 ? __('laboratoire.series_films') : MEDIA_LABEL[on[0]]; st.className = 'mut-item-state is-active'; }
        else if (exprOn)   { st.textContent = __('laboratoire.exprime'); st.className = 'mut-item-state is-active'; }
        else               { st.textContent = m.expr ? __('laboratoire.sans_port') : ''; st.className = 'mut-item-state'; }
    });
}

function closeAll() {
    state.open = null;
    itemEls.forEach(({ node, head, unlocked }) => { if (unlocked) { node.classList.remove('is-open'); head.setAttribute('aria-expanded', 'false'); node.querySelector('.mut-config').inert = true; } });
}
function toggleOpen(id) {
    const prev = state.open;
    state.open = prev === id ? null : id;
    itemEls.forEach(({ m, node, head, unlocked }) => {
        if (!unlocked) return;
        const open = m.id === state.open;
        node.classList.toggle('is-open', open);
        head.setAttribute('aria-expanded', open);
        node.querySelector('.mut-config').inert = !open;
        if (open) buildConfig(m, node.querySelector('.mut-config-body'));
    });
    const om = state.open ? byId(state.open) : null;
    if (om && !om.expr && targetOf(om) !== 'both') setView(targetOf(om));
    refresh(false);
}
const rebuildOpen = () => {
    if (!state.open) return;
    const it = itemEls.find(x => x.m.id === state.open);
    buildConfig(it.m, it.node.querySelector('.mut-config-body'));
};

function chip(label, pressed, opts = {}) {
    const b = el('button', 'mut-chip', (opts.locked ? LOCK : '') + esc(label));
    b.type = 'button';
    b.setAttribute('aria-pressed', pressed);
    if (opts.locked) b.disabled = true;
    if (opts.title) b.title = opts.title;
    return b;
}

function buildConfig(m, body) {
    body.innerHTML = '';
    const p = paramsOf(m);
    const rebuild = () => { buildConfig(m, body); refresh(false); };

    if (m.config === 'axis') {
        const wrap = el('div', '', ('<div class="mut-config-label">' + __('laboratoire.axe_cible') + '</div>'));
        const chips = el('div', 'mut-chips');
        AXES.forEach(a => {
            const locked = m.axisLocked ? m.axisLocked(a) : false;
            const b = chip(C[a].short, p.axis === a, { locked, title: m.axisTitle ? m.axisTitle(a) : C[a].name });
            b.addEventListener('click', () => { p.axis = a; rebuild(); });
            chips.appendChild(b);
        });
        wrap.appendChild(chips); body.appendChild(wrap);
    }
    if (m.config === 'options') {
        const wrap = el('div', '', `<div class="mut-config-label">${esc(m.optLabel)}</div>`);
        const chips = el('div', 'mut-chips');
        const current = m.id === 'mrk' ? (state.expr.mrk ?? p.opt) : p.opt;
        m.options.forEach(o => {
            const title = o.locked ? __('laboratoire.deblocage_2', {cond: o.cond, progress: o.progress ? ` (${o.progress[0]} sur ${o.progress[1]})` : ''}) : '';
            const b = chip(o.label + (o.progress && o.locked ? ` ${o.progress[0]}/${o.progress[1]}` : ''), current === o.value, { locked: o.locked, title });
            b.addEventListener('click', () => { p.opt = o.value; rebuild(); });
            chips.appendChild(b);
        });
        wrap.appendChild(chips); body.appendChild(wrap);
    }
    if (m.config === 'sculpt') {
        const wrap = el('div', '', ('<div class="mut-config-label">' + __('laboratoire.reglage_axes_10_10') + '</div>'));
        const grid = el('div', 'mut-sculpt');
        AXES.forEach(a => {
            const lab = el('label');
            const id = `mutSc_${a}`;
            lab.innerHTML = `<span>${esc(C[a].short)}</span><input type="range" id="${id}" min="-10" max="10" step="0.5" value="${p.values[a]}"><output for="${id}">${fmtV(p.values[a])}</output>`;
            const input = lab.querySelector('input'), out = lab.querySelector('output');
            input.setAttribute('aria-label', `${C[a].name} : ${C[a].neg} à ${C[a].pos}`);
            input.addEventListener('input', () => { p.values[a] = +input.value; out.textContent = fmtV(p.values[a]); updateProjection(m, body); refresh(false); });
            grid.appendChild(lab);
        });
        wrap.appendChild(grid); body.appendChild(wrap);
    }

    if (m.expr) {
        const actions = el('div', 'mut-config-actions');
        const on = m.id === 'mrk' ? !!state.expr.mrk : state.expr.stn !== 'native';
        const apply = el('button', 'mut-btn mut-btn--primary', m.id === 'mrk' ? __('laboratoire.exprimer_titre') : __('laboratoire.appliquer_souche'));
        apply.type = 'button';
        apply.disabled = !p.opt || (m.id === 'mrk' ? state.expr.mrk === p.opt : state.expr.stn === p.opt);
        apply.addEventListener('click', () => expressApply(m, p));
        actions.appendChild(apply);
        if (on) {
            const off = el('button', 'mut-btn mut-btn--ghost', __('commun.retirer'));
            off.type = 'button';
            off.addEventListener('click', () => expressOff(m));
            actions.appendChild(off);
        }
        actions.appendChild(el('span', 'mut-config-note', __('laboratoire.cosmetique_occupe_aucun_port')));
        body.appendChild(actions);
        return;
    }

    if (m.purge) { buildPurgeConfig(m, body, rebuild); return; }

    // Cible : séries, films ou les deux
    const tWrap = el('div', '', ('<div class="mut-config-label">' + __('laboratoire.appliquer_sur') + '</div>'));
    const tChips = el('div', 'mut-chips');
    [['serie', __('laboratoire.series')], ['film', __('commun.films')], ['both', __('laboratoire.les_deux')]].forEach(([v, label]) => {
        const ok = v === 'both' ? !m.media : allowed(m, v);
        const busy = v === 'both' ? MEDIA.filter(sideBusy) : sideBusy(v) ? [v] : [];
        const b = chip(label, targetOf(m) === v, { locked: !ok || busy.length > 0,
            title: !ok ? __('laboratoire.ne_s_applique_qu_aux', {name: m.name, media: MEDIA_LABEL[m.media[0]].toLowerCase()}) : busy.length ? busy.map(busyText).join('. ') : '' });
        b.addEventListener('click', () => { state.target[m.id] = v; if (v !== 'both') setView(v); rebuild(); });
        tChips.appendChild(b);
    });
    tWrap.appendChild(tChips); body.appendChild(tWrap);

    body.appendChild(el('div', 'mut-projection'));
    updateProjection(m, body);

    const actions = el('div', 'mut-config-actions');
    const busyMeds = targetsOf(m).filter(sideBusy);
    const meds = targetsOf(m).filter(med => portIndex(m.id, med) < 0);
    const full = meds.filter(med => slotFor(m, med) < 0);
    const inj = el('button', 'mut-btn mut-btn--primary', __('laboratoire.injecter'));
    inj.type = 'button';
    inj.disabled = busyMeds.length > 0 || !meds.length || full.length > 0 || (m.config === 'options' && !p.opt) || (m.config === 'axis' && !p.axis);
    inj.addEventListener('click', () => inject(m, meds, inj));
    actions.appendChild(inj);
    MEDIA.forEach(med => {
        const i = portIndex(m.id, med);
        if (i < 0 || state.applied[med]) return;
        const off = el('button', 'mut-btn mut-btn--ghost', __('laboratoire.retirer_2', {med: MEDIA_SIDE[med]}));
        off.type = 'button';
        off.addEventListener('click', () => eject(med, i));
        actions.appendChild(off);
    });
    const note = busyMeds.length ? busyMeds.map(busyText).join('. ')
               : !meds.length ? __('laboratoire.deja_injecte_cible')
               : full.length ? __('laboratoire.ports_pleins_retirez_mutagene', {med: full.map(med => MEDIA_LABEL[med].toLowerCase()).join(' et ')})
               : DURATION;
    actions.appendChild(el('span', `mut-config-note${busyMeds.length || full.length || !meds.length ? ' is-warn' : ''}`, note));
    body.appendChild(actions);
}

function buildPurgeConfig(m, body, rebuild) {
    const tWrap = el('div', '', ('<div class="mut-config-label">' + __('laboratoire.adn_purger') + '</div>'));
    const tChips = el('div', 'mut-chips');
    MEDIA.forEach(med => {
        const lockedSide = state.purgeLocked[med];
        const b = chip(MEDIA_LABEL[med], targetOf(m) === med, { locked: lockedSide, title: lockedSide ? __('laboratoire.adn_deja_purge_recharge_dans_30', {med: MEDIA_LABEL[med].toLowerCase()}) : '' });
        b.addEventListener('click', () => { state.target[m.id] = med; setView(med); rebuild(); });
        tChips.appendChild(b);
    });
    tWrap.appendChild(tChips); body.appendChild(tWrap);
    const med = targetOf(m), n = doses(med);
    body.appendChild(el('div', 'mut-projection is-danger',
        `<b>${__('laboratoire.dose_3', {x: n, x2: n > 1 ? 's' : ''})}</b> ${MEDIA_SIDE[med]}.`));
    const actions = el('div', 'mut-config-actions');
    const inj = el('button', 'mut-btn mut-btn--danger', __('laboratoire.injecter_dose'));
    inj.type = 'button';
    const spent = state.purgeLocked[med];
    inj.disabled = n >= 3 || spent || state.applied[med];
    inj.addEventListener('click', () => inject(m, [med], inj));
    actions.appendChild(inj);
    actions.appendChild(el('span', 'mut-config-note', state.applied[med] ? __('laboratoire.adn_mute_reinitialisez_abord', {med: MEDIA_LABEL[med].toLowerCase()}) : spent ? __('laboratoire.adn_recharge_dans_30_jours', {med: MEDIA_LABEL[med].toLowerCase()}) : n >= 3 ? __('laboratoire.maintenez_purger_helice') : __('laboratoire.purge_force_aussi_ports_scelles')));
    body.appendChild(actions);
}

/* Séquence obtenue si m était ajouté au groupe med (dans le port slot, ou le premier libre) */
function withCandidate(m, med, slot = slotFor(m, med)) {
    if (slot < 0 || slot == null) return null;
    const ports = state.ports[med].slice();
    ports[slot] = { id: m.id, params: copyParams(m), at: Date.now() };
    return compute(ports, BASE()[med], med);
}

function updateProjection(m, body) {
    const box = body.querySelector('.mut-projection');
    if (!box) return;
    const meds = targetsOf(m);
    const lines = [];
    meds.forEach(med => {
        const tag = meds.length > 1 ? `<span class="mut-proj-media">${MEDIA_LABEL[med]}</span> ` : '';
        if (portIndex(m.id, med) >= 0) { lines.push(`${tag}<b>${__('laboratoire.en_cours')}</b> ${esc(m.param(state.ports[med][portIndex(m.id, med)].params))}`); return; }
        const now = seq(med), next = withCandidate(m, med);
        if (!next) { lines.push(__('laboratoire.aucun_port_libre', {tag: tag})); return; }
        AXES.forEach(a => {
            if (next.ignored.has(a)) { if (!now.ignored.has(a)) lines.push(`${__('laboratoire.ignore_4', {tag: tag, name: esc(C[a].name)})}`); return; }
            const d = next.v[a] - now.v[a];
            if (Math.abs(d) > 0.05) {
                const side = next.sides.has(a) && !now.sides.has(a) && m.id === 'amp';
                lines.push(`${tag}<span class="${side ? 'is-side' : ''}">${side ? __('laboratoire.effet_secondaire_2') : ''}<b>${esc(C[a].name)}</b> ${fmt(d)} → ${fmtV(next.v[a])}</span>`);
            }
        });
        next.filters.filter(f => !now.filters.some(g => g.text === f.text))
            .forEach(f => lines.push(tag + (f.secret ? __('laboratoire.axe_sera_decale_secret_revele_demain')
                : f.side ? `<span class="is-side">${__('laboratoire.effet_secondaire_3', {text: esc(f.text)})}</span>` : __('laboratoire.filtre', {text: esc(f.text)}))));
    });
    box.innerHTML = lines.length ? lines.slice(0, 7).join('<br>') + (lines.length > 7 ? `<br>${__('laboratoire.autres_changements', {lines: lines.length - 7})}` : '') : __('laboratoire.aucun_changement_visible_sequence');
}

/* ── Actions ────────────────────────────────────────────────────────────── */
// capsule qui vole d'un point de départ jusqu'à un port
function flyCapsule(m, fromRect, portEl, delay = 0, capEl = null) {
    return new Promise(res => {
        const b = portEl.getBoundingClientRect();
        const sx = fromRect.left + fromRect.width / 2, sy = fromRect.top + fromRect.height / 2;
        const cap = capEl || el('div', 'mut-capsule', MOL(m.id));
        cap.dataset.fam = m.fam; if (m.purge) cap.dataset.purge = '';
        if (!capEl) { cap.style.left = `${sx - 15}px`; cap.style.top = `${sy - 15}px`; document.body.appendChild(cap); }
        const dx = (b.left + b.width / 2) - sx, dy = (b.top + b.height / 2) - sy;
        const arc = Math.min(90, Math.hypot(dx, dy) * 0.25);
        cap.animate([
            { transform: 'translate(0,0) scale(0.7) rotate(0deg)', opacity: capEl ? 1 : 0 },
            { transform: `translate(${dx * 0.5}px, ${dy * 0.5 - arc}px) scale(1.12) rotate(-90deg)`, opacity: 1, offset: 0.5 },
            { transform: `translate(${dx}px, ${dy}px) scale(1) rotate(-180deg)`, opacity: 1 },
        ], { duration: capEl ? 380 : 640, delay, easing: 'cubic-bezier(0.65, 0, 0.35, 1)', fill: 'forwards' })
            .finished.then(() => {
                cap.animate([{ opacity: 1, transform: `translate(${dx}px, ${dy}px) scale(1)` }, { opacity: 0, transform: `translate(${dx}px, ${dy}px) scale(1.9)` }], { duration: 220, fill: 'forwards' })
                    .finished.then(() => cap.remove());
                res();
            });
    });
}

function land(m, med, slot, params) {
    const p = { id: m.id, params, at: Date.now() };
    const prev = state.ports[med][slot];
    state.ports[med][slot] = p;
    const pe = portEls[med][slot];
    pe.dataset.id = '';
    if (!REDUCED) { pe.classList.remove('is-filling'); void pe.offsetWidth; pe.classList.add('is-filling'); }
    if (prev) log(__('laboratoire.remplace', {code: byId(prev.id).code, med: MEDIA_SIDE[med]}), 'info');
    log(__('laboratoire.injecte', {code: m.code, med: MEDIA_SIDE[med], params: m.param(params)}), 'pos');
    api({ action: 'set', media: med, slot, id: m.id, params });
    const sd = state.ports[med].some(q => q && q.id === 'cat') ? '3' : '2';
    if (m.id === 'amp' && state.sideFx[med]) log(__('laboratoire.effet_secondaire_4', {name: C[SIDE[params.axis]].name, axis: ampDir(params.axis) > 0 ? '−' : '+', sd: sd}), 'warn');
    else if (m.side && m.id !== 'amp' && state.sideFx[med]) log(__('laboratoire.effet_secondaire', {side: m.side}), 'warn');
}

// injection depuis le réglage : un port libre par média ciblé
async function inject(m, meds, fromEl) {
    meds = meds.filter(med => canGo(m, med));
    if (!meds.length) return;
    const params = copyParams(m);
    const jobs = meds.map((med, k) => ({ med, slot: slotFor(m, med), k })).filter(j => j.slot >= 0);
    if (!jobs.length) return;
    if (!m.purge) closeAll();
    if (meds.length === 1) setView(meds[0]);
    refresh(false);
    if (!REDUCED && fromEl) {
        const r = fromEl.getBoundingClientRect();
        jobs.forEach(j => portEls[j.med][j.slot].classList.add('is-target'));
        await Promise.all(jobs.map(j => flyCapsule(m, r, portEls[j.med][j.slot], j.k * 140)));
    }
    jobs.forEach(j => land(m, j.med, j.slot, params));
    helix.glitch();
    if (m.purge) rebuildOpen();
    refresh(true);
}

function eject(med, i, silent = false) {
    const p = state.ports[med][i];
    if (!p || (state.applied[med] && !silent)) return Promise.resolve();
    const m = byId(p.id), pe = portEls[med][i];
    return new Promise(res => {
        const done = () => {
            pe.classList.remove('is-draining', 'is-filling');
            state.ports[med][i] = null;
            if (!silent) { log(__('laboratoire.retire', {code: m.code, med: MEDIA_SIDE[med]}), 'info'); helix.glitch(); api({ action: 'clear', media: med, slot: i }); }
            rebuildOpen();
            refresh(true);
            res();
        };
        if (REDUCED) return done();
        pe.classList.add('is-draining');
        setTimeout(done, 380);
    });
}

async function resetPorts() {
    if (!portsUsed()) return;
    if (!await api({ action: 'reset' })) return;
    // l'ADN revient à l'état pur, mais le délai de 24 h de chaque côté appliqué continue de courir
    const wasApplied = MEDIA.filter(med => state.applied[med]);
    wasApplied.forEach(med => { state.applied[med] = false; state.applyLockUntil[med] = state.appliedUntil[med]; });
    log(__('laboratoire.reinitialisation_retrait_tous'), 'info');
    for (const med of MEDIA) for (let i = state.ports[med].length - 1; i >= 0; i--) if (state.ports[med][i]) { await eject(med, i, true); await new Promise(r => setTimeout(r, REDUCED ? 0 : 70)); }
    helix.glitch();
    log(__('laboratoire.sequence_reinitialisee_retour_adn'), 'info');
    wasApplied.forEach(med => log(__('laboratoire.nouvelle_mutation_possible_dans', {med: MEDIA_LABEL[med], med2: hLeft(state.applyLockUntil[med])}), 'warn'));
}

function expressApply(m, p) {
    if (m.id === 'mrk') {
        api({ action: 'phenotype', badge: p.opt });
        state.expr.mrk = p.opt;
        const line = $('#mutMarkerLine');
        line.hidden = false; line.textContent = D.badgeLabels[p.opt];
        line.style.animation = 'none'; void line.offsetWidth; line.style.animation = '';
        log(__('laboratoire.phenotype_exprime', {opt: D.badgeLabels[p.opt]}), 'pos');
    }
    rebuildOpen();
    updateItemStates();
}
function expressOff(m) {
    if (m.id === 'mrk') { state.expr.mrk = null; $('#mutMarkerLine').hidden = true; log(__('laboratoire.phenotype_retire'), 'info'); api({ action: 'phenotype', badge: null }); }
    rebuildOpen();
    updateItemStates();
}

/* ── Rafraîchissement global ────────────────────────────────────────────── */
/* Effets secondaires : un interrupteur par côté, verrouillé pendant une mutation active */
const sideFxBtns = [...document.querySelectorAll('.mut-sidefx .mut-chip')];
function renderSideFx() {
    sideFxBtns.forEach(b => {
        const med = b.dataset.media, on = state.sideFx[med] !== false;
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        b.disabled = !!state.applied[med];
        b.title = state.applied[med] ? __('laboratoire.adn_mute_reinitialisez_abord', {med: MEDIA_LABEL[med].toLowerCase()})
                : on ? __('laboratoire.effets_secondaires_actifs_cliquez', {med: MEDIA_SIDE[med]}) : __('laboratoire.effets_secondaires_coupes_cliquez', {med: MEDIA_SIDE[med]});
    });
}
sideFxBtns.forEach(b => b.addEventListener('click', async () => {
    const med = b.dataset.media, on = state.sideFx[med] === false;
    state.sideFx[med] = on;
    log(__('laboratoire.effets_secondaires_2', {on: on ? __('laboratoire.reactives') : __('laboratoire.coupes'), med: MEDIA_SIDE[med]}), on ? 'info' : 'warn');
    rebuildOpen(); refresh(true);
    await api({ action: 'side', media: med, on });
}));

function refresh(changed = true) {
    const base = BASE();
    const sNow = { serie: seq('serie'), film: seq('film') };

    // aperçu : pendant un glisser, sur la cible survolée ; sinon, pour le réglage ouvert
    let preview = null;
    if (state.drag && state.drag.med === state.view) {
        const m = dnd.mutagen();
        if (m) preview = withCandidate(m, state.view, state.drag.slot);
    } else if (!state.drag && state.open) {
        const m = byId(state.open);
        if (!m.expr && targetsOf(m).includes(state.view) && portIndex(m.id, state.view) < 0) preview = withCandidate(m, state.view);
    }
    renderTracks(sNow[state.view], base[state.view], preview);
    renderPorts();
    updateItemStates();

    const muts = mutagensUsed(), plural = muts > 1 ? 's' : '';
    const totalDoses = doses('serie') + doses('film');
    const panel = $('#mutPanel');
    panel.classList.toggle('is-mutated', muts > 0);
    const live = MEDIA.filter(med => state.applied[med]);
    $('#adnSwitchDot').classList.toggle('is-on', live.length > 0);
    $('#adnSwitchState').textContent = live.length ? __('laboratoire.mutation_active') : '';
    const left = med => hLeft(state.appliedUntil[med]).toUpperCase();
    $('#mutState').textContent =
          totalDoses ? (MEDIA.some(med => doses(med) === 3) ? __('laboratoire.purge_prete') : __('laboratoire.purge_dose_3', {doses: Math.max(doses('serie'), doses('film'))}))
        : pendingSides().length ? __('laboratoire.sequence_prete_appliquer')
        : live.length === 2 ? __('laboratoire.adn_mute_series_films', {left: left('serie'), left2: left('film')})
        : live.length ? __('laboratoire.adn_mute_encore_2', {live: MEDIA_LABEL[live[0]].toUpperCase(), live2: left(live[0])})
        : __('laboratoire.adn_pur');
    MEDIA.forEach(med => renderIntegrity(med, integrity(sNow[med], base[med])));
    renderSideFx();
    renderAction();
    if (changed) helix.set(sNow.film, sNow.serie, PURGED);
}
// mutagènes qui font une mutation : ni dose de purge, ni Aurum (un mutagène AU seul ne mute rien)
// mutagènes qui font une mutation : ni dose de purge, ni Catalyseur ou Fixateur seuls (l'Hybridation, si)
const mutagensUsed = (med) => (med ? state.ports[med] : [...state.ports.serie, ...state.ports.film]).filter(p => p && p.id !== 'purge' && (!byId(p.id).gold || byId(p.id).core)).length;
// côtés qui ont des mutagènes posés mais pas encore appliqués
const pendingSides = () => MEDIA.filter(med => mutagensUsed(med) && !sideBusy(med));

/* ── Bouton d'action, en bas de l'hélice ────────────────────────────────────
   Sans purge : « Appliquer » valide la séquence des côtés prêts (une mutation par 24 h et par ADN).
   Avec des doses de purge : l'encart se remplit de rouge, de haut en bas, une dose = un tiers ;
   à trois doses d'un côté, « Purger » s'active et se maintient enfoncé. */
const action = { btn: $('#mutAction'), label: $('#mutActionLabel'), mode: 'apply', hintUntil: 0 };
function actionMode() {
    if (state.purging) return 'purging';
    const armed = MEDIA.filter(med => doses(med) === 3);
    if (armed.length) return 'purge';
    if (MEDIA.some(med => doses(med))) return 'purge-wait';
    if (pendingSides().length) return 'apply';
    if (MEDIA.some(sideBusy)) return 'applied';
    return 'apply';
}
const purgeSides = () => MEDIA.filter(med => doses(med) === 3);
const sidesText  = sides => sides.length === 2 ? __('laboratoire.series_films_2') : sides[0] === 'film' ? __('laboratoire.les_films') : __('laboratoire.les_series');
function renderAction() {
    const mode = actionMode(), { btn, label } = action;
    action.mode = mode;
    btn.dataset.mode = mode;
    let text, enabled = false;
    if (mode === 'apply') {
        const ps = pendingSides();
        text = ps.length === 1 ? __('laboratoire.appliquer_2', {ps: ps[0] === 'film' ? __('laboratoire.les_films') : __('laboratoire.les_series')}) : __('laboratoire.appliquer');
        enabled = ps.length > 0;
    }
    else if (mode === 'applied') {
        const busy = MEDIA.filter(sideBusy);
        const one = med => state.applied[med] ? __('laboratoire.actifs', {med: hLeft(state.appliedUntil[med])}) : __('laboratoire.dans', {med: hLeft(state.applyLockUntil[med])});
        const bothCooling = busy.length === 2 && busy.every(cooling) && one('serie') === one('film');
        text = bothCooling ? __('laboratoire.nouvelle_mutation', {one: one('film')})
             : busy.length === 2 ? (busy.every(med => state.applied[med]) ? __('laboratoire.series_films_3', {serie: hLeft(state.appliedUntil.serie), film: hLeft(state.appliedUntil.film)}) : __('laboratoire.series_films_4', {one: one('serie'), one2: one('film')}))
             : state.applied[busy[0]] ? __('laboratoire.mutes_encore', {busy: MEDIA_LABEL[busy[0]], busy2: hLeft(state.appliedUntil[busy[0]])})
             : __('laboratoire.nouvelle_mutation_dans', {busy: MEDIA_LABEL[busy[0]], busy2: hLeft(state.applyLockUntil[busy[0]])});
    }
    else if (mode === 'purge-wait') {
        const med = doses('film') >= doses('serie') ? 'film' : 'serie';
        text = __('laboratoire.purge_dose_3_2', {med: MEDIA_LABEL[med].toLowerCase(), med2: doses(med)});
    }
    else if (mode === 'purge')   { text = Date.now() < action.hintUntil ? __('laboratoire.maintenez_enfonce') : __('laboratoire.purger', {purgeSides: sidesText(purgeSides())}); enabled = true; }
    else                         { text = __('laboratoire.purge_cours'); }
    if (!btn.classList.contains('is-holding')) label.textContent = text;
    btn.disabled = !enabled;
    btn.title = mode === 'apply' && !enabled ? __('laboratoire.placez_moins_mutagene_dans_port') : '';
    // remplissage rouge de chaque moitié de l'encart
    document.querySelectorAll('.mut-purge-fill').forEach(f => {
        const n = doses(f.dataset.media);
        f.style.setProperty('--k', n / 3);
        f.classList.toggle('is-on', n > 0);
        f.classList.toggle('is-armed', n === 3);
    });
}

async function applyMutation() {
    const sides = pendingSides();
    if (actionMode() !== 'apply' || !sides.length || action.btn.disabled) return;
    action.btn.disabled = true;
    const ok = await api({ action: 'apply' });
    action.btn.disabled = false;
    if (!ok) return;
    const now = Date.now();
    sides.forEach(med => {
        state.applied[med] = true;
        state.appliedAt[med] = now;
        state.appliedUntil[med] = (S.sides[med].applied_until || 0) * 1000 || now + 864e5;   // 48 h avec le Fixateur
        state.ports[med].forEach(p => { if (p) p.at = now; });
    });
    closeAll();
    helix.glitch();
    const panel = $('#mutPanel');
    panel.classList.remove('is-applying'); void panel.offsetWidth; panel.classList.add('is-applying');
    sides.forEach(med => {
        const n = mutagensUsed(med);
        log(__('laboratoire.mutation_appliquee_24_h_mutagene', {med: MEDIA_LABEL[med].toLowerCase(), x: n, x2: n > 1 ? 's' : '', med2: med === 'film' ? 'films' : __('commun.series')}), 'pos');
        state.ports[med].forEach((p, i) => { if (p) portEls[med][i].dataset.id = ''; });
    });
    refresh(false);
}

/* ── Bouton d'action : clic pour appliquer, maintien pour purger ───────── */
(() => {
    const { btn, label } = action;
    let start = 0, raf = 0, p = 0, holding = false;
    const wrap = $('#mutHelixWrap'), dnaEl = $('#mutDna');
    // la progression vit sur l'encart entier : front qui descend, glitch qui s'intensifie
    const setP = v => {
        p = v;
        wrap.style.setProperty('--hold', v);
        wrap.classList.toggle('is-purge-holding', v > 0);
        if (REDUCED || v <= 0) { dnaEl.style.translate = ''; dnaEl.style.filter = ''; wrap.style.removeProperty('--slice'); return; }
        // l'urgence monte vite : franche dès le premier quart, pleine à mi-course, puis ça empire encore
        const i = Math.min(1, Math.pow(v / 0.5, 0.8));
        const amp = 3 + i * 9 + Math.max(0, v - 0.5) * 12;
        const jolt = Math.random() < 0.3 + i * 0.6;
        dnaEl.style.translate = jolt ? `${((Math.random() - 0.5) * amp).toFixed(1)}px ${((Math.random() - 0.5) * amp * 0.45).toFixed(1)}px` : '';
        dnaEl.style.filter = jolt && i > 0.25 ? `hue-rotate(${Math.round(-25 - 35 * i)}deg) saturate(${(1.2 + i).toFixed(2)}) brightness(${(1 + Math.random() * 0.4 * i).toFixed(2)})` : '';
        wrap.style.setProperty('--urgency', i.toFixed(2));
        if (Math.random() < 0.1 + i * 0.5) wrap.style.setProperty('--slice', `${Math.round(Math.random() * 100)}%`);
        else wrap.style.removeProperty('--slice');
    };
    const tick = now => {
        if (!holding) return;
        setP(Math.min(1, (now - start) / HOLD_MS));
        if (p >= 1) { holding = false; btn.classList.remove('is-holding'); purge(purgeSides()); return; }
        raf = requestAnimationFrame(tick);
    };
    const down = e => {
        if (btn.disabled || holding || action.mode !== 'purge') return;
        if (e.type === 'keydown') { if (e.key !== ' ' && e.key !== 'Enter') return; if (e.repeat) { e.preventDefault(); return; } e.preventDefault(); }
        holding = true; start = performance.now() - p * HOLD_MS;
        btn.classList.add('is-holding');
        label.textContent = __('laboratoire.purge_cours');
        raf = requestAnimationFrame(tick);
    };
    const up = e => {
        if (!holding) return;
        if (e && e.type === 'keyup' && e.key !== ' ' && e.key !== 'Enter') return;
        holding = false; cancelAnimationFrame(raf);
        btn.classList.remove('is-holding');
        // relâché trop tôt : on rappelle qu'il faut maintenir
        if (p < 0.6) { action.hintUntil = Date.now() + 1400; setTimeout(renderAction, 1450); }
        renderAction();
        const from = p, t0 = performance.now();
        const back = now => { const k = Math.min(1, (now - t0) / 700); setP(from * (1 - k)); if (k < 1 && !holding) requestAnimationFrame(back); };
        requestAnimationFrame(back);
    };
    btn.addEventListener('pointerdown', e => { if (action.mode !== 'purge') return; try { btn.setPointerCapture(e.pointerId); } catch (_) {} down(e); });
    btn.addEventListener('pointerup', up);
    btn.addEventListener('pointercancel', up);
    btn.addEventListener('lostpointercapture', up);
    btn.addEventListener('keydown', down);
    btn.addEventListener('keyup', up);
    btn.addEventListener('click', e => { if (action.mode === 'apply') applyMutation(); else e.preventDefault(); });
    btn.addEventListener('contextmenu', e => { if (action.mode === 'purge') e.preventDefault(); });

    async function purge(sides) {
        if (!sides.length) return;
        state.purging = true;
        renderAction();
        for (const med of sides) {
            if (!await api({ action: 'purge', media: med })) { state.purging = false; setP(0); renderAction(); return; }
        }
        const panel = $('#mutPanel');
        panel.classList.remove('is-purging'); void panel.offsetWidth; panel.classList.add('is-purging');
        log(__('laboratoire.purge_effacement_adn', {sides: sidesText(sides).replace('les ', '')}), 'danger');
        await Promise.all(sides.flatMap(med => state.ports[med].map((x, i) => x ? eject(med, i, true) : null)));
        sides.forEach(med => {
            const zero = Object.fromEntries(AXES.map(a => [a, 0]));
            if (med === 'film') FILM = zero; else SERIE = zero;
            PURGED[med] = true;
        });
        AXES.forEach(a => { REAL[a] = Math.round((2 * FILM[a] + SERIE[a]) / 3 * 10) / 10; });
        state.purging = false;
        sides.forEach(med => { state.purgeLocked[med] = true; });
        if (sides.includes(targetOf(byId('purge')))) delete state.target.purge;   // le réglage bascule sur l'ADN encore purgeable
        setP(0);
        rebuildOpen();
        refresh(true);
        setTimeout(() => log(__('laboratoire.adn_remis_zero_prochaines_notes'), 'warn'), REDUCED ? 0 : 700);
    }
})();

/* ── Boutons globaux ────────────────────────────────────────────────────── */
$('#mutReset').addEventListener('click', resetPorts);

/* ── Switch ADN / Laboratoire ─────────────────────────────────────────────
   La vue sortante glisse et s'efface, l'entrante arrive de l'autre côté ; la hauteur du bloc
   s'anime de l'une à l'autre pour que la page ne saute pas. */
(() => {
    const views = $('#adnViews'), sw = $('#adnSwitch'), title = $('#adnHeadTitle');
    const TITLES = { adn: __('commun.analyse_distinctions'), lab: __('laboratoire.laboratoire_mutation_2') };
    let current = 'adn', busy = false;
    const viewEl = v => views.querySelector(`.adn-view[data-view="${v}"]`);

    function swapTitle(text) {
        if (REDUCED) { title.textContent = text; return; }
        title.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateY(-6px)' }], { duration: 160, easing: 'ease-in', fill: 'forwards' })
            .finished.then(() => {
                title.textContent = text;
                title.animate([{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 260, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' });
            });
    }

    function show(v) {
        if (v === current || busy) return;
        const from = viewEl(current), to = viewEl(v), dir = v === 'lab' ? 1 : -1;
        current = v;
        sw.dataset.view = v;
        sw.querySelectorAll('.adn-switch-btn').forEach(b => b.setAttribute('aria-pressed', b.dataset.view === v));
        swapTitle(TITLES[v]);
        if (REDUCED) { from.hidden = true; to.hidden = false; return; }

        busy = true;
        const h0 = views.offsetHeight;
        from.classList.add('is-leaving');
        to.hidden = false;
        const h1 = to.offsetHeight;
        views.classList.add('is-switching');
        views.animate([{ height: `${h0}px` }, { height: `${h1}px` }], { duration: 560, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' });
        from.animate([
            { opacity: 1, transform: 'none', filter: 'blur(0)' },
            { opacity: 0, transform: `translateX(${-28 * dir}px) scale(0.985)`, filter: 'blur(3px)' },
        ], { duration: 300, easing: 'cubic-bezier(0.65, 0, 0.35, 1)', fill: 'forwards' });
        to.animate([
            { opacity: 0, transform: `translateX(${28 * dir}px) scale(0.985)`, filter: 'blur(3px)' },
            { opacity: 1, transform: 'none', filter: 'blur(0)' },
        ], { duration: 480, delay: 140, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'backwards' })
            .finished.then(() => {
                from.hidden = true;
                from.classList.remove('is-leaving');
                from.getAnimations().forEach(a => a.cancel());
                views.classList.remove('is-switching');
                busy = false;
            });
    }
    sw.querySelectorAll('.adn-switch-btn').forEach(b => b.addEventListener('click', () => show(b.dataset.view)));
})();

/* ── Démarrage : à la première ouverture du laboratoire ─────────────────── */
refresh(true);
const panel = $('#mutPanel');
const bootIO = new IntersectionObserver(([e]) => {
    if (!e.isIntersecting) return;
    bootIO.disconnect();
    panel.classList.add('is-booted');
    helix.boot();
    const lines = [[__('laboratoire.sequenceur_ligne'), 'info'], [__('laboratoire.adn_reel_charge_axes', {AXES: AXES.length}), ''], [__('laboratoire.ports_injection_ouverts_series_films', {PORTS: PORTS * 2, PORTS2: PORTS}), '']];
    lines.forEach(([msg, k], i) => setTimeout(() => log(msg, k), REDUCED ? 0 : 250 + i * 380));
}, { threshold: 0.2 });
bootIO.observe(panel);

})();
