<?php
require_once __DIR__ . '/../functions/i18n.php';
require_once 'functions/utils.php'; // démarre la session persistante (30j)
require_once 'functions/auth.php';
require_once 'functions/ratings_logic.php';
require_once 'functions/snapshot_logic.php';

$targetId = $_GET['id'] ?? $_SESSION['user_id'] ?? null;
if (!$targetId) { header('Location: index.php'); exit; }

$targetUser = get_user_by_id($targetId);
if (!$targetUser || !empty($targetUser['is_anonymized'])) { header('Location: index.php'); exit; }

$period  = in_array($_GET['period'] ?? '', ['monthly','quarterly','yearly']) ? $_GET['period'] : 'monthly';
$isAdmin = has_role('admin');
$preview = isset($_GET['preview']) && $isAdmin;

if (!$preview && !is_card_visible($period, 25)) {
    $daysLeft = 25 - (int)date('d');
?><!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title><?= _h('commun.bientot') ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
</head><body style="display:flex;align-items:center;justify-content:center;min-height:100vh;flex-direction:column;gap:16px;text-align:center;padding:40px;">
<p style="font-size:0.6rem;letter-spacing:3px;text-transform:uppercase;color:var(--text-dim);"><?= _h('carte_partage.sequence_adn_recapitulatif') ?></p>
<h1 style="font-size:2rem;font-weight:900;"><?= _h('carte_partage.dans_jour', ['daysLeft' => $daysLeft, 'daysLeft2' => $daysLeft > 1 ? 's' : '']) ?></h1>
<p style="color:var(--text-dim);font-size:0.8rem;"><?= _h('carte_partage.disponible_25', ['period' => get_period_label($period)]) ?></p>
<a href="adn.php?id=<?= h($targetId) ?>" class="btn-base" style="margin-top:8px;"><?= _h('carte_partage.voir_mon_adn') ?></a>
</body></html><?php
    exit;
}

$adnData  = get_user_adn($targetId) ?: ['count'=>0,'scores'=>[],'meta'=>[],'stats'=>[]];
$scores   = $adnData['scores'] ?? [];
$primary  = $adnData['meta']['primary_dna'] ?? [];
$count    = (int)($adnData['count'] ?? 0);
$cardData = get_period_card_data($targetId, $period);

// Mapping critères : key, label, pôle négatif, pôle positif, % Y dans SVG, côté
$criteriaDefs = criteria_defs();
$criteriaMap = [];
foreach ([
    ['complexite', 15.3, 'left'],  ['previsibilite', 26.0, 'right'], ['intensite', 30.7, 'left'],  ['malaise', 35.4, 'right'],
    ['stylisation', 60.4, 'right'], ['dynamique', 65.2, 'left'],     ['depaysement', 74.7, 'left'], ['coherence', 90.1, 'right'],
] as [$ck, $cy, $cs]) {
    $criteriaMap[] = ['key' => $ck, 'label' => $criteriaDefs[$ck]['short'], 'neg' => $criteriaDefs[$ck]['neg'],
                      'pos' => $criteriaDefs[$ck]['pos'], 'pct_y' => $cy, 'side' => $cs];
}

$keys = array_column($criteriaMap, 'key');

// Calcul scores et pourcentages
$totalAbs = 0;
foreach ($scores as $v) $totalAbs += abs((float)$v);

$criteriaData = [];
foreach ($criteriaMap as $i => $cm) {
    $val  = (float)($scores[$i] ?? 0);
    $pct  = $totalAbs > 0 ? round(abs($val) / $totalAbs * 100, 1) : 0;
    $pole = $val > 0 ? $cm['pos'] : ($val < 0 ? $cm['neg'] : $cm['label']);
    $col  = $val > 0 ? '#B8A7E7' : ($val < 0 ? '#E8C07A' : 'rgba(255,255,255,0.25)');
    $criteriaData[] = array_merge($cm, ['val'=>$val, 'pct'=>$pct, 'pole'=>$pole, 'color'=>$col]);
}

