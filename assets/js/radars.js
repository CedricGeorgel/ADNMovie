/**
 * ASSETS/JS/RADARS.JS — Visualisation DNA (radars, curseurs, mutation). La notation vit dans rate-panel.js
 * Plage : -10 à +10, neutre à 0
 */

// ── Noms des critères : une seule définition (functions/criteria.php → window.ADN_CRITERIA) ──
window.adnCriterionName = function (key) {
    var c = window.ADN_CRITERIA && window.ADN_CRITERIA[key];
    return (c && c.name) || key;
};
// Les noms longs (« Ancrage dans le réel ») passent sur deux lignes dans les étiquettes du radar
window.adnWrapLabel = function (label) {
    if (typeof label !== 'string' || label.length <= 13 || label.indexOf(' ') === -1) return label;
    var mid = label.length / 2, best = -1, bestDist = 1e9;
    for (var i = 0; i < label.length; i++) {
        if (label[i] === ' ' && Math.abs(i - mid) < bestDist) { best = i; bestDist = Math.abs(i - mid); }
    }
    return best === -1 ? label : [label.slice(0, best), label.slice(best + 1)];
};

// ── Palette ───────────────────────────────────────────────────────────────────
const RADAR_COLORS = {
    commu:     '#A7C7E7',
    commuFill: 'rgba(167, 199, 231, 0.18)',
    user:      'rgba(255,255,255,0.92)',
    userFill:  'rgba(255,255,255,0.08)',
    userNull:  '#FA6B6B', // Rouge vif pour les valeurs nulles
    amber:     '#E8C07A',
    lavender:  '#B8A7E7',
    neutral:   'rgba(255,255,255,0.25)',
};

function dotColor(val) {
    if (val < 0) return RADAR_COLORS.amber;
    if (val > 0) return RADAR_COLORS.lavender;
    return RADAR_COLORS.neutral;
}

// ── Init radars ───────────────────────────────────────────────────────────────
function initRadars() {
    const isUserPage = document.body.classList.contains('page-user');

    document.querySelectorAll('.radar-canvas:not(#dnaMutationChart)').forEach(canvas => {
        const existing = Chart.getChart(canvas);
        if (existing) existing.destroy();

        const ctx       = canvas.getContext('2d');
        const labels    = JSON.parse(canvas.dataset.labels || '[]').map(window.adnWrapLabel);
        const dataCommu = JSON.parse(canvas.dataset.commu  || '[]');
        const dataUser  = canvas.dataset.user && canvas.dataset.user !== 'null'
                          ? JSON.parse(canvas.dataset.user) : null;
        const dataDna   = canvas.dataset.dna  && canvas.dataset.dna  !== 'null'
                          ? JSON.parse(canvas.dataset.dna)  : null;

        const datasets = [];

        if (dataDna) {
            datasets.push({
                label:                __('graphiques_adn.mon_adn_2'),
                data:                 dataDna,
                originalData:         [...dataDna],
                // Seul l'intérieur est coloré : ni contour, ni points
                fill:                 true,
                backgroundColor:      'rgba(157, 255, 176, 0.14)',
                borderColor:          'transparent',
                borderWidth:          0,
                pointRadius:          0,
                pointHoverRadius:     0,
                pointHitRadius:       6,
                pointBackgroundColor: 'transparent',
                pointBorderColor:     'transparent',
            });
        }

        if (dataCommu.length > 0) {
            const origDataCommu = [...dataCommu];
            // Si la donnée est nulle, on la map à 0 pour assurer le tracé géométrique au centre
            const mappedDataCommu = dataCommu.map(v => v === null ? 0 : v);

            let bgColors = RADAR_COLORS.commu;
            let borderColors = RADAR_COLORS.commu;
            let pointRadii = 3;

            if (isUserPage) {
                bgColors = dataCommu.map(v => v === null ? RADAR_COLORS.userNull : RADAR_COLORS.commu);
                borderColors = dataCommu.map(v => v === null ? RADAR_COLORS.userNull : RADAR_COLORS.commu);
                pointRadii = dataCommu.map(v => v === null ? 4 : 3);
            }

            datasets.push({
                label:                isUserPage ? __('graphiques_adn.mon_adn_2') : __('graphiques_adn.moyenne_adn_movie'),
                data:                 isUserPage ? mappedDataCommu : dataCommu,
                originalData:         origDataCommu,
                fill:                 true,
                backgroundColor:      RADAR_COLORS.commuFill,
                borderColor:          RADAR_COLORS.commu,
                borderWidth:          2,
                pointRadius:          pointRadii,
                pointBackgroundColor: bgColors,
                pointBorderColor:     borderColors,
            });
        }

        if (dataUser) {
            const origDataUser   = [...dataUser];
            const mappedDataUser = dataUser.map(v => v === null ? 0 : v);

            datasets.push({
                label:                __('commun.mon_analyse'),
                data:                 mappedDataUser,
                originalData:         origDataUser,
                fill:                 true,
                backgroundColor:      RADAR_COLORS.userFill,
                borderColor:          RADAR_COLORS.user,
                borderWidth:          1.5,
                borderDash:           [4, 3],
                pointRadius:          4,
                pointBackgroundColor: RADAR_COLORS.user,
                pointBorderColor:     RADAR_COLORS.user,
            });
        }

        new Chart(ctx, {
            type: 'radar',
            data: { labels, datasets },
            options: {
                responsive:          true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines:  { color: 'rgba(255,255,255,0.08)' },
                        grid:        { color: 'rgba(255,255,255,0.08)' },
                        pointLabels: { color: '#aaa', font: { size: 10, family: 'Inter' } },
                        ticks: {
                            display:       true,
                            stepSize:      5,
                            color:         'rgba(255,255,255,0.15)',
                            font:          { size: 8 },
                            backdropColor: 'transparent',
                            callback:      (v) => v === 0 ? '◆' : '',
                        },
                        suggestedMin: -10,
                        suggestedMax:  10,
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const origVal = ctx.dataset.originalData ? ctx.dataset.originalData[ctx.dataIndex] : ctx.raw;
                                if (origVal === null) return __('graphiques_adn.non_evalue_2', {label: ctx.dataset.label});
                                const sign = origVal > 0 ? '+' : '';
                                return ` ${ctx.dataset.label} : ${sign}${origVal}`;
                            }
                        }
                    }
                }
            }
        });
    });

}

