<?php
require_once __DIR__ . '/functions/i18n.php';
/**
 * WRAPPED.PHP : « Ton année ciné » en format story (calculs : functions/wrapped_logic.php).
 *
 *   wrapped.php              bilan du membre connecté
 *   wrapped.php?id=X&r=CODE  bilan partagé : visible par tous si l'ADN de X est public ; le code de parrainage
 *                            est retenu par start_persistent_session() (functions/referral.php)
 * Ouvert du 20 décembre au 31 janvier ; les admins le voient toute l'année (aperçu).
 */
require_once 'functions/utils.php';
require_once 'functions/wrapped_logic.php';
require_once 'functions/referral.php';

$currentUserId = $_SESSION['user_id'] ?? null;
$isAdmin       = $currentUserId && has_role('admin');
$targetId      = (string)($_GET['id'] ?? $currentUserId ?? '');
if ($targetId === '') { header('Location: login.php'); exit; }

$target = get_user_by_id($targetId);
if (!$target || !empty($target['is_anonymized'])) { header('Location: 404.php'); exit; }

$isOwner  = ($currentUserId === $targetId);
$privacy  = json_decode($target['privacy_settings'] ?? '{}', true) ?: [];
$refParam = strtolower((string)($_GET['r'] ?? ''));
$refCode  = $isOwner ? ref_code_for($targetId) : (preg_match(REF_CODE_RE, $refParam) ? $refParam : '');
$adnUrl   = 'adn.php?id=' . rawurlencode($targetId) . ($refCode ? '&r=' . $refCode : '');

// Bilan d'un autre : seulement si son ADN est public (les admins voient tout)
if (!$isOwner && !$isAdmin && !($privacy['adn_public'] ?? true)) { header('Location: ' . $adnUrl); exit; }

$year = wrapped_year_for($isAdmin);
if ($year === null) { header('Location: ' . ($isOwner ? 'user.php' : $adnUrl)); exit; }

$noteCount = wrapped_note_count($targetId, $year);
$enough    = $noteCount >= WRAPPED_MIN_NOTES;
if (!$enough && !$isOwner) { header('Location: ' . $adnUrl); exit; }

$W      = $enough ? wrapped_data($targetId, $year, !$isOwner) : null;
$pseudo = (string)$target['username'];
$P      = h($pseudo);
$me     = $isOwner;   // textes à la 2e personne (« ton ») ou à la 3e (« son »)
$t      = fn(string $k, array $v = []) => _h('wrapped.' . $k . ($me ? '' : '_ami'), $v + ['pseudo' => $P, 'year' => $year]);

$monthNames = explode('|', __('wrapped.mois_noms'));
$monthInit  = explode('|', __('wrapped.mois_initiales'));
$dec        = i18n_lang() === 'fr' ? ',' : '.';
$num        = fn($v) => ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . number_format(abs($v), is_float($v) ? 1 : 0, $dec, '');
$poster     = fn(?string $p) => $p ? h($p) : '';

$shareUrl = SITE_URL . '/wrapped.php?id=' . rawurlencode($targetId) . ($refCode ? '&r=' . $refCode : '');
$closeUrl = $isOwner ? 'user.php' : ($currentUserId ? 'adn.php?id=' . rawurlencode($targetId) : 'index.php');
$ogTitle  = __('wrapped.og_titre', ['pseudo' => $pseudo, 'year' => $year]);
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $isOwner ? _h('wrapped.titre_onglet', ['year' => $year]) : h($ogTitle) . ' · ADN Movie' ?></title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= h($ogTitle) ?>">
    <meta property="og:description" content="<?= _h('wrapped.og_description') ?>">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="assets/wrapped.css?v=<?= filemtime(__DIR__ . '/assets/wrapped.css') ?>">
