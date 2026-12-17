/**
 * RATE-PANEL.JS — Panneau de notation (remplace l'ancienne modale).
 *
 * Parcours : 1. appréciation globale  ->  2. critères (au moins un, sans maximum), avec pour chacun
 *   « ce film est… » (curseur, description) ET « pour vous, c'est… » (ça m'a plu / neutre / ça m'a déplu).
 * Les deux réponses sont envoyées séparément : scores[critère] (description) et prefs[critère] (goût).
 * Le radar de la colonne de gauche bouge en direct (bureau). Fin : mutation animée de l'ADN du membre.
 * Configuration injectée par components/rate-panel.php : window.ADN_RATE.
 */
(function () {
    'use strict';

    var cfg   = window.ADN_RATE;
    var panel = document.getElementById('ratePanel');
    var fiche = document.getElementById('fiche');
    if (!cfg || !panel || !fiche) return;

    var KEYS   = ['complexite', 'previsibilite', 'intensite', 'malaise', 'stylisation', 'dynamique', 'depaysement', 'coherence'];
    var LABELS = KEYS.map(function (k) { return (window.ADN_CRITERIA && window.ADN_CRITERIA[k]) ? window.ADN_CRITERIA[k].name : k; });

    var reduce = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var mobile = window.matchMedia ? window.matchMedia('(max-width: 850px)') : { matches: false };

    var q = function (sel, root) { return (root || panel).querySelector(sel); };
    var qa = function (sel, root) { return Array.prototype.slice.call((root || panel).querySelectorAll(sel)); };

    var els = {
        steps:     qa('.rate-step'),
        like:      q('#rateLike'),
        likeBox:   q('.rate-like'),
        likeValue: q('#rateLikeValue'),
        count:     q('#rateCount'),
        countLbl:  q('#rateCountLabel'),
        empty:     q('#rateEmpty'),
        label:     q('#rateStepLabel'),
        bar:       q('#rateProgress'),
        title:     q('#rateTitle'),
        submit:    q('[data-rate-submit]')
    };
    var state = { open: false, step: 1, opener: null, busy: false };
    // Critère proposé par le Séquenceur : il faut y répondre (curseur ou goût) ou dire « ne s'applique pas »
    var forced = cfg.forced || null;
    var forcedDone = !forced;

    // ── Utilitaires ─────────────────────────────────────────────────────────
    function fmt(v) {
        v = parseFloat(v) || 0;
        var s = (Math.round(v * 10) / 10).toString();
        return (v > 0 ? '+' : '') + s;
    }
    function signClass(el, v) {
        el.classList.toggle('is-pos', v > 0);
        el.classList.toggle('is-neg', v < 0);
    }
    function pop(el) {
        if (reduce) return;
        el.classList.add('pop');
        setTimeout(function () { el.classList.remove('pop'); }, 140);
    }
    function restartAnim(el) {
        el.style.animation = 'none';
        void el.offsetWidth;
        el.style.animation = '';
    }
    function toast(msg, type) {
        if (typeof window.adnToast === 'function') window.adnToast(msg, type);
    }

    var cardOf   = function (key) { return q('.rate-card[data-key="' + key + '"]'); };
    var chipOf   = function (key) { return q('.rate-chip[data-key="' + key + '"]'); };
    var sliderOf = function (key) { return q('#rate-' + key); };
    var isOn     = function (key) { return chipOf(key).classList.contains('is-on'); };
    var selected = function () { return KEYS.filter(isOn); };

    // ── Goût : « plu / neutre / déplu » ─────────────────────────────────────
    // Valeur proposée d'après l'appréciation globale : l'utilisateur la corrige en un clic.
    function suggestPref(like) { return like >= 3 ? 1 : (like <= -3 ? -1 : 0); }

    function setPref(card, value, byUser) {
        qa('.rate-pref__btn', card).forEach(function (b) {
            var on = parseInt(b.dataset.pref, 10) === value;
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        if (byUser) card.dataset.prefSet = '1';
        var suggested = !card.dataset.prefSet;
        card.classList.toggle('is-suggested', suggested);
        var hint = q('.rate-card__hint', card);
        if (hint) hint.hidden = !suggested;
    }
    function prefOf(key) {
        var on = q('.rate-pref__btn.is-on', cardOf(key));
        return on ? parseInt(on.dataset.pref, 10) : 0;
    }
    function resuggestAll() {
        var s = suggestPref(parseInt(els.like.value, 10) || 0);
        qa('.rate-card').forEach(function (card) {
            if (!card.dataset.prefSet) setPref(card, s, false);
        });
    }

    // ── Radar de gauche, en direct (bureau) ─────────────────────────────────
    var radar = { chart: null, index: -1, created: false, saved: null };

    function getChart() {
        var canvas = cfg.chartId ? document.getElementById(cfg.chartId) : null;
        return (canvas && window.Chart) ? window.Chart.getChart(canvas) : null;
    }
    function ensureDataset() {
        var chart = getChart();
        if (!chart) return null;
        radar.chart = chart;
        var ds = chart.data.datasets;
        var idx = -1;
        for (var i = 0; i < ds.length; i++) if (ds[i].label === 'Mon Analyse') { idx = i; break; }
        if (idx === -1) {
            ds.push({
                label: __('commun.mon_analyse'), data: [0, 0, 0, 0, 0, 0, 0, 0], originalData: [null, null, null, null, null, null, null, null],
                fill: true, backgroundColor: 'rgba(255,255,255,0.08)', borderColor: 'rgba(255,255,255,0.92)', borderWidth: 1.5,
                borderDash: [4, 3], pointRadius: 4, pointBackgroundColor: 'rgba(255,255,255,0.92)', pointBorderColor: 'rgba(255,255,255,0.92)'
            });
            idx = ds.length - 1;
            radar.created = true;
        } else if (!radar.saved) {
            radar.saved = { data: (ds[idx].data || []).slice(), original: (ds[idx].originalData || []).slice() };
        }
        radar.index = idx;
        return ds[idx];
    }
    function liveRadar() {
        if (mobile.matches) return;
        var ds = ensureDataset();
        if (!ds) return;
        var sel = selected();
        var vals = KEYS.map(function (k) { return isOn(k) ? parseFloat(sliderOf(k).value) : null; });
        ds.originalData = vals.slice();
        ds.data = vals.map(function (v) { return v === null ? 0 : v; });
        ds.hidden = sel.length === 0;
        radar.chart.options.animation = reduce ? false : { duration: 280 };
        radar.chart.update();
    }
    function restoreRadar() {
        if (!radar.chart || radar.index < 0) return;
        var ds = radar.chart.data.datasets;
        if (radar.created) {
            ds.splice(radar.index, 1);
        } else if (radar.saved) {
            ds[radar.index].data = radar.saved.data;
            ds[radar.index].originalData = radar.saved.original;
            ds[radar.index].hidden = false;
        }
        radar.chart.options.animation = reduce ? false : { duration: 280 };
        radar.chart.update();
        radar = { chart: null, index: -1, created: false, saved: null };
    }

    // ── Étapes ──────────────────────────────────────────────────────────────
    function goStep(n, dir) {
        els.steps.forEach(function (s) {
            var on = String(s.dataset.step) === String(n);
            s.hidden = !on;
            if (on) {
                s.classList.toggle('from-left', dir === 'back');
                restartAnim(s);
            }
        });
        state.step = n;
        if (n === 1)      { els.label.textContent = __('notation.etape_1_2'); els.bar.style.width = '50%'; }
        else if (n === 2) { els.label.textContent = __('notation.etape_2_2'); els.bar.style.width = '100%'; liveRadar(); }
        else              { els.label.textContent = __('notation.termine');       els.bar.style.width = '100%'; }
    }

    function updateLike() {
        var v = parseInt(els.like.value, 10) || 0;
        els.likeValue.textContent = fmt(v);
        signClass(els.likeValue, v);
        els.likeBox.classList.toggle('is-pos', v > 0);
        els.likeBox.classList.toggle('is-neg', v < 0);
        pop(els.likeValue);
        resuggestAll();
    }

    function updateSlider(key) {
        var s = sliderOf(key), out = q('#rate-val-' + key);
        var v = parseFloat(s.value) || 0;
        out.textContent = fmt(v);
        signClass(out, v);
        pop(out);
        liveRadar();
    }

    function updateCriteriaUi() {
        var n = selected().length;
        els.count.textContent = n;
        if (els.countLbl) els.countLbl.textContent = n > 1 ? __('notation.criteres_decrits') : __('notation.critere_decrit');
        els.empty.hidden = n > 0;
    }

    function toggleChip(key) {
        var chip = chipOf(key), card = cardOf(key);
        if (key === forced) forcedDone = true;   // le retirer vaut « ne s'applique pas »
        if (isOn(key)) {
            chip.classList.remove('is-on');
            chip.setAttribute('aria-pressed', 'false');
            card.hidden = true;
        } else {
            chip.classList.add('is-on');
            chip.setAttribute('aria-pressed', 'true');
            card.hidden = false;
            restartAnim(card);
            if (!card.dataset.prefSet) setPref(card, suggestPref(parseInt(els.like.value, 10) || 0), false);
        }
        updateCriteriaUi();
        liveRadar();
    }

    // ── Envoi ───────────────────────────────────────────────────────────────
    function submit() {
        var keys = selected();
        if (forced && isOn(forced) && !forcedDone) {
            var fc = cardOf(forced), name = q('.rate-card__title', fc).textContent;
            toast(__('notation.placez_curseur') + name + __('notation.indiquez_applique'));
            fc.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
            sliderOf(forced).focus({ preventScroll: true });
            return;
        }
        if (!keys.length) {
            toast(__('notation.choisissez_moins_critere'));
            return;
        }
        if (state.busy) return;
        state.busy = true;
        els.submit.disabled = true;

        var p = new URLSearchParams();
        Object.keys(cfg.fields || {}).forEach(function (k) { p.append(k, cfg.fields[k]); });
        p.append('action', 'rate');
        p.append('like_active', '1');
        p.append('like_score', els.like.value);
        keys.forEach(function (k) {
            p.append('active_scores[' + k + ']', '1');
            p.append('scores[' + k + ']', sliderOf(k).value);
            p.append('prefs[' + k + ']', String(prefOf(k)));
        });

        fetch(cfg.endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: p
        })
        .then(function (r) {
            // réponse reçue mais illisible (erreur serveur) : ce n'est pas un problème de réseau
            return r.text().then(function (t) {
                try { return JSON.parse(t); } catch (e) { throw { unreadable: true }; }
            });
        })
        .then(function (data) {
            if (!data || !data.success) {
                toast((data && data.message) || __('commun.erreur_survenue_veuillez_reessayer'));
                return;
            }
            showMutation(data);
        })
        .catch(function (err) {
            toast(err && err.unreadable
                ? __('notation.erreur_survenue_veuillez_reessayer')
                : __('commun.connexion_impossible_verifiez_reseau'));
        })
        .then(function () { state.busy = false; els.submit.disabled = false; });
    }

    // ── Fin : l'ADN du membre mute (même mécanique que l'ancienne modale) ────
    function showMutation(data) {
        var before = (cfg.dnaBefore && Object.keys(cfg.dnaBefore).length) ? cfg.dnaBefore : (data.dna_before || {});
        var after  = data.dna || {};
        var num = function (m, k, fallback) { return (m && m[k] !== undefined) ? parseFloat(m[k]) : fallback; };
        var beforeVals = KEYS.map(function (k) { return num(before, k, 0); });
        var afterVals  = KEYS.map(function (k, i) { return num(after, k, beforeVals[i]); });

        goStep('done');
        if (typeof window.buildMutationRadar !== 'function') return;

        var blue = 'rgba(167,199,231,0.85)', blueFill = 'rgba(167,199,231,0.12)';
        var lav  = 'rgba(184,167,231,0.9)',  lavFill  = 'rgba(184,167,231,0.18)';
        if (reduce) {
            window.buildMutationRadar('dnaMutationChart', LABELS, afterVals, lav, lavFill, 1);
            window.showDeltas(KEYS, before, after);
            return;
        }
        window.buildMutationRadar('dnaMutationChart', LABELS, beforeVals, blue, blueFill, 1200);
        var box = document.getElementById('radarContainer');
        setTimeout(function () {
            if (!box) return;
            box.classList.add('canvas-glitching');
            setTimeout(function () { box.classList.remove('canvas-glitching'); }, 400);
        }, 1000);
        setTimeout(function () {
            window.buildMutationRadar('dnaMutationChart', LABELS, afterVals, lav, lavFill, 1500);
            window.showDeltas(KEYS, before, after);
        }, 1600);
    }

    function finish() {
        // recharge la fiche sans le #noter pour afficher la note et le radar à jour
        window.location.href = window.location.pathname + window.location.search;
    }

    // ── Ouverture / fermeture ───────────────────────────────────────────────
    function setInert(on) {
        if (!mobile.matches) return;
        qa('.container > header, .container > nav, .fiche-side, .fiche-below, .movie-backdrop-blur', document).forEach(function (el) {
            if (on) el.setAttribute('inert', ''); else el.removeAttribute('inert');
        });
    }

    function open(opener) {
        if (state.open) return;
        state.open = true;
        state.opener = opener || document.activeElement;
        fiche.classList.add('is-rating');
        document.body.classList.add('is-rating');
        panel.hidden = false;
        resuggestAll();
        goStep(1);
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () { panel.classList.add('is-open'); });
        });
        try { history.pushState({ adnRate: true }, '', window.location.pathname + window.location.search + '#noter'); } catch (e) {}
        setInert(true);
        if (!mobile.matches) {
            var top = fiche.getBoundingClientRect().top + window.pageYOffset - 90;
            window.scrollTo({ top: Math.max(0, top), behavior: reduce ? 'auto' : 'smooth' });
        }
        setTimeout(function () { if (els.title) els.title.focus({ preventScroll: true }); }, reduce ? 0 : 80);
    }

    function close(fromPop) {
        if (!state.open) return;
        state.open = false;
        panel.classList.remove('is-open');
        restoreRadar();
        setInert(false);
        setTimeout(function () {
            panel.hidden = true;
            fiche.classList.remove('is-rating');
            document.body.classList.remove('is-rating');
        }, reduce ? 0 : 340);
        if (!fromPop && history.state && history.state.adnRate) { try { history.back(); } catch (e) {} }
        if (state.opener && typeof state.opener.focus === 'function') state.opener.focus({ preventScroll: true });
    }

    // ── Branchement ─────────────────────────────────────────────────────────
    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('[data-rate-open]') : null;
        if (t) { e.preventDefault(); open(t); }
    });
    panel.addEventListener('click', function (e) {
        var t = e.target;
        if (!t.closest) return;
        if (t.closest('[data-rate-close]'))  { close(); return; }
        if (t.closest('[data-rate-next]'))   { goStep(2); return; }
        if (t.closest('[data-rate-prev]'))   { goStep(1, 'back'); return; }
        if (t.closest('[data-rate-submit]')) { submit(); return; }
        if (t.closest('[data-rate-finish]')) { finish(); return; }
        if (t.closest('[data-rate-unknown]')) { if (forced && isOn(forced)) toggleChip(forced); forcedDone = true; return; }
        var chip = t.closest('.rate-chip');
        if (chip) { toggleChip(chip.dataset.key); return; }
        var pref = t.closest('.rate-pref__btn');
        if (pref) {
            var pc = pref.closest('.rate-card');
            if (pc.dataset.key === forced) forcedDone = true;
            setPref(pc, parseInt(pref.dataset.pref, 10), true);
        }
    });
    els.like.addEventListener('input', updateLike);
    KEYS.forEach(function (k) { sliderOf(k).addEventListener('input', function () { if (k === forced) forcedDone = true; updateSlider(k); }); });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !state.open) return;
        if (state.step === 'done') finish(); else close();
    });
    window.addEventListener('popstate', function () {
        if (state.open && !(history.state && history.state.adnRate)) close(true);
    });

    // État initial (valeurs déjà notées, présélections, couleurs)
    updateCriteriaUi();
    signClass(els.likeValue, parseInt(els.like.value, 10) || 0);
    els.likeBox.classList.toggle('is-pos', (parseInt(els.like.value, 10) || 0) > 0);
    els.likeBox.classList.toggle('is-neg', (parseInt(els.like.value, 10) || 0) < 0);
    KEYS.forEach(function (k) {
        var out = q('#rate-val-' + k), v = parseFloat(sliderOf(k).value) || 0;
        signClass(out, v);
    });
    qa('.rate-card').forEach(function (card) {
        if (!card.dataset.prefSet) setPref(card, suggestPref(parseInt(els.like.value, 10) || 0), false);
    });
    if (window.location.hash === '#noter') open(null);
})();
