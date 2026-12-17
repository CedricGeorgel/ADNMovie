<?php
require_once __DIR__ . '/../functions/i18n.php';
require_once __DIR__ . '/../functions/criteria.php';
/**
 * ADN-CHART.PHP — V6
 *
 * Layout : [colonne Série] | [hélice] | [colonne Films]
 *
 * Ordre des calques hélice (bas → haut) :
 *   1. fond.png
 *   2. reflets film (mix-blend-mode: hue)
 *   3. reflets série (mix-blend-mode: hue)
 *   4. barres film
 *   5. barres série
 *   Exception Cohérence : ordre film/série inversé sur les barres ET les reflets.
 *
 * Chaque ligne affiche les deux bornes du critère (« Limpide ↔ Complexe ») : la borne
 * vers laquelle penche le membre est mise en avant, l'autre est atténuée. Le sens est donc
 * porté par le texte (et la graisse), jamais par la couleur seule.
 * Pourcentage : poids relatif du critère dans la colonne (couleur neutre).
 * « Pas de données » : critère absent de $stats_film / $stats_serie
 *
 * @param array       $data_film    Scores film  — indexé [0..7] ou associatif
 * @param array       $data_serie   Scores série — même format
 * @param float       $polarization Indice de polarisation (non affiché, conservé pour API)
 * @param string      $id           Identifiant HTML unique
 * @param bool        $showBadge    (conservé pour API, non affiché)
 * @param int         $voteCount    (conservé pour API, non affiché)
 * @param array|null  $stats_film   Détecte les critères sans données film
 * @param array|null  $stats_serie  Détecte les critères sans données série
 */
