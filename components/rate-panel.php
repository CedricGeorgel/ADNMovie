<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * COMPONENTS/RATE-PANEL.PHP
 * Panneau de notation : remplace l'ancienne modale. S'affiche à la place de la colonne de droite de la
 * fiche (plein écran sur téléphone). Logique : assets/js/rate-panel.js.
 *
 * Parcours : 1. appréciation globale  ->  2. critères (au moins un, sans maximum) avec, pour chacun,
 *   « ce film est… » (description) ET « pour vous, c'est… » (ça m'a plu / neutre / ça m'a déplu).
 * Les deux réponses sont distinctes : décrire un film comme complexe ne dit pas qu'on aime la complexité.
 *
 * @param array $cfg [
 *   'kind'      => 'movie'|'tv'|'season'|'episode',
 *   'subject'   => titre affiché,
 *   'endpoint'  => URL de l'API de notation,
 *   'fields'    => champs fixes envoyés avec la note,
 *   'chartId'   => id du radar de la colonne de gauche (mise à jour en direct),
 *   'dnaBefore' => ADN actuel du membre (pour l'écran « votre ADN vient d'évoluer »),
 *   'existing'  => ['like' => ?int, 'scores' => ?array, 'prefs' => ?array],
 *   'hint'      => texte d'aide optionnel sous le titre,
 *   'forced'    => ['key', 'reason'] critère proposé par le Séquenceur (rating_axis_for), ou null,
 * ]
 */