// ── Switch vue radar / curseurs ───────────────────────────────────────────────
function switchChartView(id, mode, btn) {
    const radarView   = document.getElementById('view-radar-'   + id);
    const slidersView = document.getElementById('view-sliders-' + id);
    const tabs        = btn.closest('.chart-view-toggle').querySelectorAll('.chart-tab');

    tabs.forEach(t => t.classList.remove('active'));
    btn.classList.add('active');

    if (mode === 'radar') {
        radarView.style.display   = '';
        slidersView.style.display = 'none';
    } else {
        radarView.style.display   = 'none';
        slidersView.style.display = '';
        colorBipolarDots(id);
    }
}

// ── Colorisation dots bipolaires ──────────────────────────────────────────────
function colorBipolarDots(id) {
    const wrapper = document.getElementById('view-sliders-' + id);
    if (!wrapper) return;
    const isUserPage = document.body.classList.contains('page-user');

    wrapper.querySelectorAll('.bipolar-dot--commu').forEach(dot => {
        const rawVal = dot.dataset.val;
        let col;
        
        if (isUserPage && rawVal === 'null') {
            col = RADAR_COLORS.userNull;
        } else {
            const val = parseFloat(rawVal !== 'null' && rawVal !== undefined ? rawVal : 0);
            col = dotColor(val);
        }
        
        dot.style.background = col;
        dot.style.boxShadow  = `0 0 7px ${col}88`;
    });
}

// ── Helpers score display ─────────────────────────────────────────────────────
// ── Modal : activation au clic/touch ──────────────────────────────────────────
// ── Export JPG ────────────────────────────────────────────────────────────────
function exportRadarToJPG(canvasId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const tmp = document.createElement('canvas');
    tmp.width = canvas.width; tmp.height = canvas.height;
    const ctx = tmp.getContext('2d');
    ctx.fillStyle = '#050505';
    ctx.fillRect(0, 0, tmp.width, tmp.height);
    ctx.drawImage(canvas, 0, 0);
    const link    = document.createElement('a');
    link.download = `adn-movie-${canvasId}.jpg`;
    link.href     = tmp.toDataURL('image/jpeg', 0.9);
    link.click();
}

// ── Mutation & DNA Logic ──────────────────────────────────────────────────────
let __mutationChart     = null;
let __mutationAnimFrame = null;