// Archétype
function generateArchetype(array $primary, int $count): string {
    if ($count < 3) return __('carte_partage.sequence_cours_initialisation');
    if (empty($primary)) return __('carte_partage.profil_inclassifiable');
    $topKey = array_key_first($primary);
    $topVal = reset($primary);
    $pool = [
        'complexite'    => ['pos'=>[__('carte_partage.refuse_cinema_demande_rien'),__('carte_partage.puzzle_avant_plaisir')],
                            'neg'=>[__('carte_partage.prefere_clarte'),__('carte_partage.mefiant_envers_obscurantisme')]],
        'previsibilite' => ['pos'=>[__('carte_partage.aime_anticiper_chaque_retournement'),__('carte_partage.confort_dans_structure')],
                            'neg'=>[__('carte_partage.allergique_recit_previsible'),__('carte_partage.aime_etre_pris_surprise')]],
        'intensite'     => ['pos'=>[__('carte_partage.cinema_comme_experience_emotionnelle_2'),__('carte_partage.cherche_etre_emu')],
                            'neg'=>[__('carte_partage.observe_impliquer'),__('carte_partage.garde_distances')]],
        'malaise'       => ['pos'=>[__('carte_partage.inconfort_comme_critere'),__('carte_partage.attire_cinema_derange')],
                            'neg'=>[__('carte_partage.cinema_comme_refuge'),__('carte_partage.cherche_reconfort')]],
        'stylisation'   => ['pos'=>[__('carte_partage.voit_chaque_plan_comme_peinture'),__('carte_partage.esthetique_abord')],
                            'neg'=>[__('carte_partage.verite_brute_avant_tout'),__('carte_partage.mefiant_envers_films_trop_beaux')]],
        'dynamique'     => ['pos'=>[__('carte_partage.veut_etre_tenu_haleine'),__('carte_partage.rythme_prime')],
                            'neg'=>[__('carte_partage.apprecie_lenteur'),__('carte_partage.temps_suspendu_comme_plaisir')]],
        'depaysement'   => ['pos'=>[__('carte_partage.cinema_comme_passeport'),__('carte_partage.cherche_fuir_dans_chaque_film')],
                            'neg'=>[__('carte_partage.prefere_familier'),__('carte_partage.reste_ancre_dans_reel')]],
        'coherence'     => ['pos'=>[__('carte_partage.exige_vraisemblance'),__('carte_partage.incoherence_sort_film')],
                            'neg'=>[__('carte_partage.accepte_irreel_conditions'),__('carte_partage.impossible_derange')]],
    ];
    $side = $topVal > 0 ? 'pos' : 'neg';
    $opts = $pool[$topKey][$side] ?? [__('carte_partage.profil_singulier')];
    return $opts[array_rand($opts)];
}

$archetype     = generateArchetype($primary, $count);
$mutationRate  = $cardData['mutation_rate'];
$mutationColor = $mutationRate > 30 ? '#E8C07A' : ($mutationRate > 10 ? '#B8A7E7' : '#A7C7E7');
$mutationLabel = $mutationRate > 30 ? __('carte_partage.mutation_forte') : ($mutationRate > 10 ? __('carte_partage.evolution_moderee') : __('carte_partage.profil_stable_2'));

$dominantVal = 0; $dominantLabel = '';
foreach ($criteriaData as $c) {
    if (abs($c['val']) > abs($dominantVal)) { $dominantVal = $c['val']; $dominantLabel = $c['label']; }
}
$dominantColor = $dominantVal > 0 ? '#B8A7E7' : '#E8C07A';

$username    = h($targetUser['username']);
$avatar      = h($targetUser['avatar'] ?? 'assets/default-avatar.png');
$seq         = strtoupper(substr(md5($targetId), 0, 8));
$periodLabel = h(get_period_label($period));
$moviesCount = (int)$cardData['movies_count'];

// SVG inline — on garde le SVG original intact, juste on fixe width/height
$svgRaw = file_get_contents(__DIR__ . '/assets/ADN_fond.svg');
$svgRaw = preg_replace('/<\?xml[^>]+\?>/', '', $svgRaw);
// Remplacer l'ouverture SVG pour forcer les dimensions
$svgRaw = preg_replace('/<svg\s[^>]*>/', 
    '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 60.444 191.407" preserveAspectRatio="xMidYMid meet" style="width:100%;height:100%;display:block;">',
    $svgRaw);
