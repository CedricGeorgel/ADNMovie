<?php
require_once __DIR__ . '/functions/i18n.php';
/**
 * ADMIN_KPI.PHP
 * Onglet « Indicateurs » de l'admin : d'où viennent les membres, s'ils s'activent, s'ils reviennent,
 * si les recos marchent. Calculs : functions/kpi.php. Source d'inscription : functions/acquisition.php.
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once 'functions/utils.php';
require_once 'config/settings.php';
require_once 'functions/core_db.php';
require_once 'functions/kpi.php';
require_once 'components/header.php';
require_once 'components/nav.php';

require_role('admin');

$currentUser = get_user_by_id($_SESSION['user_id']);
$k = kpi_all();

/* ── Mise en forme ──────────────────────────────────────────────────────── */
$MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$day    = fn(int $t) => (int)date('j', $t) . ' ' . $MONTHS[(int)date('n', $t) - 1];
$num    = fn($v, int $dec = 0) => $v === null ? 'n/d' : number_format((float)$v, $dec, ',', "\u{202F}");
$pct    = fn($v) => $v === null ? 'n/d' : round($v * 100) . "\u{202F}%";

/** Écart avec la période d'avant : en nombre, ou en points pour un pourcentage. Vert si ça monte. */
function kpi_delta($cur, $prev, bool $isShare = false, int $dec = 0): string {
    if ($cur === null || $prev === null) return '<span class="kpi-delta">pas de point de comparaison</span>';
    $diff = $isShare ? round(($cur - $prev) * 100) : round($cur - $prev, $dec);
    if ($diff == 0) return '<span class="kpi-delta">stable</span>';
    $sign = $diff > 0 ? '+' : '−';
    $abs  = number_format(abs($diff), $isShare ? 0 : $dec, ',', "\u{202F}") . ($isShare ? "\u{202F}pts" : '');
    return '<span class="kpi-delta ' . ($diff > 0 ? 'is-up' : 'is-down') . '">' . ($diff > 0 ? '▲' : '▼') . ' ' . $sign . $abs . '</span>';
}

/** Tuile : libellé, valeur, écart, précision. */
function kpi_tile(string $label, string $value, string $delta, string $hint = '', bool $hero = false): string {
    return '<div class="kpi-tile' . ($hero ? ' is-hero' : '') . '">'
         . '<p class="kpi-label">' . h($label) . '</p>'
         . '<p class="kpi-value">' . $value . '</p>'
         . $delta
         . ($hint !== '' ? '<p class="kpi-hint">' . $hint . '</p>' : '')
         . '</div>';
}

/** Cohorte : part, avec sa taille. */
$share = function (?array $s) use ($pct): string {
    return $s === null || $s['value'] === null ? 'n/d' : $pct($s['value']);
};
$shareHint = fn(?array $s, string $what) => $s && $s['n'] ? $s['ok'] . ' sur ' . $s['n'] . ' ' . $what : 'pas encore d\'inscrit à mesurer';

/** Graphique en colonnes d'une mesure sur 12 semaines (la dernière en cours, plus pâle). */
function kpi_columns(array $weeks, string $key, string $unit, callable $day): string {
    $max = max(1, ...array_column($weeks, $key));
    $html = '<div class="kpi-cols" role="img" aria-label="' . h($unit) . ' par semaine, 12 dernières semaines">'
          . '<span class="kpi-cols-max">' . $max . '</span>';
    foreach ($weeks as $i => $w) {
        $v   = $w[$key];
        $tip = 'Semaine du ' . $day($w['from']) . ($w['current'] ? ' (en cours)' : '') . ' : ' . $v . ' ' . $unit;
        $html .= '<div class="kpi-col' . ($w['current'] ? ' is-current' : '') . '" tabindex="0" data-tip="' . h($tip) . '" aria-label="' . h($tip) . '">'
               . '<span class="kpi-col-bar" style="height:' . ($v ? max(2, round($v / $max * 100)) : 0) . '%"></span>'
               . ($i === count($weeks) - 1 ? '<span class="kpi-col-val" style="bottom:' . round($v / $max * 100) . '%">' . $v . '</span>' : '')
               . '</div>';
    }
    $html .= '</div><div class="kpi-cols-axis">';
    foreach ($weeks as $i => $w) $html .= '<span>' . ($i % 3 === 2 ? h($day($w['from'])) : '') . '</span>';
    return $html . '</div>';
}

