<?php
require_once __DIR__ . '/functions/i18n.php';
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once 'functions/utils.php'; 
require_once 'config/settings.php';
require_once 'functions/core_db.php';
require_once 'functions/badges.php';
require_once 'functions/kofi.php';
require_once 'functions/mutations_logic.php';
require_once 'components/header.php';
require_once 'components/nav.php';
require_once 'components/footer.php';
require_once 'components/movie-card.php';
require_once 'components/roadmap-widget.php';
require_once 'components/management-card.php';

require_role('admin');

$currentUser  = get_user_by_id($_SESSION['user_id']);
$bannerConfig = get_site_banner_config();
$kofiPayments = kofi_recent(15);
$purges       = mut_purges(50);   // purges CAS9 du laboratoire, annulables
$kofiPending  = kofi_pending_count();
$kofiLabels   = ['pseudo' => 'pseudo', 'email' => 'e-mail', 'manuel' => 'à la main',
                 'ambigu' => 'Plusieurs pseudos dans le message', 'aucun' => 'Aucun Spécimen reconnu', 'ecarte' => 'Écarté'];

$cronLogPath = 'config/cron_status.json';
$cronHistory = [];
$lastCronHuman = "Jamais";
if (file_exists($cronLogPath)) {
    $cronHistory = json_decode(file_get_contents($cronLogPath), true) ?: [];
    if (!empty($cronHistory)) {
        $lastRun = $cronHistory[0]['last_run'];
        $lastTs  = strtotime($lastRun);
        $lastCronHuman = (date('Y-m-d') === date('Y-m-d', $lastTs)) ? date('H:i', $lastTs) : date('d/m', $lastTs);
    }
}

$userCount    = (int)db_fetch_one('SELECT COUNT(*) AS cnt FROM users WHERE is_anonymized = 0 AND id != ?', [ORACLE_USER_ID ?? 'IA-ORACLE-001'])['cnt'];
$totalMovies  = (int)db_fetch_one('SELECT COUNT(*) AS cnt FROM movies')['cnt'];
$totalSeries  = (int)db_fetch_one('SELECT COUNT(*) AS cnt FROM series')['cnt'];
$ratings7j    = (int)db_fetch_one('SELECT COUNT(*) AS cnt FROM ratings WHERE rated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND user_id != ?', ['IA-ORACLE-001'])['cnt']
              + (int)db_fetch_one('SELECT COUNT(*) AS cnt FROM series_ratings WHERE rated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND user_id != ?', ['IA-ORACLE-001'])['cnt'];
$newUsersThisWeek = (int)db_fetch_one(
    "SELECT COUNT(*) AS cnt FROM users
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
       AND is_anonymized = 0 AND id != 'IA-ORACLE-001'"
)['cnt'];
$newUsersLastWeek = (int)db_fetch_one(
    "SELECT COUNT(*) AS cnt FROM users
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) + 7 DAY)
       AND created_at  <  DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
       AND is_anonymized = 0 AND id != 'IA-ORACLE-001'"
)['cnt'];
if ($newUsersLastWeek > 0) {
    $newUsersEvol = round(($newUsersThisWeek - $newUsersLastWeek) / $newUsersLastWeek * 100);
    $newUsersEvolStr = ($newUsersEvol >= 0 ? '+' : '') . $newUsersEvol . '%';
    $newUsersEvolColor = $newUsersEvol >= 0 ? '#9dffb0' : '#FA6B6B';
} elseif ($newUsersThisWeek > 0) {
    $newUsersEvolStr  = 'nouveau';
    $newUsersEvolColor = '#9dffb0';
} else {
    $newUsersEvolStr  = '—';
    $newUsersEvolColor = 'var(--text-dim)';
}

$topMovies = db_fetch_all('SELECT m.tmdb_id, m.title, m.poster, m.year, m.total_votes FROM movies m ORDER BY m.total_votes DESC LIMIT 3');

$badgeLibrary = get_badge_library();
uasort($badgeLibrary, fn($a, $b) => strcmp($a['label'], $b['label']));
$allUsers = db_fetch_all('SELECT id, username, avatar, role, is_flagged FROM users WHERE is_anonymized = 0');
$activityRows = db_fetch_all('SELECT user_id, COUNT(*) AS cnt FROM ratings WHERE scores IS NOT NULL GROUP BY user_id');
$accessAttempts = db_fetch_all(
    "SELECT aa.*, u.username FROM access_attempts aa
     LEFT JOIN users u ON aa.user_id = u.id
     ORDER BY aa.created_at DESC LIMIT 50"
);
$userActivity = array_column($activityRows, 'cnt', 'user_id');
?>
<!DOCTYPE html>
<html lang="<?= i18n_lang() ?>">
<head>
    <?php i18n_head(); ?>
    <meta charset="UTF-8">
    <title>Centre de commande · ADN Movie</title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/Icons/Logo3.png">
    <meta property="og:site_name" content="ADN Movie">
    <meta property="og:type" content="website">
    <meta property="og:title" content="ADN Movie">
    <meta property="og:description" content="Découvrez vos résonances cinématographiques">
    <meta property="og:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:image" content="https://adnmovie.fr/assets/Icons/Named_logo1.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <meta name="theme-color" content="#050505">