function renderRatePanel(array $cfg): void {
    $kind     = $cfg['kind'] ?? 'movie';
    $n        = fiche_nouns($kind);
    $criteria = rate_panel_criteria();
    $existing = $cfg['existing'] ?? [];
    $scores   = is_array($existing['scores'] ?? null) ? $existing['scores'] : [];
    $prefs    = is_array($existing['prefs']  ?? null) ? $existing['prefs']  : [];
    $likeVal  = isset($existing['like']) && $existing['like'] !== '' ? (int)$existing['like'] : 0;
    $hasLike  = isset($existing['like']) && $existing['like'] !== '';
    $active   = [];
    foreach ($criteria as $k => $_) {
        if (isset($scores[$k]) && $scores[$k] !== null && $scores[$k] !== '') $active[] = $k;
    }
    // Critère proposé par le Séquenceur : présélectionné, mis en avant, avec une sortie « ne s'applique pas »
    $forced = (!empty($cfg['forced']['key']) && isset($criteria[$cfg['forced']['key']])) ? $cfg['forced'] : null;
    if ($forced && !in_array($forced['key'], $active, true)) $active[] = $forced['key'];
    $forcedWhy = [
        'user'     => __('notation.decrivez_rarement_sequence_besoin'),
        'content'  => __('notation.personne_encore_decrit') . $n['this'] . __('notation.serez_premier'),
        'rotation' => __('notation.celui_decrivez_moins'),
    ];
    $fmt = fn($v) => ($v > 0 ? '+' : '') . rtrim(rtrim(number_format((float)$v, 1, '.', ''), '0'), '.');

    $js = [
        'kind'      => $kind,
        'endpoint'  => $cfg['endpoint'] ?? 'api/api_rate.php',
        'fields'    => (object)($cfg['fields'] ?? []),
        'chartId'   => $cfg['chartId'] ?? '',
        'dnaBefore' => (object)($cfg['dnaBefore'] ?? []),
        'forced'    => $forced['key'] ?? null,
        'existing'  => [
            'like'   => $hasLike ? $likeVal : null,
            'scores' => (object)$scores,
            'prefs'  => (object)$prefs,
        ],
    ];
    ?>
    <section class="rate-panel" id="ratePanel" aria-labelledby="rateTitle" hidden>
        <div class="rate-panel__inner" id="radarContainer">

            <header class="rate-head">
                <button type="button" class="rate-back" data-rate-close><?= _h('notation.retour_fiche') ?></button>
                <p class="rate-eyebrow" id="rateStepLabel"><?= _h('notation.etape_1_2') ?></p>
                <h2 class="rate-title" id="rateTitle" tabindex="-1"><?= h($n['rate']) ?></h2>
                <p class="rate-subject"><?= h($cfg['subject'] ?? '') ?></p>
                <div class="rate-progress" aria-hidden="true"><span class="rate-progress__bar" id="rateProgress"></span></div>
            </header>

            <!-- ÉTAPE 1 — appréciation globale -->
            <div class="rate-step" data-step="1">
                <h3 class="rate-q"><?= _h('notation.avez_pense', ['x' => h($n['of'])]) ?></h3>
                <p class="rate-help"><?= _h('notation.placez_curseur_selon_ressenti_global') ?></p>
                <?php if (!empty($cfg['hint'])): ?><p class="rate-note"><?= h($cfg['hint']) ?></p><?php endif; ?>

                <div class="rate-like">
                    <output class="rate-like__value" id="rateLikeValue" for="rateLike"><?= $fmt($likeVal) ?></output>
                    <input type="range" id="rateLike" class="rate-range" min="-10" max="10" step="1"
                           value="<?= $likeVal ?>" aria-label="<?= _h('notation.appreciation_globale_moins_10_plus') ?>">
                    <div class="rate-range__labels"><span><?= _h('notation.je_deteste') ?></span><span><?= _h('notation.j_adore') ?></span></div>
                </div>

                <div class="rate-actions">
                    <button type="button" class="btn-base active" data-rate-next><?= _h('notation.continuer') ?></button>
                </div>
            </div>

            <!-- ÉTAPE 2 — critères -->
            <div class="rate-step" data-step="2" hidden>
                <h3 class="rate-q"><?= _h('notation.decrivez', ['x' => h($n['this'])]) ?></h3>
                <p class="rate-help"><?= _h('notation.decrivez_moins_critere_autant') ?></p>

                <div class="rate-chips" role="group" aria-label="<?= _h('notation.criteres') ?>">
                    <?php foreach ($criteria as $key => $c): $on = in_array($key, $active, true); ?>
                    <?php $isForced = $forced && $forced['key'] === $key; ?>
                    <button type="button" class="rate-chip<?= $on ? ' is-on' : '' ?><?= $isForced ? ' is-forced' : '' ?>" data-key="<?= h($key) ?>"
                            aria-pressed="<?= $on ? 'true' : 'false' ?>" title="<?= h($c['desc']) ?>"><?= h($c['label']) ?></button>
                    <?php endforeach; ?>
                </div>
                <p class="rate-counter" aria-live="polite"><span id="rateCount"><?= count($active) ?></span> <span id="rateCountLabel"><?= count($active) > 1 ? __('notation.criteres_decrits') : __('notation.critere_decrit') ?></span></p>

                <div class="rate-cards" id="rateCards">
                    <?php foreach ($criteria as $key => $c):
                        $on    = in_array($key, $active, true);
                        $val   = $on ? (float)$scores[$key] : 0;
                        $pref  = array_key_exists($key, $prefs) && $prefs[$key] !== null ? (int)round((float)$prefs[$key]) : null;
                    ?>
                    <section class="rate-card" data-key="<?= h($key) ?>"<?= $on ? '' : ' hidden' ?>
                             <?= $pref !== null ? 'data-pref-set="1"' : '' ?>>
                        <h4 class="rate-card__title"><?= h($c['label']) ?></h4>
                        <?php if ($forced && $forced['key'] === $key): ?>
                        <p class="rate-card__forced"><strong><?= _h('notation.propose_sequenceur') ?></strong> <?= h($forcedWhy[$forced['reason']] ?? '') ?></p>
                        <?php endif; ?>
                        <p class="rate-card__desc"><?= h($c['desc']) ?></p>

                        <p class="rate-card__q"><?= h($c['question']) ?></p>
                        <div class="rate-slider">
                            <output class="rate-slider__value" id="rate-val-<?= h($key) ?>" for="rate-<?= h($key) ?>"><?= $fmt($val) ?></output>
                            <input type="range" class="rate-range" id="rate-<?= h($key) ?>" min="-10" max="10" step="0.5"
                                   value="<?= $val ?>" aria-label="<?= _h('notation.de_a', ['x' => h($c['label']), 'x2' => h($c['question']), 'x3' => h($c['left']), 'x4' => h($c['right'])]) ?>">
                            <div class="rate-range__labels"><span><?= h($c['left']) ?></span><span><?= h($c['right']) ?></span></div>
                        </div>

                        <p class="rate-card__q"><?= h($c['likeq']) ?></p>
                        <div class="rate-pref" role="radiogroup" aria-label="<?= h($c['likeq']) ?>">
                            <?php foreach ([-1 => __('notation.ca_m_deplu'), 0 => __('commun.neutre'), 1 => __('notation.ca_m_plu')] as $pv => $plabel): ?>
                            <button type="button" class="rate-pref__btn<?= $pref === $pv ? ' is-on' : '' ?>" role="radio"
                                    aria-checked="<?= $pref === $pv ? 'true' : 'false' ?>" data-pref="<?= $pv ?>"><?= h($plabel) ?></button>
                            <?php endforeach; ?>
                        </div>
                        <p class="rate-card__hint" hidden><?= _h('notation.preselectionne_apres_appreciation') ?></p>
                        <?php if ($forced && $forced['key'] === $key): ?>
                        <button type="button" class="rate-card__unknown" data-rate-unknown><?= _h('notation.ne_s_applique_pas_a', ['x' => h($n['this'])]) ?></button>
                        <?php endif; ?>
                    </section>
                    <?php endforeach; ?>
                </div>
                <p class="rate-empty" id="rateEmpty"<?= $active ? ' hidden' : '' ?>><?= _h('notation.aucun_critere_choisi_instant') ?></p>

                <div class="rate-actions">
                    <button type="button" class="btn-base" data-rate-prev><?= _h('notation.retour') ?></button>
                    <button type="button" class="btn-base active" data-rate-submit><?= _h('notation.enregistrer_ma_note') ?></button>
                </div>
            </div>

            <!-- FIN — mutation de l'ADN -->
            <div class="rate-step" data-step="done" hidden>
                <p class="rate-eyebrow"><?= _h('notation.note_enregistree') ?></p>
                <h3 class="rate-q"><?= _h('notation.adn_vient_evoluer') ?></h3>
                <div class="rate-mutation"><canvas id="dnaMutationChart" class="radar-canvas"></canvas></div>
                <div class="rate-deltas" id="dnaDeltaList"></div>
                <div class="rate-actions">
                    <button type="button" class="btn-base active" data-rate-finish><?= _h('notation.retour_fiche_2') ?></button>
                </div>
            </div>
        </div>
    </section>
    <script>window.ADN_RATE = <?= json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <?php
}