window.buildMutationRadar = function(canvasId, labels, data, borderColor, bgColor, animDuration = 1200) {
    if (__mutationAnimFrame) { cancelAnimationFrame(__mutationAnimFrame); __mutationAnimFrame = null; }

    const pointColors = data.map(v => parseFloat(v) === 0 ? RADAR_COLORS.userNull : borderColor);

    if (__mutationChart) {
        const fromVals = [...__mutationChart.data.datasets[0].data];
        const toVals   = [...data];
        const start    = performance.now();

        __mutationChart.data.datasets[0].borderColor          = borderColor;
        __mutationChart.data.datasets[0].backgroundColor      = bgColor;
        __mutationChart.data.datasets[0].pointBackgroundColor = pointColors;
        __mutationChart.data.datasets[0].pointBorderColor     = pointColors;

        function animate(now) {
            const elapsed = now - start;
            const t       = Math.min(elapsed / animDuration, 1);
            const ease    = t < 0.5 ? 4*t*t*t : 1 - Math.pow(-2*t+2,3)/2;

            __mutationChart.data.datasets[0].data = fromVals.map((from, i) => from + (toVals[i] - from) * ease);
            __mutationChart.update('none');

            if (t < 1) __mutationAnimFrame = requestAnimationFrame(animate);
            else {
                __mutationChart.data.datasets[0].data = toVals;
                __mutationChart.update('none');
                __mutationAnimFrame = null;
            }
        }
        __mutationAnimFrame = requestAnimationFrame(animate);
        return;
    }

    const ctx = document.getElementById(canvasId)?.getContext('2d');
    if (!ctx) return;
    __mutationChart = new Chart(ctx, {
        type: 'radar',
        data: {
            labels: labels.map(window.adnWrapLabel),
            datasets: [{
                data, borderColor, backgroundColor: bgColor,
                borderWidth: 2, pointRadius: 3, 
                pointBackgroundColor: pointColors,
                pointBorderColor: pointColors
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, animation: false,
            scales: {
                r: {
                    min: -10, max: 10,
                    angleLines:  { color: 'rgba(255,255,255,0.07)' },
                    grid:        { color: 'rgba(255,255,255,0.07)' },
                    pointLabels: { color: '#888', font: { size: 8, family: 'inherit' } },
                    ticks:       { display: false },
                }
            },
            plugins: { legend: { display: false }, tooltip: { enabled: false } }
        }
    });
};

/**
 * Calcule et affiche les évolutions de l'ADN après un vote
 */
window.showDeltas = function(keys, dnaBefore, dnaAfter) {
    const container = document.getElementById('dnaDeltaList');
    if (!container) return;
    
    container.innerHTML = '';
    
    // V2 : Dictionnaire de correspondance
    const labelsMap = {};
    keys.forEach(k => { labelsMap[k] = window.adnCriterionName(k); });

    let hasMutation = false;

    keys.forEach(key => {
        const before = (dnaBefore && dnaBefore[key] !== undefined) ? parseFloat(dnaBefore[key]) : 0;
        const after  = (dnaAfter && dnaAfter[key] !== undefined) ? parseFloat(dnaAfter[key])
                     : (dnaBefore && dnaBefore[key] !== undefined) ? parseFloat(dnaBefore[key]) : 0;
        const diff   = after - before;

        // On n'affiche que les mutations tangibles (écart de plus de 0.1)
        if (Math.abs(diff) >= 0.1) {
            hasMutation = true;
            const isPositive = diff > 0;
            const sign  = isPositive ? '+' : '';
            const color = isPositive ? RADAR_COLORS.lavender : RADAR_COLORS.amber;
            
            const badge = document.createElement('span');
            badge.style.cssText = `
                font-size: 0.65rem;
                font-weight: 800;
                padding: 4px 8px;
                border-radius: 4px;
                background: rgba(255,255,255,0.05);
                color: ${color};
                border: 1px solid ${color}40;
                font-family: monospace;
            `;
            badge.innerHTML = `${labelsMap[key]} ${sign}${diff.toFixed(1)}`;
            container.appendChild(badge);
        }
    });

    if (!hasMutation) {
        const emptyState = document.createElement('span');
        emptyState.style.cssText = "font-size: 0.65rem; color: var(--text-dim); font-style: italic;";
        emptyState.textContent = __('graphiques_adn.aucune_mutation_structurelle');
        container.appendChild(emptyState);
    }
};

document.addEventListener('DOMContentLoaded', initRadars);