$svgRaw = trim($svgRaw);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= _h('carte_partage.titre_onglet_sequence_adn', ['username' => $username]) ?></title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="ADN Movie">
    <meta property="og:description" content="<?= _h('commun.decouvrez_resonances') ?>">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</head>
<body>

<p class="page-label"><?= _h('carte_partage.sequence_adn_recapitulatif_2', ['periodLabel' => $periodLabel]) ?></p>
<?php if ($preview): ?><span class="preview-badge"><?= _h('carte_partage.mode_previsualisation_admin') ?></span><?php endif; ?>

<div class="controls">
    <button class="format-btn active" id="btnSquare" onclick="setFormat('square')"><?= _h('carte_partage.carre_1_1') ?></button>
    <button class="format-btn" id="btnStory"  onclick="setFormat('story')"><?= _h('carte_partage.story_9_16') ?></button>
</div>

<div id="shareCard">
    <div class="card-glow"></div>

    <div class="card-layout">

        <!-- Header -->
        <div class="c-header">
            <div class="c-logo">ADN MOVIE<span>.</span></div>
            <div class="c-period"><?= $periodLabel ?></div>
        </div>

        <!-- Corps -->
        <div class="c-body">

            <!-- Infos -->
            <div class="c-left">
                <div class="c-user">
                    <img alt="" class="c-avatar" src="<?= $avatar ?>" crossorigin="anonymous" onerror="this.src='assets/default-avatar.png'">
                    <div>
                        <div class="c-username"><?= $username ?></div>
                        <div class="c-seen"><?= _h('carte_partage.film_mois', ['moviesCount' => $moviesCount, 'moviesCount2' => $moviesCount > 1 ? 's' : '']) ?></div>
                    </div>
                </div>
                <div class="c-hsep"></div>
                <div class="c-archetype">"<?= h($archetype) ?>"</div>

                <?php if ($cardData['most_loved'] || $cardData['most_hated']): ?>
                <div class="c-films">
                    <?php if ($cardData['most_loved']): ?>
                    <div class="c-film">
                        <?php if ($cardData['most_loved']['poster']): ?>
                        <img src="<?= h($cardData['most_loved']['poster']) ?>" crossorigin="anonymous" alt="">
                        <?php endif; ?>
                        <span class="c-film-tag" style="color:#6ee7b7"><?= _h('carte_partage.aime') ?></span>
                        <span class="c-film-name"><?= h($cardData['most_loved']['title']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($cardData['most_hated']): ?>
                    <div class="c-film">
                        <?php if ($cardData['most_hated']['poster']): ?>
                        <img src="<?= h($cardData['most_hated']['poster']) ?>" crossorigin="anonymous" alt="">
                        <?php endif; ?>
                        <span class="c-film-tag" style="color:#f87171"><?= _h('carte_partage.deteste') ?></span>
                        <span class="c-film-name"><?= h($cardData['most_hated']['title']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="c-stats">
                    <div class="c-stat">
                        <span class="c-stat-val" style="color:<?= $mutationColor ?>"><?= $mutationRate ?>%</span>
                        <span class="c-stat-lbl"><?= $mutationLabel ?></span>
                    </div>
                    <?php if ($dominantLabel): ?>
                    <div class="c-stat">
                        <span class="c-stat-val" style="color:<?= $dominantColor ?>"><?= h($dominantLabel) ?></span>
                        <span class="c-stat-lbl"><?= _h('carte_partage.trait_dominant_2') ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Hélice + annotations -->
            <div class="c-right" id="cRight">
                <div class="helix-zone" id="helixZone">

                    <!-- SVG inline -->
                    <div class="helix-svg-wrap" id="helixWrap">
                        <?= $svgRaw ?>
                    </div>

                    <!-- Annotations : positionnées en JS une fois l'hélice rendue -->
                    <?php foreach ($criteriaData as $c): ?>
                    <div class="annot annot--<?= $c['side'] ?>"
                         data-pct="<?= $c['pct_y'] ?>"
                         data-side="<?= $c['side'] ?>"
                         style="top:<?= $c['pct_y'] ?>%;">
                        <span class="annot-pole"><?= h($c['pole']) ?></span>
                        <span class="annot-pct" style="color:<?= $c['color'] ?>"><?= $c['pct'] ?>%</span>
                    </div>
                    <?php endforeach; ?>

                </div>
            </div>

        </div><!-- .c-body -->

        <!-- Footer -->
        <div class="c-footer">
            <div class="c-url">adnmovie.fr</div>
            <div class="c-seq"># <?= $seq ?></div>
        </div>

    </div><!-- .card-layout -->
</div><!-- #shareCard -->

<button class="btn-export" id="btnExport" onclick="exportCard()"><?= _h('carte_partage.telecharger_ma_sequence') ?></button>

<script>
// Positionner les annotations en absolu par rapport à l'hélice
function positionAnnotations() {
    const zone  = document.getElementById('helixZone');
    const wrap  = document.getElementById('helixWrap');
    if (!zone || !wrap) return;

    const zoneRect = zone.getBoundingClientRect();
    const wrapRect = wrap.getBoundingClientRect();

    // Centre X de l'hélice dans la zone
    const helixCenterX = wrapRect.left - zoneRect.left + wrapRect.width / 2;
    const helixHalfW   = wrapRect.width / 2;
    const gap = 8; // pixels entre bord hélice et texte

    document.querySelectorAll('.annot').forEach(el => {
        const side = el.dataset.side;
        if (side === 'left') {
            el.style.right = (zoneRect.width - helixCenterX + helixHalfW + gap) + 'px';
            el.style.left  = 'auto';
        } else {
            el.style.left  = (helixCenterX + helixHalfW + gap) + 'px';
            el.style.right = 'auto';
        }
    });
}

// Attendre que le SVG soit rendu
window.addEventListener('load', positionAnnotations);
window.addEventListener('resize', positionAnnotations);

// Format
let currentFormat = 'square';
function setFormat(fmt) {
    currentFormat = fmt;
    const card = document.getElementById('shareCard');
    if (fmt === 'story') {
        card.style.width  = '304px';
        card.style.height = '540px';
        card.classList.add('story');
    } else {
        card.style.width  = '540px';
        card.style.height = '540px';
        card.classList.remove('story');
    }
    document.getElementById('btnSquare').classList.toggle('active', fmt === 'square');
    document.getElementById('btnStory').classList.toggle('active', fmt === 'story');
    setTimeout(positionAnnotations, 50);
}

// Export
async function exportCard() {
    const btn = document.getElementById('btnExport');
    btn.disabled = true;
    btn.textContent = __('carte_partage.generation');
    try {
        const card  = document.getElementById('shareCard');
        const scale = currentFormat === 'square' ? 2.0 : 3.55;

        // Forcer toutes les CSS vars du SVG avant capture
        const svgEl = card.querySelector('svg');
        if (svgEl) {
            const style = window.getComputedStyle(svgEl);
            // Inline les couleurs des noeuds
            svgEl.querySelectorAll('[fill^="var("]').forEach(el => {
                const f = el.getAttribute('fill');
                const computed = getComputedStyle(svgEl).getPropertyValue(
                    f.replace('var(','').replace(')','').trim()
                ).trim();
                if (computed) el.setAttribute('fill', computed);
            });
        }

        const canvas = await html2canvas(card, {
            scale,
            useCORS: true,
            allowTaint: true,
            backgroundColor: '#07080f',
            logging: false,
            ignoreElements: el => false,
        });

        const a = document.createElement('a');
        a.download = 'adn-movie-<?= $username ?>-' + currentFormat + '.png';
        a.href = canvas.toDataURL('image/png', 1.0);
        a.click();
    } catch(e) {
        console.error(e);
        alert(__('carte_partage.erreur') + e.message);
    } finally {
        btn.disabled = false;
        btn.textContent = __('carte_partage.telecharger_ma_sequence');
    }
}
</script>
</body>
</html>