function renderAdnChart(
    array  $data_film,
    array  $data_serie   = [],
    float  $polarization = 0,
    string $id           = 'adnChart',
    bool   $showBadge    = false,
    int    $voteCount    = 0,
    ?array $stats_film   = null,
    ?array $stats_serie  = null,
    bool   $showReflets  = true,
    string $wrapperStyle = ''
): void {

    $KEYS = ['complexite', 'previsibilite', 'intensite', 'malaise',
             'stylisation', 'dynamique', 'depaysement', 'coherence'];

    $DEFS = criteria_defs();

    // ── Normalisation ─────────────────────────────────────────────────────────
    $normalize = function (array $raw) use ($KEYS): array {
        $out = [];
        foreach ($KEYS as $i => $key) {
            $v = array_is_list($raw) ? ($raw[$i] ?? null) : ($raw[$key] ?? null);
            $out[$key] = ($v !== null && $v !== '') ? (float) $v : null;
        }
        return $out;
    };

    $film  = $normalize($data_film);
    $serie = $normalize($data_serie);

    // ── Variante PNG ──────────────────────────────────────────────────────────
    $getVariant = function (string $key, ?float $val, ?array $stats): string {
        if (!isset($stats[$key])) return 'null';
        if ($val !== null && $val < 0) return 'negatif';
        return 'positif';
    };

    // ── URLs assets ───────────────────────────────────────────────────────────
    $barreUrl = function (string $variant, string $key, string $type): string {
        return '/assets/ADN/Barres/' . "{$variant}_{$key}_{$type}.png";
    };
    $refletUrl = function (string $variant, string $key, string $type): string {
        return '/assets/ADN/Reflets/' . "{$variant}_{$type}_{$key}.png";
    };

    // ── Calcul des pourcentages relatifs ──────────────────────────────────────
    // % = abs(score) / somme(abs(scores ayant des données)) × 100
    // → chaque colonne totalise 100 %, les "No data" sont exclus du total.
    $computePcts = function (array $scores, ?array $stats) use ($KEYS): array {
        $total = 0.0;
        foreach ($KEYS as $key) {
            if (isset($stats[$key]) && $scores[$key] !== null) {
                $total += abs($scores[$key]);
            }
        }
        $pcts = [];
        foreach ($KEYS as $key) {
            if (!isset($stats[$key]) || $scores[$key] === null) {
                $pcts[$key] = null; // No data
            } else {
                $pcts[$key] = $total > 0 ? abs($scores[$key]) / $total * 100 : 0.0;
            }
        }
        return $pcts;
    };

    $filmPcts  = $computePcts($film,  $stats_film);
    $seriePcts = $computePcts($serie, $stats_serie);

    $fmtPct = function (?float $pct): string {
        return $pct === null ? '' : number_format($pct, 1, ',', ' ') . ' %';
    };

    // En dessous de ce seuil (échelle −10..+10), le membre n'a pas de penchant net : aucune borne mise en avant.
    $LEAN_MIN = 0.5;

    // ── Une ligne = la borne vers laquelle penche le membre + poids du critère ───────────────────
    $renderRow = function (string $key, ?float $val, bool $hasData, ?float $pct) use ($DEFS, $LEAN_MIN, $fmtPct): void {
        $d    = $DEFS[$key];
        $lean = null;                                   // 'neg' | 'pos' | null
        if ($hasData && $val !== null && abs($val) >= $LEAN_MIN) {
            $lean = $val < 0 ? 'neg' : 'pos';
        }
        $nameH = htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8');
        $axis  = $d['neg'] . ' ↔ ' . $d['pos'];         // l'axe complet reste lisible au survol
        if (!$hasData || $val === null) {
            $title = $d['name'] . ' (' . $axis . __('graphiques_adn.encore_donnees');
        } elseif ($lean === null) {
            $title = $d['name'] . ' (' . $axis . __('graphiques_adn.penchant_net');
        } else {
            $title = $d['name'] . ' (' . $axis . __('graphiques_adn.penche_vers') . $d[$lean] . ' »';
        }
        ?>
                <div class="adn-row<?= $hasData ? '' : ' adn-row--nodata' ?>" title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="adn-row-name">
                        <span class="adn-sr"><?= $nameH ?> : </span>
                        <?php if ($lean): ?>
                        <?php /* Seule la borne choisie est écrite, dans la couleur de la barre de l'hélice (lavande = positif, ambre = négatif) */ ?>
                        <span class="adn-pole is-<?= $lean ?>"><?= htmlspecialchars($d[$lean], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php elseif ($hasData && $val !== null): ?>
                        <span class="adn-pole is-even"><?= _h('commun.equilibre') ?></span>
                        <?php else: ?>
                        <span class="adn-pole is-even"><?= $nameH ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="adn-row-score"><?= $hasData && $pct !== null ? $fmtPct($pct) : __('graphiques_adn.pas_de_donnees') ?></span>
                </div>
        <?php
    };

    $safe_id       = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
    $KEY_EXCEPTION = 'coherence';
    $KEYS_NORMAL   = array_values(array_filter($KEYS, fn($k) => $k !== $KEY_EXCEPTION));
    $imgStyle      = 'position:absolute;inset:0;width:100%;height:100%;display:block;';
    $imgStyleHue   = $imgStyle . 'mix-blend-mode:hue;';
    ?>

    <div class="adn-chart-wrapper" id="<?= $safe_id ?>"<?= $wrapperStyle ? ' style="' . htmlspecialchars($wrapperStyle, ENT_QUOTES) . '"' : '' ?>>
        <div class="adn-cols">

            <!-- ── Colonne Série (gauche) ─────────────────────────────── -->
            <div class="adn-col adn-col--left">
                <div class="adn-col-title"><?= _h('commun.serie') ?></div>
                <?php foreach ($KEYS as $key):
                    $renderRow($key, $serie[$key] ?? null, isset($stats_serie[$key]), $seriePcts[$key]);
                endforeach; ?>
            </div>

            <!-- ── Hélice (centre) ───────────────────────────────────── -->
            <div class="adn-helix-col">
                <div class="adn-svg-container" id="adnSvgWrap_<?= $safe_id ?>">
                    <div style="position:relative;width:100%;aspect-ratio:492/1324;">

                        <!-- 1. Fond -->
                        <img src="/assets/fond.png" alt="" loading="lazy"
                             style="<?= $imgStyle ?>object-fit:cover;">

                        <!-- 2 & 3. Reflets (blend:hue) — désactivés si $showReflets = false -->
                        <?php if ($showReflets): ?>

                        <?php foreach ($KEYS_NORMAL as $key):
                            $v = $getVariant($key, $film[$key] ?? null, $stats_film); ?>
                        <img src="<?= $refletUrl($v, $key, 'film') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyleHue ?>">
                        <?php endforeach; ?>

                        <?php foreach ($KEYS_NORMAL as $key):
                            $v = $getVariant($key, $serie[$key] ?? null, $stats_serie); ?>
                        <img src="<?= $refletUrl($v, $key, 'serie') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyleHue ?>">
                        <?php endforeach; ?>

                        <?php $v = $getVariant($KEY_EXCEPTION, $serie[$KEY_EXCEPTION] ?? null, $stats_serie); ?>
                        <img src="<?= $refletUrl($v, $KEY_EXCEPTION, 'serie') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyleHue ?>">
                        <?php $v = $getVariant($KEY_EXCEPTION, $film[$KEY_EXCEPTION] ?? null, $stats_film); ?>
                        <img src="<?= $refletUrl($v, $KEY_EXCEPTION, 'film') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyleHue ?>">

                        <?php endif; ?>

                        <!-- 4. Barres film — critères normaux -->
                        <?php foreach ($KEYS_NORMAL as $key):
                            $v = $getVariant($key, $film[$key] ?? null, $stats_film); ?>
                        <img src="<?= $barreUrl($v, $key, 'film') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyle ?>">
                        <?php endforeach; ?>

                        <!-- 5. Barres série — critères normaux -->
                        <?php foreach ($KEYS_NORMAL as $key):
                            $v = $getVariant($key, $serie[$key] ?? null, $stats_serie); ?>
                        <img src="<?= $barreUrl($v, $key, 'serie') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyle ?>">
                        <?php endforeach; ?>

                        <!-- Cohérence barres : série → film (film par-dessus) -->
                        <?php $v = $getVariant($KEY_EXCEPTION, $serie[$KEY_EXCEPTION] ?? null, $stats_serie); ?>
                        <img src="<?= $barreUrl($v, $KEY_EXCEPTION, 'serie') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyle ?>">
                        <?php $v = $getVariant($KEY_EXCEPTION, $film[$KEY_EXCEPTION] ?? null, $stats_film); ?>
                        <img src="<?= $barreUrl($v, $KEY_EXCEPTION, 'film') ?>" alt="" loading="lazy"
                             onerror="this.style.display='none'" style="<?= $imgStyle ?>">

                    </div>
                </div>
            </div>

            <!-- ── Colonne Films (droite) ─────────────────────────────── -->
            <div class="adn-col adn-col--right">
                <div class="adn-col-title"><?= _h('commun.films') ?></div>
                <?php foreach ($KEYS as $key):
                    $renderRow($key, $film[$key] ?? null, isset($stats_film[$key]), $filmPcts[$key]);
                endforeach; ?>
            </div>

        </div>
    </div>
    <?php
}