</head>
<body class="wr-body">
<div class="wr-stage">
<?php if (!$enough): ?>
    <div class="wr-phone wr-empty">
        <div class="wr-top"><span class="wr-brand">ADN MOVIE</span><a class="wr-x" href="<?= h($closeUrl) ?>" aria-label="<?= _h('wrapped.fermer') ?>">✕</a></div>
        <section class="wr-slide on">
            <p class="wr-kicker"><?= _h('wrapped.pas_assez_kicker', ['year' => $year]) ?></p>
            <h1 class="wr-h2"><?= _h('wrapped.pas_assez_titre') ?></h1>
            <p class="wr-sub"><?= _h('wrapped.pas_assez_texte', ['n' => WRAPPED_MIN_NOTES, 'x' => $noteCount]) ?></p>
            <a class="wr-btn primary" href="index.php"><?= _h('wrapped.noter_des_films') ?></a>
        </section>
    </div>
<?php else: ?>
    <div class="wr-phone" id="wr">
        <div class="wr-progress" id="wrProgress"></div>
        <div class="wr-top">
            <span class="wr-brand">ADN MOVIE</span>
            <a class="wr-x" href="<?= h($closeUrl) ?>" aria-label="<?= _h('wrapped.fermer') ?>">✕</a>
        </div>

        <!-- Ouverture -->
        <section class="wr-slide s-intro" data-dur="5000">
            <div class="wr-helix" aria-hidden="true"><?php for ($i = 0; $i < 18; $i++): ?><i style="--i:<?= $i ?>"></i><?php endfor; ?></div>
            <p class="wr-kicker"><?= $me ? _h('wrapped.specimen', ['pseudo' => $P]) : _h('wrapped.te_partage', ['pseudo' => $P]) ?></p>
            <h1 class="wr-h1"><?= $t('annee_cine') ?><br><span class="wr-year"><?= $year ?></span></h1>
            <p class="wr-sub"><?= $t('intro') ?></p>
        </section>

        <!-- Chiffres -->
        <section class="wr-slide s-chiffres" data-dur="6500">
            <p class="wr-kicker"><?= $t('a_note') ?></p>
            <?php if ($W['films']): ?>
            <div class="wr-big"><span class="count" data-to="<?= $W['films'] ?>">0</span><small><?= _h($W['films'] > 1 ? 'wrapped.films' : 'wrapped.film') ?></small></div>
            <?php endif; ?>
            <?php if ($W['series']): ?>
            <div class="wr-big b2"><span class="count" data-to="<?= $W['series'] ?>">0</span><small><?= _h($W['series'] > 1 ? 'wrapped.series' : 'wrapped.serie') ?></small></div>
            <?php endif; ?>
            <p class="wr-sub"><?= $t('criteres', ['n' => '<strong>' . $W['criteria'] . '</strong>']) ?></p>
            <div class="wr-months" aria-hidden="true">
                <?php $mx = max($W['months']); foreach ($W['months'] as $i => $n): ?>
                <div class="m<?= ($i + 1) === $W['top_month'] ? ' top' : '' ?>"><b style="--h:<?= $mx ? max(3, round($n / $mx * 100)) : 3 ?>%"></b><span><?= h($monthInit[$i] ?? '') ?></span></div>
                <?php endforeach; ?>
            </div>
            <?php if ($W['top_month']): ?>
            <p class="wr-note"><?= $t('mois_top', ['mois' => '<strong>' . h($monthNames[$W['top_month'] - 1]) . '</strong>', 'n' => $W['months'][$W['top_month'] - 1]]) ?></p>
            <?php endif; ?>
        </section>

        <?php if ($A = $W['archetype']): ?>
        <!-- Archétype -->
        <section class="wr-slide s-arche" data-dur="6500" style="--accent:<?= h($A['color']) ?>">
            <p class="wr-kicker"><?= $t('archetype') ?></p>
            <h2 class="wr-arche"><?= h($A['name']) ?></h2>
            <?php if ($A['phrase']): ?><p class="wr-quote"><?= h($A['phrase']) ?></p><?php endif; ?>
            <div class="wr-traits">
                <?php foreach ($A['traits'] as $i => $tr): ?>
                <div class="t" style="--d:<?= $i * 0.25 ?>s">
                    <span><?= h($tr['name']) ?></span>
                    <i><b style="--w:<?= round(($tr['value'] + 10) / 20 * 100) ?>%"></b></i>
                    <em><?= $num($tr['value']) ?></em>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($M = $W['mutation']): ?>
        <!-- Mutation -->
        <section class="wr-slide s-mutation" data-dur="8000">
            <p class="wr-kicker"><?= _h('wrapped.de_a', ['from' => h($monthNames[$M['from_month'] - 1]), 'to' => h($monthNames[11])]) ?></p>
            <h2 class="wr-h2"><?= $M['born'] ? $t('adn_ne') : $t('adn_mute', ['pct' => '<span class="hl">' . $M['pct'] . ' %</span>']) ?></h2>
            <svg class="wr-radar" viewBox="-135 -130 270 260" role="img" aria-label="<?= _h('wrapped.radar_aria') ?>">
                <?php for ($r = 1; $r <= 4; $r++): ?><circle r="<?= $r * 25 ?>" class="ring"/><?php endfor; ?>
                <?php foreach (criteria_list('short') as $i => $nom): $a = -M_PI / 2 + $i * M_PI / 4; ?>
                <line x1="0" y1="0" x2="<?= round(cos($a) * 100, 1) ?>" y2="<?= round(sin($a) * 100, 1) ?>" class="axis"/>
                <text x="<?= round(cos($a) * 118, 1) ?>" y="<?= round(sin($a) * 118 + 3, 1) ?>" class="lbl"><?= h($nom) ?></text>
                <?php endforeach; ?>
                <polygon id="radarFrom" class="jan"/>
                <polygon id="radarNow" class="now"/>
            </svg>
            <div class="wr-legend"><span class="lj"><?= h(mb_convert_case($monthNames[$M['from_month'] - 1], MB_CASE_TITLE)) ?></span><span class="ld" id="radarLbl"></span></div>
            <p class="wr-note"><?php
                if ($M['born'])        echo $t('adn_ne_texte');
                elseif ($M['moved'])   echo _h('wrapped.trait_bouge', ['trait' => '<strong>' . h($M['moved']['name']) . '</strong>', 'from' => $num($M['moved']['from']), 'to' => $num($M['moved']['to'])]);
            ?></p>
        </section>
        <?php endif; ?>

        <?php if ($W['loved']): ?>
        <!-- Coup de cœur (et déception) -->
        <section class="wr-slide s-duo<?= $W['hated'] ? '' : ' solo-duo' ?>" data-dur="7000">
            <p class="wr-kicker"><?= $W['hated'] ? $t('extremes') : $t('coup_de_coeur_annee') ?></p>
            <div class="wr-duo">
                <?php foreach (array_filter([['coup_de_coeur', $W['loved'], 'love'], $W['hated'] ? ['deception', $W['hated'], 'hate'] : null]) as [$lab, $f, $cls]): ?>
                <a class="wr-poster <?= $cls ?>" href="<?= h($f['url']) ?>">
                    <div class="art"><?php if ($f['poster']): ?><img src="<?= $poster($f['poster']) ?>" alt="" onerror="this.remove()"><?php endif; ?><span><?= h($f['title']) ?></span></div>
                    <span class="cap"><small><?= _h('wrapped.' . $lab) ?></small><b><?= h($f['title']) ?></b><em><?= $f['year'] ? $f['year'] . ', ' : '' ?><?= $num($f['like']) ?></em></span>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($G = $W['gem']): ?>
        <!-- Pépite -->
        <section class="wr-slide s-pepite" data-dur="6500">
            <p class="wr-kicker"><?= $t('pepite') ?></p>
            <a class="wr-poster solo" href="<?= h($G['url']) ?>">
                <div class="art"><?php if ($G['poster']): ?><img src="<?= $poster($G['poster']) ?>" alt="" onerror="this.remove()"><?php endif; ?><span><?= h($G['title']) ?></span></div>
            </a>
            <h2 class="wr-h2"><?= h($G['title']) ?></h2>
            <p class="wr-sub"><?= $t('pepite_note', ['note' => '<strong>' . $num($G['like']) . '</strong>']) ?>
                <?= $G['raters'] <= 1 ? $t('pepite_seul') : _h('wrapped.pepite_rares', ['n' => '<strong>' . $G['raters'] . '</strong>']) ?></p>
        </section>
        <?php endif; ?>

        <?php if ($me && ($W['twin'] || $W['has_links'] === false)): $T = $W['twin']; ?>
        <!-- Jumeau ADN -->
        <section class="wr-slide s-jumeau" data-dur="6500">
            <p class="wr-kicker"><?= _h('wrapped.jumeau') ?></p>
            <?php if ($T): ?>
            <div class="wr-twins">
                <div class="av me"><?= h(mb_strtoupper(mb_substr($pseudo, 0, 1))) ?></div>
                <div class="link"><span><?= (int)round($T['pct']) ?> %</span></div>
                <div class="av"><?php if ($T['avatar']): ?><img src="<?= h($T['avatar']) ?>" alt="" onerror="this.remove()"><?php endif; ?><?= h(mb_strtoupper(mb_substr($T['name'], 0, 1))) ?></div>
            </div>
            <h2 class="wr-h2"><?= h($T['name']) ?></h2>
            <p class="wr-sub"><?= _h('wrapped.jumeau_resonance', ['pct' => (int)round($T['pct'])]) ?><?= $T['common'] ? ' ' . h($T['common']) : '' ?></p>
            <?php else: ?>
            <h2 class="wr-h2"><?= _h('wrapped.sans_lien_titre') ?></h2>
            <p class="wr-sub"><?= _h('wrapped.sans_lien_texte') ?></p>
            <a class="wr-btn ghost wr-inline-btn" href="communaute.php"><?= _h('wrapped.trouver_specimens') ?></a>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if ($W['badges']): $nb = count($W['badges']); ?>
        <!-- Badges -->
        <section class="wr-slide s-badges" data-dur="6000">
            <p class="wr-kicker"><?= _h('wrapped.gagnes_en', ['year' => $year]) ?></p>
            <h2 class="wr-h2"><?= _h($nb > 1 ? 'wrapped.n_badges' : 'wrapped.un_badge', ['n' => $nb]) ?></h2>
            <div class="wr-badges">
                <?php foreach (array_slice($W['badges'], 0, 12) as $i => $b): ?>
                <span style="--c:<?= h($b['color']) ?>;--d:<?= $i * 0.12 ?>s"><?= h($b['name']) ?></span>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Fin -->
        <section class="wr-slide s-final<?= $me ? '' : ' ami' ?>" data-dur="0">
            <?php if ($me): ?>
            <div class="wr-card">
                <div class="c-head"><span>ADN MOVIE</span><span><?= $year ?></span></div>
                <p class="c-name"><?= $P ?></p>
                <?php if ($W['archetype']): ?><p class="c-arche" style="color:<?= h($W['archetype']['color']) ?>"><?= h($W['archetype']['name']) ?></p><?php endif; ?>
                <?php if ($W['radar']): ?>
                <svg class="c-radar" viewBox="-110 -110 220 220" aria-hidden="true"><?php for ($r = 1; $r <= 4; $r++): ?><circle r="<?= $r * 25 ?>" class="ring"/><?php endfor; ?><polygon id="cardRadar" class="now"/></svg>
                <?php endif; ?>
                <div class="c-stats">
                    <div><b><?= $W['films'] + $W['series'] ?></b><span><?= _h('wrapped.notes') ?></span></div>
                    <?php if ($W['mutation'] && !$W['mutation']['born']): ?><div><b><?= $W['mutation']['pct'] ?> %</b><span><?= _h('wrapped.mutation') ?></span></div><?php endif; ?>
                    <div><b><?= count($W['badges']) ?></b><span><?= _h('wrapped.badges') ?></span></div>
                </div>
                <div class="c-films">
                    <?php if ($W['loved']): ?><span>❤ <?= h($W['loved']['title']) ?></span><?php endif; ?>
                    <?php if ($W['gem']): ?><span>✦ <?= h($W['gem']['title']) ?></span><?php endif; ?>
                </div>
                <p class="c-cta"><?= _h('wrapped.et_toi') ?><br><b>adnmovie.fr</b></p>
            </div>
            <div class="wr-actions">
                <button type="button" class="wr-btn primary" id="wrShare"><?= _h('wrapped.partager') ?></button>
                <button type="button" class="wr-btn ghost" id="wrDownload"><?= _h('wrapped.telecharger') ?></button>
            </div>
            <button type="button" class="wr-replay" id="wrCopy"><?= _h('wrapped.copier_lien') ?></button>
            <button type="button" class="wr-replay" data-restart>↺ <?= _h('wrapped.revoir') ?></button>
            <?php elseif ($currentUserId): ?>
            <p class="wr-kicker"><?= _h('wrapped.et_toi_court') ?></p>
            <h2 class="wr-h2"><?= _h('wrapped.compare_titre', ['pseudo' => $P]) ?></h2>
            <p class="wr-sub"><?= _h('wrapped.compare_texte', ['pseudo' => $P]) ?></p>
            <a class="wr-btn primary" href="<?= h('adn.php?id=' . rawurlencode($targetId)) ?>"><?= _h('wrapped.voir_resonance') ?></a>
            <a class="wr-btn ghost" href="wrapped.php"><?= _h('wrapped.voir_mon_annee') ?></a>
            <?php else: ?>
            <p class="wr-kicker"><?= _h('wrapped.et_toi_court') ?></p>
            <h2 class="wr-h2"><?= _h('wrapped.compatible_titre', ['pseudo' => $P]) ?></h2>
            <p class="wr-sub"><?= _h('wrapped.compatible_texte', ['pseudo' => $P]) ?></p>
            <a class="wr-btn primary" href="login.php"><?= _h('wrapped.decouvrir_compatibilite') ?></a>
            <button type="button" class="wr-btn ghost" data-restart><?= _h('wrapped.revoir_son_annee') ?></button>
            <?php endif; ?>
        </section>

        <div class="wr-tap prev" aria-hidden="true"></div>
        <div class="wr-tap next" aria-hidden="true"></div>
    </div>
    <p class="wr-help"><?= _h('wrapped.aide') ?><?php if (wrapped_open_year() === null): ?><br><?= _h('wrapped.apercu_admin') ?><?php endif; ?></p>