/** Case du tableau des cohortes : teinte proportionnelle à la part. */
function kpi_cell($v): string {
    if ($v === false) return '<td class="kpi-cell is-wait" title="Pas encore mesurable">en cours</td>';
    if ($v === null) return '<td class="kpi-cell is-empty">n/d</td>';
    $a = 0.06 + 0.62 * $v;
    return '<td class="kpi-cell" style="background:rgba(167,199,231,' . round($a, 2) . ');color:' . ($a > 0.45 ? '#050505' : 'var(--text-main)') . '">'
         . round($v * 100) . "\u{202F}%</td>";
}
$money = function (array $byCur) use ($num): string {
    if (!$byCur) return "0\u{202F}€";
    return implode(' + ', array_map(fn($c, $v) => $num($v, $v == floor($v) ? 0 : 2) . "\u{202F}" . ($c === 'EUR' ? '€' : h($c)), array_keys($byCur), $byCur));
};
$h = $k['headline'] ?? null;
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title>Indicateurs · ADN Movie</title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <meta name="theme-color" content="#050505">
    <style>
        .kpi-page { max-width: 1400px; margin: 30px auto 60px; padding: 0 20px; display: flex; flex-direction: column; gap: 24px; }
        .kpi-intro { font-size: 0.78rem; color: var(--text-dim); line-height: 1.5; margin: 0; }
        .kpi-tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(150px, 100%), 1fr)); gap: 14px; }
        .kpi-tile { background: rgba(15,15,15,0.6); border: 1px solid var(--border); border-radius: 18px; padding: 16px 18px; display: flex; flex-direction: column; gap: 4px; }
        .kpi-tile.is-hero { grid-column: span 2; border-color: rgba(167,199,231,0.35); }
        .kpi-label { margin: 0; font-size: 0.66rem; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--text-dim); }
        .kpi-value { margin: 2px 0 0; font-size: 1.7rem; font-weight: 800; color: var(--text-main); font-variant-numeric: tabular-nums; }
        .kpi-tile.is-hero .kpi-value { font-size: 2.4rem; }
        .kpi-delta { font-size: 0.72rem; color: var(--text-dim); font-variant-numeric: tabular-nums; }
        .kpi-delta.is-up { color: #9dffb0; }
        .kpi-delta.is-down { color: #FA6B6B; }
        .kpi-hint { margin: 2px 0 0; font-size: 0.68rem; color: var(--text-dim); line-height: 1.4; }
        .kpi-grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(320px, 100%), 1fr)); gap: 24px; }
        .kpi-grid3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr)); gap: 28px; }
        .kpi-grid2 > *, .kpi-grid3 > * { min-width: 0; }
        .kpi-sub { margin: 0 0 10px; font-size: 0.72rem; font-weight: 700; color: var(--text-main); }
        .kpi-note { font-size: 0.72rem; color: var(--text-dim); line-height: 1.5; margin: 0 0 14px; }
        .kpi-note code { background: rgba(255,255,255,0.06); padding: 1px 6px; border-radius: 5px; color: var(--text-main); white-space: nowrap; }
        /* colonnes : une seule mesure par graphique, une seule teinte */
        .kpi-cols { position: relative; height: 130px; display: flex; align-items: flex-end; gap: 2px; border-bottom: 1px solid rgba(255,255,255,0.12); padding-top: 18px; }
        .kpi-cols::before { content: ''; position: absolute; left: 0; right: 0; top: 18px; border-top: 1px solid rgba(255,255,255,0.06); }
        .kpi-cols-max { position: absolute; right: 0; top: 0; font-size: 0.6rem; color: var(--text-dim); font-variant-numeric: tabular-nums; }
        .kpi-col { position: relative; flex: 1; height: 100%; display: flex; justify-content: center; align-items: flex-end; cursor: default; outline: none; }
        .kpi-col-bar { width: min(24px, 70%); background: var(--pastel-blue); border-radius: 4px 4px 0 0; min-height: 0; transition: opacity .15s; }
        .kpi-col.is-current .kpi-col-bar { opacity: 0.45; }
        .kpi-col:hover .kpi-col-bar, .kpi-col:focus-visible .kpi-col-bar { opacity: 1; box-shadow: 0 0 0 2px rgba(167,199,231,0.35); }
        .kpi-col-val { position: absolute; transform: translateY(-4px); font-size: 0.62rem; font-weight: 700; color: var(--text-main); font-variant-numeric: tabular-nums; }
        .kpi-cols-axis { display: flex; gap: 2px; margin-top: 5px; }
        .kpi-cols-axis span { flex: 1; text-align: center; font-size: 0.58rem; color: var(--text-dim); white-space: nowrap; }
        .kpi-tip { position: fixed; z-index: 1000; pointer-events: none; background: #111; border: 1px solid rgba(255,255,255,0.15); color: var(--text-main); font-size: 0.7rem; padding: 6px 9px; border-radius: 8px; opacity: 0; transition: opacity .1s; white-space: nowrap; }
        .kpi-tip.is-on { opacity: 1; }
        /* parcours : barres horizontales */
        .kpi-funnel { display: flex; flex-direction: column; gap: 10px; }
        .kpi-step { display: grid; grid-template-columns: minmax(130px, 210px) 1fr; gap: 12px; align-items: center; }
        .kpi-step-label { font-size: 0.72rem; color: var(--text-muted); }
        .kpi-step-label b { color: var(--text-main); font-variant-numeric: tabular-nums; }
        .kpi-step-track { display: flex; align-items: center; gap: 8px; min-width: 0; }
        .kpi-step-bar { height: 20px; background: var(--pastel-blue); border-radius: 0 4px 4px 0; min-width: 2px; }
        .kpi-step-val { font-size: 0.72rem; font-weight: 700; color: var(--text-main); font-variant-numeric: tabular-nums; white-space: nowrap; }
        /* tableaux */
        .kpi-table-wrap { overflow-x: auto; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 2px; font-size: 0.72rem; font-variant-numeric: tabular-nums; }
        .kpi-table th { text-align: left; font-size: 0.6rem; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; color: var(--text-dim); padding: 6px 8px; white-space: nowrap; }
        .kpi-table td { padding: 7px 8px; color: var(--text-muted); white-space: nowrap; border-radius: 6px; }
        .kpi-table tbody tr td:first-child { color: var(--text-main); }
        .kpi-table .num { text-align: right; }
        .kpi-cell { text-align: center; font-weight: 700; min-width: 54px; }
        .kpi-cell.is-wait, .kpi-cell.is-empty { color: rgba(255,255,255,0.25); font-weight: 400; background: rgba(255,255,255,0.02); }
        .kpi-details summary { cursor: pointer; font-size: 0.7rem; color: var(--text-dim); margin-top: 14px; }
        .kpi-details summary:hover { color: var(--text-main); }
        .kpi-empty { font-size: 0.75rem; color: var(--text-dim); margin: 0; }
        @media (max-width: 640px) {
            .kpi-page { padding: 0 14px; }
            .kpi-tile { padding: 14px; }
            .kpi-value { font-size: 1.4rem; }
            .kpi-step { grid-template-columns: 1fr; gap: 4px; }
        }
    </style>
</head>
<body class="page-admin">
    <div class="container">
        <?php renderHeader($currentUser); ?>
        <nav class="admin-tabs" aria-label="Sections de l'admin">
            <a href="admin.php">Centre de commande</a>
            <a href="admin_kpi.php" aria-current="page">Indicateurs</a>
        </nav>

        <main class="kpi-page">
        <?php if (!$k['loaded']): ?>
            <div class="widget"><p class="kpi-empty">Les indicateurs n'ont pas pu être calculés (base indisponible). Réessaie dans un instant.</p></div>
        <?php else: ?>

            <p class="kpi-intro">Un membre <b>actif</b> est un membre qui a noté un film ou une série. Chaque chiffre est comparé à la même durée juste avant. Les cohortes (activation, rétention) ne comptent que des inscrits dont la période est finie, d'où le décalage.</p>

            <!-- ── Chiffres clés ── -->
            <?php if ($h): ?>
            <div class="kpi-tiles">
                <?= kpi_tile('Membres actifs, 7 jours', $num($h['active']['value']), kpi_delta($h['active']['value'], $h['active']['prev']), 'L\'indicateur qui compte : membres qui ont noté cette semaine', true) ?>
                <?= kpi_tile('Inscriptions, 7 jours', $num($h['signups']['value']), kpi_delta($h['signups']['value'], $h['signups']['prev'])) ?>
                <?= kpi_tile('Notes, 7 jours', $num($h['notes']['value']), kpi_delta($h['notes']['value'], $h['notes']['prev'])) ?>
                <?= kpi_tile('Activation', $share($h['activation']['cur']), kpi_delta($h['activation']['cur']['value'], $h['activation']['old']['value'], true), '10 notes dans les 7 jours après l\'inscription. ' . $shareHint($h['activation']['cur'], 'inscrits (30 jours)')) ?>
                <?= kpi_tile('Rétention semaine 1', $share($h['ret1']['cur']), kpi_delta($h['ret1']['cur']['value'], $h['ret1']['old']['value'], true), 'A noté entre le 7e et le 14e jour. ' . $shareHint($h['ret1']['cur'], 'inscrits')) ?>
                <?= kpi_tile('Rétention semaine 4', $share($h['ret4']['cur']), kpi_delta($h['ret4']['cur']['value'], $h['ret4']['old']['value'], true), 'A noté entre le 28e et le 35e jour. Au-dessus de 20 %, c\'est bon signe. ' . $shareHint($h['ret4']['cur'], 'inscrits')) ?>
                <?php $rc = $k['recos']['all'] ?? null; ?>
                <?= kpi_tile('Recos notées', $rc && $rc['n'] ? $pct($rc['rated'] / $rc['n']) : 'n/d', '<span class="kpi-delta">recos proposées il y a 7 à 37 jours</span>', $rc ? $rc['rated'] . ' sur ' . $rc['n'] . ' recos' : '') ?>
                <?= kpi_tile('Inscrits parrainés', $share($h['sponsored']['cur']), kpi_delta($h['sponsored']['cur']['value'], $h['sponsored']['old']['value'], true), 'Part des inscrits des 30 derniers jours venus par un lien de partage. ' . $shareHint($h['sponsored']['cur'], 'inscrits')) ?>
            </div>
            <?php endif; ?>

            <!-- ── Tendance ── -->
            <?php if (!empty($k['weekly'])): $w = $k['weekly']; ?>
            <div class="widget">
                <div class="widget-title">12 dernières semaines</div>
                <p class="kpi-note">Semaines du lundi au dimanche. La dernière colonne, plus pâle, est la semaine en cours.</p>
                <div class="kpi-grid3">
                    <div><p class="kpi-sub">Inscriptions</p><?= kpi_columns($w, 'signups', 'inscriptions', $day) ?></div>
                    <div><p class="kpi-sub">Membres actifs</p><?= kpi_columns($w, 'active', 'membres actifs', $day) ?></div>
                    <div><p class="kpi-sub">Notes</p><?= kpi_columns($w, 'notes', 'notes', $day) ?></div>
                </div>
                <details class="kpi-details">
                    <summary>Voir en tableau</summary>
                    <div class="kpi-table-wrap"><table class="kpi-table">
                        <thead><tr><th>Semaine du</th><th class="num">Inscriptions</th><th class="num">Membres actifs</th><th class="num">Notes</th></tr></thead>
                        <tbody><?php foreach (array_reverse($w) as $row): ?>
                            <tr><td><?= h($day($row['from'])) ?><?= $row['current'] ? ' (en cours)' : '' ?></td><td class="num"><?= $row['signups'] ?></td><td class="num"><?= $row['active'] ?></td><td class="num"><?= $row['notes'] ?></td></tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                </details>
            </div>
            <?php endif; ?>

            <div class="kpi-grid2">
                <!-- ── Parcours ── -->
                <?php if (!empty($k['funnel'])): $f = $k['funnel']; ?>
                <div class="widget">
                    <div class="widget-title">Parcours des inscrits</div>
                    <p class="kpi-note">Inscrits des 90 derniers jours, et jusqu'où ils sont allés. Le plus gros décrochage dit où agir en premier.</p>
                    <?php if (!$f['n']): ?><p class="kpi-empty">Aucune inscription sur 90 jours.</p><?php else: ?>
                    <div class="kpi-funnel">
                        <?php foreach ($f['steps'] as $s): $p = $s['value'] / $f['n']; ?>
                        <div class="kpi-step">
                            <span class="kpi-step-label"><?= h($s['label']) ?> <b><?= $s['value'] ?></b></span>
                            <span class="kpi-step-track"><span class="kpi-step-bar" style="width:<?= max(0.5, round($p * 85, 1)) ?>%"></span><span class="kpi-step-val"><?= $pct($p) ?></span></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- ── Sources ── -->
                <div class="widget">
                    <div class="widget-title">D'où viennent les inscrits</div>
                    <p class="kpi-note">Inscrits des 90 derniers jours par source. Ajoute <code>?src=</code> aux liens que tu publies, par exemple <code>adnmovie.fr/?src=reddit</code> ou <code>?src=tiktok-bio</code> ; sinon, le site d'où vient le visiteur est noté. « Avant le suivi » : comptes créés avant sa mise en place.</p>
                    <?php if (empty($k['sources'])): ?><p class="kpi-empty">Aucune inscription sur 90 jours.</p><?php else: ?>
                    <div class="kpi-table-wrap"><table class="kpi-table">
                        <thead><tr><th>Source</th><th class="num">Inscrits</th><th class="num">Parrainés</th><th class="num">10 notes</th><th class="num">Actifs 7 j</th></tr></thead>
                        <tbody><?php foreach ($k['sources'] as $s): ?>
                            <tr><td><?= h($s['label']) ?></td><td class="num"><?= $s['n'] ?></td><td class="num"><?= $s['sponsored'] ?></td><td class="num"><?= $pct($s['tenth'] / $s['n']) ?></td><td class="num"><?= $pct($s['active'] / $s['n']) ?></td></tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ── Cohortes ── -->
            <?php if (!empty($k['cohorts'])): ?>
            <div class="widget">
                <div class="widget-title">Cohortes par semaine d'inscription</div>
                <p class="kpi-note">Pour chaque semaine d'inscription : part des inscrits qui ont noté au moins une fois, atteint 10 notes, puis noté pendant chacune des 4 semaines suivantes. Plus la case est claire, plus la part est haute. Les colonnes S1 à S4 se remplissent quand la semaine est finie pour toute la cohorte.</p>
                <div class="kpi-table-wrap"><table class="kpi-table">
                    <thead><tr><th>Inscrits la semaine du</th><th class="num">Inscrits</th><th>1re note</th><th>10 notes</th><th>S1</th><th>S2</th><th>S3</th><th>S4</th></tr></thead>
                    <tbody><?php foreach ($k['cohorts'] as $c): ?>
                        <tr><td><?= h($day($c['from'])) ?></td><td class="num"><?= $c['n'] ?></td>
                            <?php if (!$c['n']): ?><td class="kpi-cell is-empty" colspan="6">aucun inscrit</td>
                            <?php else: ?><?= kpi_cell($c['first']) ?><?= kpi_cell($c['tenth']) ?><?php foreach ($c['weeks'] as $v) echo kpi_cell($v); ?><?php endif; ?>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            </div>
            <?php endif; ?>

            <div class="kpi-grid2">
                <!-- ── Engagement ── -->
                <?php if (!empty($k['engagement'])): $e = $k['engagement']; ?>
                <div class="widget">
                    <div class="widget-title">Engagement, 7 jours</div>
                    <div class="kpi-tiles">
                        <?= kpi_tile('Fidèles', $pct($e['kept']['value']), kpi_delta($e['kept']['value'], $e['kept']['prev'], true), 'Actifs la semaine d\'avant qui ont encore noté') ?>
                        <?= kpi_tile('Notes par actif', $num($e['per_active']['value'], 1), kpi_delta($e['per_active']['value'], $e['per_active']['prev'], false, 1)) ?>
                        <?= kpi_tile('Part des séries', $pct($e['series_share']['value']), kpi_delta($e['series_share']['value'], $e['series_share']['prev'], true), 'Dans les notes de la semaine') ?>
                        <?= kpi_tile('Commentaires', $num($e['comments']['value']), kpi_delta($e['comments']['value'], $e['comments']['prev'])) ?>
                        <?= kpi_tile('Liens tissés', $num($e['links']['value']), kpi_delta($e['links']['value'], $e['links']['prev'])) ?>
                        <?= kpi_tile('Ajouts à la liste', $num($e['wishlist']['value']), kpi_delta($e['wishlist']['value'], $e['wishlist']['prev'])) ?>
                    </div>
                    <?php if ($e['lab']): ?>
                    <p class="kpi-note" style="margin:14px 0 0;">Laboratoire : <b><?= $e['lab']['live'] ?></b> membre<?= $e['lab']['live'] > 1 ? 's' : '' ?> avec une mutation en cours, <b><?= $e['lab']['users'] ?></b> l'ont déjà utilisé, <b><?= $e['lab']['purges'] ?></b> purge<?= $e['lab']['purges'] > 1 ? 's' : '' ?> CAS9 sur 30 jours.</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- ── Recos ── -->
                <?php if (!empty($k['recos'])): $r = $k['recos']; ?>
                <div class="widget">
                    <div class="widget-title">Qualité des recos</div>
                    <p class="kpi-note">Recos proposées il y a 7 à 37 jours. « Notées » : le membre a noté le contenu après la reco ; « aimées » : il l'a aimé.</p>
                    <?php if (!$r['all']['n']): ?><p class="kpi-empty">Pas de reco sur cette période.</p><?php else: ?>
                    <div class="kpi-table-wrap"><table class="kpi-table">
                        <thead><tr><th>Recos</th><th class="num">Proposées</th><th class="num">Notées</th><th class="num">Aimées</th><th class="num">Écartées</th></tr></thead>
                        <tbody><?php foreach (['classic' => 'Classiques', 'explore' => 'Exploration', 'all' => 'Toutes'] as $key => $label): $x = $r[$key]; ?>
                            <tr><td><?= $label ?></td><td class="num"><?= $x['n'] ?></td>
                                <td class="num"><?= $x['n'] ? $pct($x['rated'] / $x['n']) : 'n/d' ?></td>
                                <td class="num"><?= $x['n'] ? $pct($x['liked'] / $x['n']) : 'n/d' ?></td>
                                <td class="num"><?= $x['n'] ? $pct($x['skipped'] / $x['n']) : 'n/d' ?></td></tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="kpi-grid2">
                <!-- ── Parrains ── -->
                <div class="widget">
                    <div class="widget-title">Meilleurs parrains</div>
                    <p class="kpi-note">Membres dont le lien de partage a fait venir le plus de monde, depuis le début.</p>
                    <?php if (empty($k['sponsors'])): ?><p class="kpi-empty">Aucun filleul pour l'instant.</p><?php else: ?>
                    <div class="kpi-table-wrap"><table class="kpi-table">
                        <thead><tr><th>Parrain</th><th class="num">Filleuls</th><th class="num">10 notes</th><th class="num">Actifs 7 j</th></tr></thead>
                        <tbody><?php foreach ($k['sponsors'] as $s): ?>
                            <tr><td><a href="adn.php?id=<?= urlencode($s['id']) ?>" target="_blank" rel="noopener" style="color:inherit;"><?= h($s['name']) ?></a></td><td class="num"><?= $s['n'] ?></td><td class="num"><?= $s['tenth'] ?></td><td class="num"><?= $s['active'] ?></td></tr>
                        <?php endforeach; ?></tbody>
                    </table></div>
                    <?php endif; ?>
                </div>

                <!-- ── Soutien ── -->
                <?php if (!empty($k['support'])): $sp = $k['support']; ?>
                <div class="widget">
                    <div class="widget-title">Soutien</div>
                    <div class="kpi-tiles">
                        <?= kpi_tile('Symbiotes', $num($sp['symbiotes']), '') ?>
                        <?= kpi_tile('Ko-fi ce mois', $money($sp['month']), '<span class="kpi-delta">mois dernier : ' . $money($sp['last']) . '</span>') ?>
                        <?= kpi_tile('Ko-fi au total', $money($sp['total']), '<span class="kpi-delta">' . $sp['count'] . ' paiement' . ($sp['count'] > 1 ? 's' : '') . '</span>') ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <p class="kpi-intro">Pas mesuré ici : les visites (aucun traceur sur le site). Pour les compter sans bandeau de consentement, un outil sans cookie comme Plausible ou Umami suffit.</p>

        <?php endif; ?>
        </main>
    </div>

    <div class="kpi-tip" id="kpiTip" role="tooltip"></div>
    <script>
    // Info-bulle des colonnes : survol ou focus clavier
    (() => {
        const tip = document.getElementById('kpiTip');
        const show = el => {
            tip.textContent = el.dataset.tip;
            const b = el.getBoundingClientRect();
            tip.classList.add('is-on');
            const w = tip.offsetWidth;
            tip.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, b.left + b.width / 2 - w / 2)) + 'px';
            tip.style.top = Math.max(8, b.top - tip.offsetHeight - 8) + 'px';
        };
        const hide = () => tip.classList.remove('is-on');
        document.querySelectorAll('.kpi-col').forEach(el => {
            el.addEventListener('mouseenter', () => show(el));
            el.addEventListener('focus', () => show(el));
            el.addEventListener('mouseleave', hide);
            el.addEventListener('blur', hide);
        });
        window.addEventListener('scroll', hide, { passive: true });
    })();
    </script>
</body>
</html>