</head>
<body class="page-admin">
    <div class="container">
        <?php renderHeader($currentUser); ?>
        <nav class="admin-tabs" aria-label="Sections de l'admin">
            <a href="admin.php" aria-current="page">Centre de commande</a>
            <a href="admin_kpi.php">Indicateurs</a>
        </nav>
        <main class="dash-container">

            <div class="stats-banner responsive-stats">
                <div class="widget stat-mini cron-active" style="cursor:pointer;" onclick="openCronModal()">
                    <h3 style="color:var(--pastel-blue);"><?= $lastCronHuman ?></h3>
                    <p>Cron Master</p>
                </div>
                <div class="widget stat-mini" style="cursor:pointer;" onclick="openCitoyensModal()"><h3><?= $userCount ?></h3><p>Citoyens</p></div>
                <div class="widget stat-mini"><h3><?= $totalMovies ?></h3><p>Films</p></div>
                <div class="widget stat-mini"><h3><?= $totalSeries ?></h3><p>Séries</p></div>
                <div class="widget stat-mini"><h3><?= $ratings7j ?></h3><p>Ratings 7j</p></div>
                <div class="widget stat-mini"><h3><?= $newUsersThisWeek ?> <span style="font-size:0.6rem;color:<?= $newUsersEvolColor ?>"><?= $newUsersEvolStr ?></span></h3><p>Nouveaux (sem.)</p></div>
            </div>

            <div class="main-column">
                <div class="widget">
                    <div class="widget-title">Badges & Accréditation</div>
                    <div class="admin-search-box" style="margin-bottom:20px;">
                        <div class="autocomplete-wrapper">
                            <input type="text" id="userSearchDisplay" class="admin-select" placeholder="Pseudo citoyen..." autocomplete="off">
                            <input type="hidden" id="targetUser" value="">
                            <div id="autocompleteResults" class="autocomplete-dropdown"></div>
                        </div>
                    </div>
                    <div id="userDetailsPanel" class="user-details-panel" style="display:none;">
                        <div class="panel-header" style="display:flex;align-items:center;gap:15px;margin-bottom:15px;">
                            <a id="panelAvatarLink" href="#" target="_blank" rel="noopener" title="Voir le profil public" aria-label="Voir le profil public" style="display:block;flex-shrink:0;line-height:0;"><img alt="" id="panelAvatar" src="" class="panel-avatar" style="width:60px;height:60px;border-radius:50%;object-fit:cover;"></a>
                            <div class="panel-info"><h2 id="panelUsername" style="margin:0;font-size:1.2rem;">---</h2><p id="panelId" class="panel-id-tag" style="margin:0;font-size:0.8rem;color:var(--text-dim);">ID: ---</p></div>
                        </div>
                        <div class="panel-stats-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:20px;">
                            <div class="p-stat" style="background:var(--card-bg);padding:10px;border-radius:8px;text-align:center;border:1px solid var(--border);"><span id="panelVoteCount" class="p-val" style="display:block;font-size:1.5rem;font-weight:900;">0</span><span class="p-lab" style="font-size:0.7rem;color:var(--text-dim);text-transform:uppercase;">Votes ADN</span></div>
                            <div class="p-stat" style="background:var(--card-bg);padding:10px;border-radius:8px;text-align:center;border:1px solid var(--border);"><span id="panelSeenCount" class="p-val" style="display:block;font-size:1.5rem;font-weight:900;">0</span><span class="p-lab" style="font-size:0.7rem;color:var(--text-dim);text-transform:uppercase;">Films Vus</span></div>
                        </div>
                        <div id="panelBadgesList" class="p-badges-flex" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;"></div>
                        <div class="panel-actions-box" style="border-top:1px solid var(--border);padding-top:15px;">
                            <select id="targetBadge" class="admin-select" style="width:100%;margin-bottom:15px;"><?php foreach ($badgeLibrary as $key => $badge): ?><option value="<?= h($key) ?>"><?= h($badge['label']) ?></option><?php endforeach; ?></select>
                            <div class="admin-btns-row" style="display:flex;gap:10px;"><button id="btnAward" class="btn-base active" style="flex:2;">Octroyer</button><button id="btnRevoke" class="btn-base btn-danger-soft" style="flex:1;">Révoquer</button></div>
                        </div>

                        <div class="panel-actions-box" style="border-top:1px solid var(--border);padding-top:15px;margin-top:15px;">
                            <p style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:var(--text-dim);margin-bottom:10px;font-weight:800;">Accréditation</p>
                            <div class="admin-btns-row" style="display:flex;gap:10px;align-items:center;">
                                <select id="targetRole" class="admin-select" style="flex:1;margin:0;">
                                    <?php if (has_role('superadmin')): ?><option value="admin">Administrateur</option><?php endif; ?>
                                    <option value="moderator">Modérateur</option>
                                    <option value="user">Spécimen (user)</option>
                                    <option value="vip">VIP</option>
                                </select>
                                <button id="btnSetRole" class="btn-base" style="flex:1;">Définir</button>
                            </div>
                            <button id="btnSymbiote" class="btn-base" style="width:100%;margin-top:10px;" title="Membre qui soutient le projet : points ×2, port doré, badge Symbiote">Rendre Symbiote</button>
                            <button id="btnFlagUser" class="btn-base btn-danger-soft" style="width:100%;margin-top:10px;">🚩 Signaler</button>
                        </div>
                    </div>
                </div>

                <div class="admin-bento">

                    <div class="widget">
                        <div class="widget-title">Bandeau d'annonce</div>
                        <?php if (isset($_GET['banner_saved'])): ?>
                        <p style="color:#9dffb0;font-size:0.75rem;margin-bottom:12px;">✓ Bandeau sauvegardé.</p>
                        <?php endif; ?>
                        <form method="POST" action="api/api_banner_save.php">
                            <div class="form-group" style="margin-bottom:14px;">
                                <textarea name="message" rows="3" class="admin-select" placeholder="Message du bandeau…" style="width:100%;flex:1;resize:none;"><?= htmlspecialchars($bannerConfig['message'], ENT_QUOTES) ?></textarea>
                            </div>
                            <div class="form-group" style="margin-bottom:14px;">
                                <p style="font-size:0.65rem;text-transform:uppercase;letter-spacing:1px;color:var(--text-dim);margin-bottom:8px;font-weight:800;">Couleur</p>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <?php foreach (['blue','green','red','yellow','orange','purple'] as $c): ?>
                                    <label style="display:flex;align-items:center;gap:4px;cursor:pointer;font-size:0.7rem;">
                                        <input type="radio" name="color" value="<?= $c ?>" <?= $bannerConfig['color'] === $c ? 'checked' : '' ?>>
                                        <span class="site-banner site-banner--<?= $c ?>" style="padding:2px 8px;border-radius:4px;font-size:0.6rem;"><?= ucfirst($c) ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom:14px;display:flex;align-items:center;gap:8px;">
                                <input type="checkbox" name="is_active" id="bannerActive" value="1" <?= $bannerConfig['is_active'] ? 'checked' : '' ?>>
                                <label for="bannerActive" style="font-size:0.75rem;cursor:pointer;">Activer le bandeau</label>
                            </div>
                            <button type="submit" class="btn-base active" style="width:100%;margin-top:auto;">Enregistrer</button>
                        </form>
                    </div>

                    <div class="widget">
                        <div class="widget-title">Notification push</div>
                        <div id="push-broadcast-msg" style="display:none;font-size:0.75rem;margin-bottom:12px;"></div>
                        <div class="admin-bento-inputs">
                            <input id="pb-title" type="text" class="admin-select" placeholder="Titre…" maxlength="80" style="width:100%;">
                            <textarea id="pb-body" class="admin-select" placeholder="Message…" maxlength="200" style="width:100%;flex:1;resize:none;"></textarea>
                            <button class="btn-base active" style="width:100%;margin-top:auto;" onclick="pushBroadcast()">Envoyer à tous</button>
                        </div>
                    </div>

                    <div class="widget" id="kofi"<?= $kofiPending ? ' data-force-open style="border-color:rgba(255,170,90,0.55);box-shadow:0 0 0 1px rgba(255,170,90,0.25);"' : '' ?>>
                        <div class="widget-title">
                            <span>Soutiens Ko-fi</span>
                            <?php if ($kofiPending): ?><span class="wt-push" style="background:rgba(255,170,90,0.15);color:#ffaa5a;border:1px solid rgba(255,170,90,0.45);border-radius:20px;padding:2px 10px;font-size:0.65rem;letter-spacing:0.5px;"><?= $kofiPending ?> à traiter</span><?php endif; ?>
                        </div>
                        <p style="font-size:0.72rem;color:var(--text-dim);margin-bottom:12px;">Le statut Symbiote s'active tout seul quand le message contient un pseudo, ou que l'e-mail du paiement est celui d'un compte. Sinon, le paiement passe en orange : active le bon Spécimen, ou écarte-le s'il concerne un autre projet.</p>
                        <?php if (!$kofiPayments): ?>
                        <p style="font-size:0.75rem;color:var(--text-dim);">Aucun paiement reçu pour l'instant.</p>
                        <?php else: ?>
                        <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;max-height:320px;overflow-y:auto;">
                            <?php foreach ($kofiPayments as $k):
                                $ok   = !empty($k['user_id']);
                                $todo = !$ok && in_array($k['matched_by'], ['aucun', 'ambigu'], true);
                                $edge = $ok ? 'rgba(240,194,127,0.35)' : ($todo ? 'rgba(255,170,90,0.6)' : 'var(--border)');
                            ?>
                            <li style="padding:8px 10px;border-radius:8px;background:<?= $todo ? 'rgba(255,170,90,0.08)' : 'var(--card-bg)' ?>;border:1px solid <?= $edge ?>;font-size:0.72rem;<?= !$ok && !$todo ? 'opacity:0.55;' : '' ?>">
                                <div style="display:flex;justify-content:space-between;gap:8px;">
                                    <strong><?= h($k['from_name'] ?: 'Anonyme') ?></strong>
                                    <span style="color:var(--text-dim);white-space:nowrap;"><?= h($k['amount'] . ' ' . $k['currency']) ?>, <?= h(date('d/m/Y', strtotime($k['created_at']))) ?></span>
                                </div>
                                <?php if (trim((string)$k['message']) !== ''): ?>
                                <div style="color:var(--text-dim);margin-top:3px;word-break:break-word;">« <?= h(mb_strimwidth($k['message'], 0, 160, '…')) ?> »</div>
                                <?php endif; ?>
                                <div style="margin-top:4px;color:<?= $ok ? '#f0c27f' : 'var(--text-dim)' ?>;">
                                    <?php if ($ok): ?>Symbiote : <a href="adn.php?id=<?= urlencode($k['user_id']) ?>" target="_blank" rel="noopener" style="color:inherit;"><?= h($k['username'] ?? $k['user_id']) ?></a> (<?= h($kofiLabels[$k['matched_by']] ?? $k['matched_by']) ?>)
                                    <?php else: ?><span style="<?= $todo ? 'color:#ffaa5a;font-weight:700;' : '' ?>"><?= h($kofiLabels[$k['matched_by']] ?? 'Aucun Spécimen reconnu') ?></span><?php endif; ?>
                                </div>
                                <?php if ($todo): ?>
                                <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap;">
                                    <input type="text" class="admin-select kofi-user" list="kofiUsers" placeholder="Pseudo du Spécimen" aria-label="Pseudo du Spécimen à rendre Symbiote" style="flex:1;min-width:120px;margin:0;font-size:0.72rem;padding:6px 8px;">
                                    <button type="button" class="btn-base active" style="font-size:0.68rem;padding:6px 10px;" onclick="kofiResolve(<?= (int)$k['id'] ?>, 'assign', this)">Rendre Symbiote</button>
                                    <button type="button" class="btn-base" style="font-size:0.68rem;padding:6px 10px;" onclick="kofiResolve(<?= (int)$k['id'] ?>, 'ignore', this)">Écarter</button>
                                </div>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($kofiPending): ?>
                        <datalist id="kofiUsers"><?php foreach ($allUsers as $u): ?><option value="<?= h($u['username']) ?>"><?php endforeach; ?></datalist>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="widget" id="purges">
                        <div class="widget-title">
                            <span>Purges CAS9</span>
                            <?php if ($purges): ?><span class="wt-push" style="color:var(--text-dim);font-size:0.65rem;"><?= count($purges) ?></span><?php endif; ?>
                        </div>
                        <p style="font-size:0.72rem;color:var(--text-dim);margin-bottom:12px;">Une purge n'efface aucune note : celles d'avant ne comptent plus pour l'ADN ni pour les recos. Annuler la purge les remet en jeu et recalcule l'ADN. La recharge de 30 jours reste.</p>
                        <?php if (!$purges): ?>
                        <p style="font-size:0.75rem;color:var(--text-dim);">Aucune purge en place.</p>
                        <?php else: ?>
                        <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;max-height:320px;overflow-y:auto;">
                            <?php foreach ($purges as $p): ?>
                            <li style="padding:8px 10px;border-radius:8px;background:var(--card-bg);border:1px solid var(--border);font-size:0.72rem;display:flex;align-items:center;gap:10px;">
                                <div style="flex:1;min-width:0;">
                                    <a href="adn.php?id=<?= urlencode($p['user_id']) ?>" target="_blank" rel="noopener" style="color:var(--text-main);font-weight:700;"><?= h($p['username'] ?? $p['user_id']) ?></a>
                                    <span style="color:var(--text-dim);">ADN <?= $p['media'] === 'film' ? 'films' : 'séries' ?>, le <?= h(date('d/m/Y à H:i', strtotime($p['purged_at']))) ?></span>
                                    <div style="color:var(--text-dim);margin-top:2px;"><?= (int)$p['hidden'] ?> note<?= $p['hidden'] > 1 ? 's' : '' ?> ignorée<?= $p['hidden'] > 1 ? 's' : '' ?></div>
                                </div>
                                <button type="button" class="btn-base" style="font-size:0.68rem;padding:6px 10px;white-space:nowrap;" onclick="unpurge('<?= h($p['user_id']) ?>', '<?= h($p['media']) ?>', this)">Annuler la purge</button>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </div>

                    <div class="widget" id="ntWidget">
                        <div class="widget-title">Recalcul nocturne TMDB</div>
                        <p style="font-size:0.75rem;color:var(--text-dim);margin-bottom:14px;">
                            Recalcule tous les films et séries depuis TMDB (fiches, saga, providers, note Oracle), puis importe les contenus manquants d'Apple TV+, Netflix, Prime Video, Disney+ et Canal+.<br>
                            Tourne en tâche de fond sur le serveur : tu peux fermer la page. Se relance tout seul en cas d'arrêt et reprend là où il en était.
                        </p>
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px;">
                            <span id="ntState" style="font-size:0.68rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--text-dim);">Chargement…</span>
                            <span id="ntPct" style="font-size:1.3rem;font-weight:900;color:var(--pastel-blue);"></span>
                        </div>
                        <div style="height:6px;background:rgba(255,255,255,0.08);border-radius:3px;overflow:hidden;margin-bottom:10px;">
                            <div id="ntBar" style="height:100%;width:0%;background:var(--pastel-blue);transition:width 0.4s;border-radius:3px;"></div>
                        </div>
                        <div id="ntStep" style="font-size:0.78rem;margin-bottom:4px;"></div>
                        <div id="ntEta" style="font-size:0.72rem;color:var(--text-dim);margin-bottom:12px;"></div>
                        <div id="ntMsg" style="display:none;font-size:0.75rem;margin-bottom:10px;"></div>
                        <div id="ntLog" style="display:none;font-size:0.68rem;font-family:monospace;white-space:pre-wrap;word-break:break-word;padding:8px 10px;background:var(--card-bg);border:1px solid var(--border);border-radius:6px;margin-bottom:12px;max-height:130px;overflow-y:auto;"></div>
                        <div style="display:flex;gap:8px;">
                            <button id="ntStart" class="btn-base active" style="flex:1;" onclick="ntStart(false)" disabled>▶ Lancer le recalcul</button>
                            <button id="ntStop" class="btn-base btn-danger-soft" style="flex:1;display:none;" onclick="ntStop()">■ Arrêter</button>
                        </div>
                        <button id="ntRestart" class="btn-base" style="width:100%;margin-top:8px;font-size:0.75rem;display:none;" onclick="ntStart(true)">↺ Repartir de zéro</button>
                    </div>

                </div>
            </div>
        </main>

        <section style="margin-top:40px;">
            <div class="widget">
                <div class="widget-title">
                    Tentatives d'accès bloquées
                    <span class="wt-push" style="font-size:0.65rem;color:var(--text-dim);font-weight:400;">50 dernières</span>
                </div>
                <?php if (empty($accessAttempts)): ?>
                    <p style="color:var(--text-dim);font-size:0.8rem;padding:10px 0;">Aucune tentative enregistrée.</p>
                <?php else: ?>
                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:0.75rem;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--border);color:var(--text-dim);text-transform:uppercase;letter-spacing:1px;font-size:0.6rem;">
                                <th style="text-align:left;padding:8px 6px;">Utilisateur</th>
                                <th style="text-align:left;padding:8px 6px;">Page</th>
                                <th style="text-align:left;padding:8px 6px;">Rôle requis</th>
                                <th style="text-align:left;padding:8px 6px;">IP</th>
                                <th style="text-align:left;padding:8px 6px;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($accessAttempts as $a): ?>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.04);">
                                <td style="padding:8px 6px;color:var(--pastel-blue);">
                                    <?= $a['username'] ? h($a['username']) : '<span style="opacity:0.4;">Inconnu</span>' ?>
                                </td>
                                <td style="padding:8px 6px;font-family:monospace;"><?= h($a['page']) ?></td>
                                <td style="padding:8px 6px;">
                                    <span style="background:rgba(248,113,113,0.1);color:#f87171;border:1px solid rgba(248,113,113,0.25);padding:2px 7px;border-radius:4px;font-size:0.65rem;font-weight:700;">
                                        <?= h($a['required_role']) ?>
                                    </span>
                                </td>
                                <td style="padding:8px 6px;font-family:monospace;opacity:0.5;"><?= h($a['ip'] ?? '–') ?></td>
                                <td style="padding:8px 6px;font-family:monospace;opacity:0.6;"><?= date('d/m H:i', strtotime($a['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="admin-management-section" id="management" style="margin-top:40px;">
            <div class="widget-title">Roadmap, bugs et features</div>
            <?php $activeTab = $_GET['tab'] ?? 'roadmap'; ?>
            <div class="tabs-header" style="display:flex;gap:15px;border-bottom:1px solid var(--border);margin-bottom:20px;padding-bottom:10px;">
                <button class="tab-btn <?= $activeTab === 'roadmap' ? 'active' : '' ?>" onclick="switchTab('roadmap', this)" style="background:none;border:none;font-weight:800;cursor:pointer;font-size:0.7rem;color:<?= $activeTab === 'roadmap' ? 'var(--pastel-blue)' : 'var(--text-dim)' ?>;">ROADMAP</button>
                <button class="tab-btn <?= $activeTab === 'bug' ? 'active' : '' ?>" onclick="switchTab('bug', this)" style="background:none;border:none;font-weight:800;cursor:pointer;font-size:0.7rem;color:<?= $activeTab === 'bug' ? 'var(--pastel-blue)' : 'var(--text-dim)' ?>;">BUGS</button>
                <button class="tab-btn <?= $activeTab === 'feature' ? 'active' : '' ?>" onclick="switchTab('feature', this)" style="background:none;border:none;font-weight:800;cursor:pointer;font-size:0.7rem;color:<?= $activeTab === 'feature' ? 'var(--pastel-blue)' : 'var(--text-dim)' ?>;">FEATURES</button>
                <button class="tab-btn <?= $activeTab === 'all' ? 'active' : '' ?>" onclick="switchTab('all', this)" style="background:none;border:none;font-weight:800;cursor:pointer;font-size:0.7rem;color:<?= $activeTab === 'all' ? 'var(--pastel-blue)' : 'var(--text-dim)' ?>;">TOUT</button>
            </div>
            <div id="management-container"><?php renderRoadmap($activeTab, true); ?></div>
        </section>

        <div id="cronModal" class="modal">
            <div class="modal-content" style="max-width:540px; width:100%;">
                <button class="modal-close" onclick="closeModal('cronModal')">&times;</button>
                <h3 style="margin-bottom:3px;">LOGS DE MAINTENANCE</h3>
                <p style="font-size:0.6rem; color:var(--text-dim); margin-bottom:16px;">HISTORIQUE DES 50 DERNIERS PASSAGES</p>
                <button onclick="runCronNow(this)" class="btn-base active" style="width:100%;margin-bottom:20px;">⚡ Lancer la cron maintenant</button>
                <p id="cronRunResult" style="font-size:0.72rem;text-align:center;margin:-12px 0 16px;display:none;"></p>
                <div style="max-height:65vh; overflow-y:auto; padding-right:2px;">
                    <?php if (empty($cronHistory)): ?>
                        <p style="padding:20px; text-align:center; color:var(--text-dim);">Aucun log disponible.</p>
                    <?php else: foreach ($cronHistory as $idx => $log):
                        $ts       = strtotime($log['last_run']);
                        $dateStr  = date('d/m/Y à H:i:s', $ts);
                        $mode     = $log['execution_mode'] ?? 'unknown';
                        $isCli    = ($mode === 'cli');
                        $triggerLabel = $isCli ? 'Automatique (CRON)' : 'Manuel (Modo)';
                        $triggerClass = $isCli ? 'auto' : 'manual';
                        $tasks    = $log['tasks'] ?? [];
                        $errors   = $log['errors'] ?? [];
                        $hasErrors = !empty($errors);

                        // helpers
                        $val = fn($v) => ($v === null) ? '–' : (string)$v;
                        $cls = function($v) {
                            if ($v === null) return 'zero';
                            if ($v === 0)    return 'zero';
                            return 'ok';
                        };

                        $oracleFilms = $tasks['oracle_films_cleaned'] ?? null;
                        $oracleCount = is_array($oracleFilms) ? count($oracleFilms) : ($oracleFilms === null ? null : 0);
                    ?>
                    <div class="cron-log-entry <?= $idx === 0 ? 'open' : '' ?>">
                        <div class="cron-log-header" onclick="this.parentElement.classList.toggle('open')">
                            <span class="cron-date"><?= $dateStr ?></span>
                            <span class="cron-trigger-badge <?= $triggerClass ?>"><?= $triggerLabel ?></span>
                            <?php if ($hasErrors): ?><span class="cron-errors-flag">⚠ <?= count($errors) ?> erreur<?= count($errors) > 1 ? 's' : '' ?></span><?php endif; ?>
                            <span class="cron-chevron">▼</span>
                        </div>
                        <div class="cron-log-body">

                            <div class="cron-task-row">
                                <span class="cron-task-label">🗓 Événements supprimés</span>
                                <span class="cron-task-value <?= $cls($tasks['room_events_deleted'] ?? null) ?>">
                                    <?= $val($tasks['room_events_deleted'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🚪 Sessions purgées</span>
                                <span class="cron-task-value <?= $cls($tasks['sessions_deleted'] ?? null) ?>">
                                    <?= $val($tasks['sessions_deleted'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🍎 Fichiers .DS_Store</span>
                                <span class="cron-task-value <?= $cls($tasks['ds_store_deleted'] ?? null) ?>">
                                    <?= $val($tasks['ds_store_deleted'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🎬 Films TMDB mis à jour</span>
                                <span class="cron-task-value <?= $cls($tasks['tmdb_films_inserted'] ?? null) ?>">
                                    <?= $val($tasks['tmdb_films_inserted'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row" style="flex-direction:column;align-items:flex-start;gap:6px;">
                                <div style="display:flex;justify-content:space-between;width:100%;">
                                    <span class="cron-task-label">🤖 Oracle retiré</span>
                                    <span class="cron-task-value <?= $cls($oracleCount) ?>">
                                        <?= $oracleCount === null ? '–' : $oracleCount . ' film' . ($oracleCount > 1 ? 's' : '') ?>
                                    </span>
                                </div>
                                <?php if (!empty($oracleFilms)): ?>
                                <div class="cron-oracle-list">
                                    <?php foreach ($oracleFilms as $film): ?>
                                    <div class="cron-oracle-film">
                                        <span><?= h($film['title']) ?> <span style="opacity:0.4;">#<?= $film['id'] ?></span></span>
                                        <span class="votes"><?= $film['human_votes'] ?> votes</span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🧬 Snapshots ADN</span>
                                <span class="cron-task-value <?= $cls($tasks['dna_snapshots_taken'] ?? null) ?>">
                                    <?= $val($tasks['dna_snapshots_taken'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">📡 Providers refreshés</span>
                                <span class="cron-task-value <?= $cls($tasks['providers_refreshed'] ?? null) ?>">
                                    <?= $val($tasks['providers_refreshed'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🎬 Films similaires ajoutés</span>
                                <span class="cron-task-value <?= $cls($tasks['similar_films_added'] ?? null) ?>">
                                    <?= $val($tasks['similar_films_added'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🔔 Notifs purgées</span>
                                <span class="cron-task-value <?= $cls($tasks['notifications_purged'] ?? null) ?>">
                                    <?= $val($tasks['notifications_purged'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🛡 Tentatives accès purgées</span>
                                <span class="cron-task-value <?= $cls($tasks['access_attempts_purged'] ?? null) ?>">
                                    <?= $val($tasks['access_attempts_purged'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">📺 Épisodes notifiés</span>
                                <span class="cron-task-value <?= $cls($tasks['new_episodes_notified'] ?? null) ?>">
                                    <?= $val($tasks['new_episodes_notified'] ?? null) ?>
                                </span>
                            </div>

                            <div class="cron-task-row">
                                <span class="cron-task-label">🎞 Watchlist × providers</span>
                                <span class="cron-task-value <?= $cls($tasks['watchlist_notified'] ?? null) ?>">
                                    <?= $val($tasks['watchlist_notified'] ?? null) ?>
                                </span>
                            </div>

                            <?php if ($hasErrors): ?>
                            <div class="cron-errors-block">
                                <?php foreach ($errors as $err): ?>
                                <p>⚠ <?= h($err) ?></p>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                        </div>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

        <div id="citoyensModal" class="modal">
            <div class="modal-content" style="max-width:600px; width:100%;">
                <button class="modal-close" onclick="closeModal('citoyensModal')">&times;</button>
                <h3 style="margin-bottom:20px;">CITOYENS ENREGISTRÉS</h3>
                <input type="text" id="citoyensFilter" placeholder="Filtrer..." oninput="filterCitoyens(this.value)" class="admin-select">
                <ul id="citoyensList" style="list-style:none; padding:0; display:flex; flex-direction:column; gap:8px;"></ul>
            </div>
        </div>

    </div>

    <script>
    function openCronModal() { openModal('cronModal'); }

    async function runCronNow(btn) {
        btn.disabled = true;
        btn.textContent = '⏳ Exécution…';
        const el = document.getElementById('cronRunResult');
        el.style.display = 'none';
        try {
            const r   = await fetch('api/api_run_cron.php', { method: 'POST' });
            const res = await r.json();
            el.textContent = res.success ? '✓ Cron exécutée — ' + (res.message || 'OK') : '✗ ' + (res.message || 'Erreur');
            el.style.color = res.success ? '#9dffb0' : '#FA6B6B';
        } catch(e) {
            el.textContent = '✗ Erreur réseau';
            el.style.color = '#FA6B6B';
        }
        el.style.display = '';
        btn.disabled = false;
        btn.textContent = '⚡ Lancer la cron maintenant';
    }
    function openCitoyensModal() { renderCitoyensList(window.MOOVIE_ADMIN_DATA.users, window.MOOVIE_ADMIN_DATA.activity); openModal('citoyensModal'); }
    function switchTab(view, btn) { window.location.href = 'admin.php?tab=' + view; }

    function renderCitoyensList(users, activity, filter = '') {
        const list = document.getElementById('citoyensList');
        const f = filter.toLowerCase();
        list.innerHTML = users.filter(u => u.username.toLowerCase().includes(f)).map(u => `
            <li style="display:flex; align-items:center; gap:12px; padding:10px; background:var(--card-bg); border-radius:8px; border:1px solid var(--border);">
                <a href="adn.php?id=${encodeURIComponent(u.id)}" target="_blank" rel="noopener" title="Voir le profil public" aria-label="Voir le profil public de ${escAdmin(u.username)}" style="line-height:0;"><img alt="" src="${escAdmin(u.avatar || 'assets/default-avatar.png')}" style="width:35px;height:35px;border-radius:50%;object-fit:cover;"></a>
                <div style="flex:1;"><strong>${escAdmin(u.username)}</strong><br><small style="font-family:monospace;opacity:0.5;">${escAdmin(u.id)}</small></div>
                <div style="text-align:right;"><span style="color:var(--pastel-blue);font-weight:900;">${activity[u.id] || 0}</span><br><small>votes</small></div>
            </li>`).join('');
    }
    function filterCitoyens(v) { renderCitoyensList(window.MOOVIE_ADMIN_DATA.users, window.MOOVIE_ADMIN_DATA.activity, v); }

    window.MOOVIE_ADMIN_DATA = {
        users:    <?= json_encode($allUsers) ?>,
        activity: <?= json_encode($userActivity) ?>,
        badgeLib: <?= json_encode($badgeLibrary) ?>,
    };
    window.MOOVIE_ROLE_LABELS = { user: 'Spécimen', vip: 'VIP', moderator: 'Modérateur', admin: 'Administrateur', superadmin: 'Administrateur' };
    </script>
    <script src="assets/js/toast.js" defer></script>
    <script src="assets/js/ui.js" defer></script>
    <script src="assets/js/admin.js?v=<?= filemtime('assets/js/admin.js') ?>"></script>
    <script>
    // Cartes repliables : clic (ou Entrée) sur le titre. Le navigateur garde les cartes repliées ;
    // une carte marquée data-force-open (Ko-fi avec un paiement à traiter) reste toujours ouverte.
    (function () {
        const KEY = 'adn_admin_collapsed';
        let saved = [];
        try { saved = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}
        const cards = [...document.querySelectorAll('.widget, .admin-management-section')]
            .filter(c => c.firstElementChild && c.firstElementChild.classList.contains('widget-title'));
        const keyOf = c => c.id || c.firstElementChild.textContent.trim().split('\n')[0].trim();
        const setOpen = (card, open) => {
            card.classList.toggle('is-collapsed', !open);
            card.firstElementChild.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        cards.forEach(card => {
            const title = card.firstElementChild;
            const key = keyOf(card);
            card.classList.add('is-collapsible');
            title.setAttribute('role', 'button');
            title.setAttribute('tabindex', '0');
            title.insertAdjacentHTML('beforeend', '<svg class="wt-chevron" width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>');
            setOpen(card, card.hasAttribute('data-force-open') || !saved.includes(key));
            const toggle = e => {
                if (e.target.closest('a, button:not(.widget-title), input, select, textarea')) return;
                const open = card.classList.contains('is-collapsed');
                setOpen(card, open);
                saved = saved.filter(k => k !== key);
                if (!open) saved.push(key);
                try { localStorage.setItem(KEY, JSON.stringify(saved)); } catch (err) {}
            };
            title.addEventListener('click', toggle);
            title.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(e); } });
        });
    })();

    async function kofiResolve(id, action, btn) {
        const row = btn.closest('li');
        const username = action === 'assign' ? (row.querySelector('.kofi-user')?.value || '').trim() : '';
        if (action === 'assign' && !username) { adnToast('Indique le pseudo du Spécimen.'); return; }
        if (action === 'ignore' && !confirm('Écarter ce paiement (autre projet, test…) ?')) return;
        row.querySelectorAll('button').forEach(b => b.disabled = true);
        try {
            const res = await fetch('api/api_kofi_resolve.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ id, action, username })
            }).then(r => r.json());
            adnToast(res.message || 'Une erreur est survenue. Veuillez réessayer.', res.success ? 'success' : undefined);
            if (res.success) { location.hash = 'kofi'; location.reload(); return; }
        } catch (e) {
            adnToast('Une erreur est survenue. Veuillez réessayer.');
        }
        row.querySelectorAll('button').forEach(b => b.disabled = false);
    }

    async function unpurge(userId, media, btn) {
        const who = btn.closest('li').querySelector('a').textContent.trim();
        if (!confirm(`Annuler la purge de l'ADN ${media === 'film' ? 'films' : 'séries'} de ${who} ? Ses anciennes notes compteront de nouveau.`)) return;
        btn.disabled = true;
        try {
            const res = await fetch('api/api_admin_unpurge.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ target_id: userId, media })
            }).then(r => r.json());
            adnToast(res.message || 'Une erreur est survenue. Veuillez réessayer.', res.success ? 'success' : undefined);
            if (res.success) { location.hash = 'purges'; location.reload(); return; }
        } catch (e) {
            adnToast('Une erreur est survenue. Veuillez réessayer.');
        }
        btn.disabled = false;
    }

    async function pushBroadcast() {
        const title = document.getElementById('pb-title').value.trim();
        const body  = document.getElementById('pb-body').value.trim();
        const msgEl = document.getElementById('push-broadcast-msg');
        if (!title || !body) { msgEl.style.display='block'; msgEl.style.color='var(--danger)'; msgEl.textContent='Titre et message requis.'; return; }
        msgEl.style.display='block'; msgEl.style.color='var(--text-dim)'; msgEl.textContent='Envoi…';
        const res = await fetch('api/api_push_broadcast.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ title, body, url: '/', target: 'all' }),
        });
        const json = await res.json();
        msgEl.style.color = json.ok ? '#9dffb0' : 'var(--danger)';
        msgEl.textContent = json.ok ? `✓ Envoyé à ${json.sent} abonné(s).` : (json.error || 'Erreur');
    }

    // ── Recalcul nocturne TMDB ───────────────────────────────────────────────
    let _ntTimer = null;

    async function ntCall(action, extra = {}) {
        const res = await fetch('api/api_admin_nuit_tmdb.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action, ...extra }),
        });
        return res.json();
    }

    function ntDur(s) {
        s = Math.max(0, Math.round(s));
        if (s < 60)   return "moins d'une minute";
        if (s < 3600) return Math.round(s / 60) + ' min';
        const h = Math.floor(s / 3600), m = Math.round((s % 3600) / 60);
        return h + ' h ' + String(m).padStart(2, '0');
    }

    function ntMsg(text, ok) {
        const el = document.getElementById('ntMsg');
        el.style.display = text ? 'block' : 'none';
        el.style.color = ok ? '#9dffb0' : '#f87171';
        el.textContent = text || '';
    }

    function ntRender(d) {
        const $ = id => document.getElementById(id);
        const running = d.state === 'running';
        const labels = { idle: "À l'arrêt", running: 'En cours', stopped: 'Interrompu — reprise possible', finished: 'Terminé' };
        $('ntState').textContent = labels[d.state] || d.state;
        $('ntState').style.color = running ? '#9dffb0' : (d.state === 'finished' ? 'var(--pastel-blue)' : 'var(--text-dim)');

        const hasProgress = d.pct !== null && d.pct !== undefined;
        $('ntPct').textContent = hasProgress ? Math.floor(d.pct) + ' %' : '';
        $('ntBar').style.width = hasProgress ? d.pct + '%' : '0%';

        let step = '';
        if (running && !hasProgress) step = 'Démarrage…';
        else if (running && d.step_label) {
            step = `Étape ${d.step_index}/${d.step_count} · ${d.step_label}`;
            if (d.step_total) step += ` · ${d.step_unit} ${d.step_done ?? 0}/${d.step_total}`;
        } else if (d.state === 'finished' && d.finished_at) {
            step = 'Terminé le ' + new Date(d.finished_at * 1000).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
        }
        $('ntStep').textContent = step;

        let eta = '';
        if (running && d.eta_seconds !== null && d.eta_seconds !== undefined) {
            const end = new Date((d.now + d.eta_seconds) * 1000).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
            eta = `Fin estimée dans ~${ntDur(d.eta_seconds)} (vers ${end})` + (d.eta_approx ? ' · estimation approximative : elle dépend du nombre de nouveautés à importer' : '');
            if (d.elapsed) eta += ` · écoulé : ${ntDur(d.elapsed)}`;
            if (d.restarts) eta += ` · relancé automatiquement ${d.restarts} fois`;
            if (d.idle_for > 300) eta += ` · aucune activité depuis ${ntDur(d.idle_for)} (pause TMDB ?)`;
        }
        $('ntEta').textContent = eta;

        const log = $('ntLog');
        if (d.log && d.log.length) {
            const stick = log.scrollTop + log.clientHeight >= log.scrollHeight - 8;
            log.style.display = 'block';
            log.textContent = d.log.join('\n');
            if (stick) log.scrollTop = log.scrollHeight;
        }

        const start = $('ntStart'), stop = $('ntStop'), restart = $('ntRestart');
        stop.style.display    = running ? '' : 'none';
        start.style.display   = running ? 'none' : '';
        start.disabled        = !d.can_launch;
        start.textContent     = d.state === 'stopped' ? '▶ Reprendre le recalcul' : (d.state === 'finished' ? '↺ Relancer de zéro' : '▶ Lancer le recalcul');
        start.dataset.reset   = d.state === 'finished' ? '1' : '';
        restart.style.display = d.state === 'stopped' ? '' : 'none';
        if (!d.can_launch && !running) ntMsg('Le serveur interdit de lancer le script depuis le site. En SSH : nohup php TEMP/nuit_tmdb.php --supervise >> TEMP/nuit_tmdb.log 2>&1 &', false);
    }

    async function ntRefresh() {
        try {
            const d = await ntCall('status');
            if (!d.ok) { ntMsg(d.error || 'Erreur', false); return; }
            ntRender(d);
            if (d.state === 'running' && !_ntTimer) _ntTimer = setInterval(ntRefresh, 4000);
            if (d.state !== 'running' && _ntTimer) { clearInterval(_ntTimer); _ntTimer = null; }
        } catch (e) { /* réseau : on réessaie au prochain tour */ }
    }

    async function ntStart(forceReset) {
        const btn = document.getElementById('ntStart');
        const reset = !!forceReset || btn.dataset.reset === '1';
        if (reset && !confirm('Repartir de zéro : la progression enregistrée est effacée et tout est retraité depuis le début. Continuer ?')) return;
        btn.disabled = true;
        ntMsg('Lancement…', true);
        try {
            const d = await ntCall('start', { reset });
            if (!d.ok) {
                ntMsg(d.error || 'Erreur', false);
                if (d.log) { const l = document.getElementById('ntLog'); l.style.display = 'block'; l.textContent = d.log.join('\n'); }
            } else ntMsg('', true);
        } catch (e) { ntMsg('Erreur réseau', false); }
        btn.disabled = false;
        ntRefresh();
    }

    async function ntStop() {
        if (!confirm('Arrêter le recalcul ? La progression est conservée, tu pourras reprendre.')) return;
        const d = await ntCall('stop');
        ntMsg(d.ok ? 'Arrêt demandé…' : (d.error || 'Erreur'), d.ok);
        setTimeout(ntRefresh, 1500);
    }

    ntRefresh();
    </script>
</body>
</html>