<?php endif; ?>
</div>

<?php if ($enough): ?>
<script>
window.WR = <?= json_encode([
    'from'   => $W['mutation']['from'] ?? null,
    'to'     => $W['mutation']['to'] ?? null,
    'fromM'  => ($W['mutation']['from_month'] ?? 1) - 1,
    'radar'  => $W['radar'],
    'months' => array_map(fn($m) => mb_convert_case($m, MB_CASE_TITLE), $monthNames),
    'share'  => $isOwner ? [
        'url'      => $shareUrl,
        'file'     => 'adn-movie-' . $year . '.png',
        'text'     => __('wrapped.texte_partage', ['year' => $year]),
        'copied'   => __('wrapped.lien_copie'),
        'card'     => [
            'year'     => (string)$year,
            'name'     => $pseudo,
            'arche'    => $W['archetype']['name'] ?? '',
            'color'    => $W['archetype']['color'] ?? '#A7C7E7',
            'stats'    => array_values(array_filter([
                [(string)($W['films'] + $W['series']), __('wrapped.notes')],
                ($W['mutation'] && !$W['mutation']['born']) ? [$W['mutation']['pct'] . ' %', __('wrapped.mutation')] : null,
                [(string)count($W['badges']), __('wrapped.badges')],
            ])),
            'loved'    => $W['loved']['title'] ?? null,
            'gem'      => $W['gem']['title'] ?? null,
            'cta'      => __('wrapped.et_toi'),
            'title'    => __('wrapped.image_titre'),
        ],
    ] : null,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="assets/js/wrapped.js?v=<?= filemtime(__DIR__ . '/assets/js/wrapped.js') ?>" defer></script>
<?php endif; ?>
</body>
</html>
