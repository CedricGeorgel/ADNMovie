<?php
/**
 * SOUTENIR.PHP : page « Soutenir le projet », liée depuis le pied de page.
 * Présente le statut Symbiote comme un merci aux soutiens, pas comme une offre : tout le site reste ouvert à tous.
 * Symbiote (users.is_symbiote) est indépendant du rôle VIP ; ne pas parler du lecteur vidéo ici.
 * Les avantages décrits ici : points ×2 (functions/levels.php), port doré et mutagènes Aurum
 * (functions/mutations_logic.php), badge Symbiote (functions/auth_role_helper.php).
 */
require_once 'functions/utils.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';

$currentUser = isset($_SESSION['user_id']) ? get_user_by_id($_SESSION['user_id']) : null;
$isSymbiote  = !empty($currentUser['is_symbiote']);
$contactUrl  = $currentUser ? 'report.php' : 'login.php';
// Ko-fi : le webhook (api/kofi_webhook.php) active le statut Symbiote d'après le pseudo écrit dans le message
const KOFI_PAGE  = 'https://ko-fi.com/cedricgeorgel';
const KOFI_EMBED = 'https://ko-fi.com/cedricgeorgel/?hidefeed=true&widget=true&embed=true&preview=true';

$gifts = [
    ['code' => 'SÉQ', 'mol' => null, 'name' => 'Séquence accélérée',
     'text' => 'Ta séquence se complète deux fois plus vite : les mutagènes et les ports du laboratoire se débloquent plus tôt.'],
    ['code' => 'PORT', 'mol' => null, 'name' => 'Port doré',
     'text' => 'Un port de plus de chaque côté de l\'hélice, réservé aux mutagènes Aurum.'],
    ['code' => 'AU-01', 'mol' => 'cat', 'name' => 'Catalyseur',
     'text' => 'Renforce les autres mutagènes du même côté : Surexpression, Mutation spontanée, Greffe de genre, Souche B et Entropie frappent plus fort.'],
    ['code' => 'AU-02', 'mol' => 'fix', 'name' => 'Fixateur',
     'text' => 'Ta mutation tient 48 h au lieu de 24 h.'],
    ['code' => 'SYM', 'mol' => null, 'name' => 'Badge Symbiote',
     'text' => 'Un badge doré « Symbiote » à côté de ton pseudo, sur ton profil.'],
    ['code' => 'BIENTÔT', 'mol' => null, 'name' => 'Hélice à tes couleurs', 'soon' => true,
     'text' => 'Une teinte d\'hélice rien qu\'à toi, visible sur ton profil public.'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Soutenir le projet - ADN Movie</title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Soutenir ADN Movie">
    <meta property="og:description" content="Un projet passionné, sans pub. Un petit merci pour celles et ceux qui le soutiennent.">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <meta name="theme-color" content="#050505">
    <style>
        .sp-wrap { max-width: 720px; margin: 40px auto; padding: 0 16px 48px; }
        .sp-title { font-weight: 900; letter-spacing: -1px; margin: 0 0 10px; }
        .sp-lead { color: var(--text-muted); font-size: 0.92rem; line-height: 1.7; margin: 0 0 12px; }
        .sp-thanks { margin: 22px 0 0; padding: 14px 16px; border-radius: 12px; border: 1px solid rgba(240,194,127,0.35); background: rgba(240,194,127,0.06); color: #f0c27f; font-size: 0.85rem; }
        .sp-h2 { margin: 36px 0 14px; font-size: 0.7rem; letter-spacing: 2px; text-transform: uppercase; color: var(--text-dim); }
        .sp-gifts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .sp-gift { display: grid; grid-template-columns: 42px minmax(0, 1fr); gap: 12px; align-items: start; padding: 14px; border-radius: 14px; border: 1px solid var(--border); background: rgba(255,255,255,0.02); }
        .sp-gift.is-soon { opacity: 0.6; border-style: dashed; }
        .sp-glyph { width: 42px; height: 42px; border-radius: 10px; display: grid; place-items: center; border: 1px solid rgba(240,194,127,0.3); background: rgba(240,194,127,0.05); color: #f0c27f; font: 800 0.5rem/1 monospace; letter-spacing: 0.5px; text-align: center; }
        .sp-glyph svg { width: 34px; height: 34px; }
        /* mêmes règles que les molécules du laboratoire (assets/mutagenes.css) */
        .sp-glyph .mol { display: block; overflow: visible; }
        .sp-glyph .mol .b { stroke: currentColor; stroke-width: 1.4; stroke-linecap: round; fill: none; opacity: 0.85; }
        .sp-glyph .mol .b.dash { stroke-dasharray: 1.8 2.2; opacity: 0.55; }
        .sp-glyph .mol .b.faint { opacity: 0.35; }
        .sp-glyph .mol .a { fill: currentColor; }
        .sp-glyph .mol .a.h { fill: #0a0c10; stroke: currentColor; stroke-width: 1.2; }
        .sp-glyph .mol .a.hi { fill: currentColor; filter: drop-shadow(0 0 2.5px currentColor); }
        .sp-glyph .mol .halo { fill: currentColor; opacity: 0.12; }
        .sp-code { display: block; font: 700 0.58rem/1 monospace; letter-spacing: 0.8px; color: #f0c27f; margin-bottom: 4px; }
        .sp-name { display: block; font-weight: 800; font-size: 0.88rem; color: var(--text-main); margin-bottom: 4px; }
        .sp-text { font-size: 0.78rem; line-height: 1.55; color: var(--text-muted); margin: 0; }
        .sp-how { margin-top: 36px; padding: 20px; border-radius: 16px; border: 1px solid rgba(240,194,127,0.3); background: rgba(240,194,127,0.04); }
        .sp-how p { margin: 0 0 12px; font-size: 0.85rem; line-height: 1.7; color: var(--text-muted); }
        .sp-how strong { color: var(--text-main); }
        .sp-pseudo { color: #f0c27f !important; }
        .sp-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin-top: 16px; }
        .sp-btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 18px; border-radius: 10px; border: 1px solid rgba(240,194,127,0.55); background: rgba(240,194,127,0.12); color: #f0c27f; font-weight: 800; font-size: 0.8rem; letter-spacing: 0.5px; cursor: pointer; text-decoration: none; }
        .sp-btn:hover { background: rgba(240,194,127,0.2); }
        .sp-btn:focus-visible { outline: 2px solid #f0c27f; outline-offset: 3px; }
        .sp-link { font-size: 0.78rem; color: var(--text-dim); }
        .sp-kofi { margin-top: 16px; border-radius: 12px; overflow: hidden; background: #f9f9f9; }
        .sp-kofi iframe { display: block; border: none; width: 100%; height: 620px; }
        .sp-note { margin-top: 30px; font-size: 0.85rem; line-height: 1.7; color: var(--text-muted); }
        .sp-note a { color: var(--pastel-blue); }
        @media (max-width: 600px) { .sp-gifts { grid-template-columns: minmax(0, 1fr); } }
    </style>
</head>
<body>
<div class="container">
    <?php renderHeader($currentUser); ?>

    <main class="sp-wrap">
        <h1 class="sp-title">SOUTENIR LE PROJET</h1>
        <p class="sp-lead">ADN Movie est un projet passionné, sans pub et sans abonnement. Le faire tourner a un petit coût (serveur, données), alors si tu as envie de donner un coup de main, c'est possible.</p>
        <p class="sp-lead">Rien n'est obligatoire : tout le site reste ouvert à tous, que tu soutiennes ou non. C'est juste notre façon de dire merci à celles et ceux qui le font. En biologie, la symbiose, c'est quand deux organismes s'aident l'un l'autre : celles et ceux qui soutiennent ADN Movie deviennent des <strong style="color:#f0c27f;">Symbiotes</strong>.</p>

        <?php if ($isSymbiote): ?>
        <div class="sp-thanks">Tu es déjà Symbiote. Merci, vraiment.</div>
        <?php endif; ?>

        <h2 class="sp-h2">Un petit cadeau pour les Symbiotes</h2>
        <div class="sp-gifts">
            <?php foreach ($gifts as $g): ?>
            <div class="sp-gift<?= !empty($g['soon']) ? ' is-soon' : '' ?>">
                <span class="sp-glyph"<?= $g['mol'] ? ' data-mol="' . h($g['mol']) . '"' : '' ?> aria-hidden="true"><?= $g['mol'] ? '' : h($g['code']) ?></span>
                <div>
                    <?php if ($g['mol']): ?><span class="sp-code"><?= h($g['code']) ?></span><?php endif; ?>
                    <span class="sp-name"><?= h($g['name']) ?></span>
                    <p class="sp-text"><?= h($g['text']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <h2 class="sp-h2">Comment faire</h2>
        <div class="sp-how">
            <p>Le soutien passe par Ko-fi, du montant que tu veux.
            <strong>Écris ton pseudo ADN Movie dans le message</strong> (ou utilise la même adresse e-mail que ton compte) : ton statut Symbiote s'active tout seul.</p>
            <?php if ($currentUser): ?>
            <p>Ton pseudo : <strong class="sp-pseudo"><?= h($currentUser['username'] ?? '') ?></strong></p>
            <?php else: ?>
            <p>Pas encore de compte ? <a href="login.php" style="color:var(--pastel-blue);">Crée-le d'abord</a>, pour qu'on puisse te reconnaître.</p>
            <?php endif; ?>
            <div class="sp-actions">
                <button type="button" class="sp-btn" id="spKofiBtn" aria-expanded="false" aria-controls="spKofi">Soutenir sur Ko-fi</button>
                <a class="sp-link" href="<?= h(KOFI_PAGE) ?>" target="_blank" rel="noopener">ou ouvrir Ko-fi dans un nouvel onglet</a>
            </div>
            <div class="sp-kofi" id="spKofi" hidden></div>
        </div>

        <p class="sp-note">
            Un souci, ou ton statut ne s'est pas activé ? <a href="<?= h($contactUrl) ?>">Envoie-nous un ticket</a>, on s'en occupe.
            Et si tu préfères simplement noter des films et en parler autour de toi, c'est déjà un très beau soutien.
        </p>
    </main>
</div>
<?php renderFooter(); ?>
<script src="assets/js/molecules.js?v=<?= filemtime('assets/js/molecules.js') ?>"></script>
<script>
document.querySelectorAll('.sp-glyph[data-mol]').forEach(function (g) { g.innerHTML = window.MUT_MOL(g.dataset.mol); });

// Panneau Ko-fi : chargé seulement quand on le demande
(function () {
    var btn = document.getElementById('spKofiBtn'), box = document.getElementById('spKofi');
    if (!btn || !box) return;
    btn.addEventListener('click', function () {
        var open = box.hidden;
        if (open && !box.firstChild) {
            var f = document.createElement('iframe');
            f.id = 'kofiframe';
            f.src = <?= json_encode(KOFI_EMBED) ?>;
            f.title = 'Soutenir ADN Movie sur Ko-fi';
            box.appendChild(f);
        }
        box.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        btn.textContent = open ? 'Fermer Ko-fi' : 'Soutenir sur Ko-fi';
        if (open) box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
})();
</script>
</body>
</html>
