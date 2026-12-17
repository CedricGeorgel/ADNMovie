<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * RADAR-CHART.PHP
 * Supporte deux modes : 'radar' (spider recentré) et 'sliders' (curseurs bipolaires)
 * Plage : -10 à +10, neutre à 0
 */
require_once __DIR__ . '/../functions/criteria.php';

function renderRadarChart($data_commu, $data_user = null, $polarization = 0, $id = 'movieChart', $showBadge = false, $voteCount = 0, $data_dna = null) {
    // V2 : 8 critères
    $criteria     = criteria_list('name');
    $labels_left  = criteria_list('neg');
    $labels_right = criteria_list('pos');

    $labels_json = json_encode($criteria);
    // ... le reste de la fonction reste inchangé
    $commu_json  = json_encode(array_values($data_commu));
    $user_json   = $data_user ? json_encode(array_values($data_user)) : 'null';
    $dna_json    = $data_dna  ? json_encode(array_values($data_dna))  : 'null';

    $has_data = !empty(array_filter($data_commu, fn($v) => $v != 0));
    ?>
    <div class="radar-wrapper" style="position: relative; z-index: 1;">

        <div class="radar-badges">
            <?php if ($has_data && $showBadge && (int)$voteCount >= 10): ?>
                <span class="radar-badge radar-badge--polar <?= $polarization > 1.5 ? 'radar-badge--polar-high' : '' ?>">
                    <?= $polarization > 1.5 ? __('graphiques_adn.polarisant') : __('graphiques_adn.consensus') ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="chart-view-toggle" id="toggle-<?= h($id) ?>">
            <button class="chart-tab active" onclick="switchChartView('<?= h($id) ?>', 'radar', this)" type="button">
                <?= _h('graphiques_adn.radar') ?>

            </button>
            <button class="chart-tab" onclick="switchChartView('<?= h($id) ?>', 'sliders', this)" type="button">
                <?= _h('graphiques_adn.curseurs') ?>

            </button>
        </div>

        <div class="chart-view chart-view--radar" id="view-radar-<?= h($id) ?>">
            <canvas id="<?= h($id) ?>"
                    class="radar-canvas"
                    data-labels='<?= $labels_json ?>'
                    data-commu='<?= $commu_json ?>'
                    data-user='<?= $user_json ?>'
                    data-dna='<?= $dna_json ?>'>
            </canvas>
            <button onclick="exportRadarToJPG('<?= h($id) ?>')" class="btn-export-chart" title="<?= _h('graphiques_adn.exporter_image') ?>">
                📸
            </button>
        </div>

        <div class="chart-view chart-view--sliders" id="view-sliders-<?= h($id) ?>" style="display: none;">
            <div class="bipolar-sliders">
                <?php foreach ($criteria as $i => $label):
                    $commu_raw = $data_commu[$i] ?? null;
                    $commu_val = $commu_raw !== null ? (float)$commu_raw : null;
                    $user_raw  = $data_user ? ($data_user[$i] ?? null) : null;
                    $user_val  = $user_raw !== null ? (float)$user_raw : null;

                    // Plage -10/+10 → pourcentage pour left: X%. 50 si null.
                    $commu_pct = $commu_val !== null ? (($commu_val + 10) / 20) * 100 : 50;
                    $user_pct  = $user_val !== null ? (($user_val + 10) / 20) * 100 : null;
                    $dna_raw   = $data_dna ? ($data_dna[$i] ?? null) : null;
                    $dna_val   = $dna_raw !== null ? (float)$dna_raw : null;
                    $dna_pct   = $dna_val !== null ? (($dna_val + 10) / 20) * 100 : null;
                ?>
                <div class="bipolar-row" title="<?= h($label) ?>">
                    <div class="bipolar-labels">
                        <span class="bipolar-label-left"><?= h($labels_left[$i]) ?></span>
                        <span class="bipolar-label-key"><?= h($label) ?></span>
                        <span class="bipolar-label-right"><?= h($labels_right[$i]) ?></span>
                    </div>
                    <div class="bipolar-track-wrapper">
                        <div class="bipolar-track">
                            <div class="bipolar-center-tick"></div>
                            <div class="bipolar-dot bipolar-dot--commu"
                                 style="left: <?= round($commu_pct, 2) ?>%;"
                                 data-val="<?= $commu_val === null ? 'null' : $commu_val ?>"
                                 title="<?= _h('graphiques_adn.communaute', ['commu_val' => $commu_val === null ? __('graphiques_adn.non_evalue') : ($commu_val >= 0 ? '+' : '') . $commu_val]) ?>"></div>
                            <?php if ($user_pct !== null): ?>
                            <div class="bipolar-dot bipolar-dot--user"
                                 style="left: <?= round($user_pct, 2) ?>%;"
                                 title="<?= _h('graphiques_adn.mon_analyse', ['user_val' => ($user_val >= 0 ? '+' : '') . $user_val]) ?>"></div>
                            <?php endif; ?>
                            <?php if ($dna_pct !== null): ?>
                            <div class="bipolar-dot"
                                 style="left: <?= round($dna_pct, 2) ?>%;background:#9dffb0;box-shadow:0 0 6px #9dffb088;width:8px;height:8px;"
                                 title="<?= _h('graphiques_adn.mon_adn', ['dna_val' => ($dna_val >= 0 ? '+' : '') . $dna_val]) ?>"></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="bipolar-legend">
                <span class="bipolar-legend-item">
                    <span class="bipolar-legend-dot bipolar-legend-dot--commu"></span>
                    <?= _h('graphiques_adn.moyenne_adn_movie') ?>

                </span>
                <?php if ($data_user): ?>
                <span class="bipolar-legend-item">
                    <span class="bipolar-legend-dot bipolar-legend-dot--user"></span>
                    <?= _h('graphiques_adn.mon_analyse_2') ?>

                </span>
                <?php endif; ?>
                <?php if ($data_dna): ?>
                <span class="bipolar-legend-item">
                    <span class="bipolar-legend-dot" style="background:#9dffb0;box-shadow:0 0 5px #9dffb066;"></span>
                    <?= _h('graphiques_adn.mon_adn_2') ?>

                </span>
                <?php endif; ?>
                <span class="bipolar-legend-item bipolar-legend-item--neutral">
                    <span class="bipolar-legend-tick"></span>
                    <?= _h('commun.neutre') ?>

                </span>
            </div>
        </div>

    </div>
    <?php
}