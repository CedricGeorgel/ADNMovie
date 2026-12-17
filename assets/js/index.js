document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        const canvas = document.getElementById('homeRadarDemo');
        if (!canvas || typeof Chart === 'undefined') return;
        const ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'radar',
            data: {
                labels: ['complexite','previsibilite','intensite','malaise','stylisation','dynamique','depaysement','coherence']
                    .map(function (k) { return window.adnWrapLabel ? window.adnWrapLabel(window.adnCriterionName(k)) : k; }),
                datasets: [{
                    label: __('accueil.sequence_type'),
                    data: [8, 3, 7, 4, 8, 6, 7, 5],
                    fill: true,
                    backgroundColor: 'rgba(167, 199, 231, 0.2)',
                    borderColor: '#a7c7e7',
                    borderWidth: 2,
                    pointBackgroundColor: '#a7c7e7',
                    pointBorderColor: '#050505',
                }]
            },
            options: {
                responsive: true, aspectRatio: 1,
                events: [],
                scales: { r: {
                    angleLines: { color: 'rgba(255,255,255,0.1)' },
                    grid: { color: 'rgba(255,255,255,0.1)' },
                    pointLabels: { color: 'rgba(255,255,255,0.5)', font: { size: 10, weight: '700', family: 'monospace' } },
                    ticks: { display: false, stepSize: 2 },
                    suggestedMin: 0, suggestedMax: 10
                }},
                plugins: { legend: { display: false } }
            }
        });
    }, 100);
});
