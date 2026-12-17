<?php
/**
 * MAQUETTE LOCALE : panneau Mutagènes dans le profil.
 * Données fictives, aucune base : seules l'hélice (components/adn-chart.php) et les critères
 * (functions/criteria.php) sont repris du site. À ouvrir avec : php -S localhost:8765 (racine du projet).
 */
require_once __DIR__ . '/../../functions/criteria.php';
require_once __DIR__ . '/../../components/adn-chart.php';
require_once __DIR__ . '/../../functions/levels.php';   // constantes seules : aucune requête à l'inclusion

/* Niveau simulé (?niv=1 à 10, 5 par défaut) : points placés à un tiers du niveau */
$simLevel  = max(1, min(10, (int)($_GET['niv'] ?? 5)));
$simPoints = SEQ_THRESHOLDS[$simLevel - 1] + (int)round(((SEQ_THRESHOLDS[$simLevel] ?? SEQ_THRESHOLDS[9] + 100) - SEQ_THRESHOLDS[$simLevel - 1]) / 3);
$seq = seq_progress($simPoints);

function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/* Identifiant de séquence du jour : empreinte de l'ID du spécimen et de la date, change à minuit.
   En prod : hash_hmac avec une clé serveur, sinon l'ID (petit entier) se retrouve en testant toutes les valeurs. */
$userId = 451;
$seqHash = strtoupper(substr(hash_hmac('sha256', $userId . '|' . date('Y-m-d'), 'cle-de-maquette'), 0, 8));
$seqId   = substr($seqHash, 0, 4) . '-' . substr($seqHash, 4, 4);

// ADN fictif du spécimen (échelle −10..+10, orienté goût)
$film  = ['complexite' => 4.6, 'previsibilite' => -3.4, 'intensite' => 6.6, 'malaise' => -1.4,
          'stylisation' => 7.1, 'dynamique' => -2.8, 'depaysement' => 6.2, 'coherence' => 1.6];
$serie = ['complexite' => 3.2, 'previsibilite' => -2.1, 'intensite' => 5.9, 'malaise' => 0.8,
          'stylisation' => 5.4, 'dynamique' => 1.9, 'depaysement' => 5.6, 'coherence' => 2.4];
$stats = array_fill_keys(array_keys($film), ['count' => 12]);

// ADN combiné (pondéré films 2/3, séries 1/3) : c'est lui que les mutagènes modifient
$real = [];
foreach ($film as $k => $v) $real[$k] = round(($v * 2 + $serie[$k]) / 3, 1);

$badges = [
    ['label' => 'Esthète Radical',      'color' => '#B8A7E7', 'key' => 'DNA_STYLISATION_POS'],
    ['label' => 'Explorateur Orbital',  'color' => '#A7C7E7', 'key' => 'DNA_DEPAYSEMENT_POS'],
    ['label' => 'Émetteur Empathique',  'color' => '#E8C07A', 'key' => 'DNA_INTENSITE_POS'],
    ['label' => 'Explorateur de Failles','color' => '#9ad1c4', 'key' => 'CHAOS_EXPLORER'],
    ['label' => 'Anticonformiste',      'color' => '#e79aa7', 'key' => 'POLARIZED'],
    ['label' => 'Unité Sociale',        'color' => '#A7C7E7', 'key' => 'SOCIAL_UNIT'],
];
$v = fn($f) => filemtime(__DIR__ . '/' . $f);

// Fichiers réels de l'hélice : quelques noms ont une espace avant « .png », on les retrouve par leur nom propre
$dnaFiles = [];
foreach (['Barres', 'Reflets'] as $dir) {
    foreach (glob(__DIR__ . "/../../assets/ADN/$dir/*.png") as $f) {
        $name = basename($f);
        $dnaFiles["$dir/" . str_replace(' .png', '.png', $name)] = "/assets/ADN/$dir/" . rawurlencode($name);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maquette Mutagènes, ADN Movie</title>
    <link rel="icon" href="/assets/Icons/Logo2.ico" type="image/x-icon">
    <link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/../../assets/style.css') ?>">
    <link rel="stylesheet" href="mutagenes.css?v=<?= $v('mutagenes.css') ?>">
    <meta name="theme-color" content="#050505">
    <?= criteria_js_script() ?>
    <script>
    window.MUT_DATA = <?= json_encode([
        'real'   => $real,
        'film'   => $film,
        'serie'  => $serie,
        'files'  => $dnaFiles,
        'badges' => array_column($badges, 'key'),
        'badgeLabels' => array_column($badges, 'label', 'key'),
        'seq'    => [
            'points' => $seq['points'], 'level' => $seq['level'], 'ports' => seq_ports($seq['level']),
            // pour chaque mutagène : niveau requis et avancement de la jauge « Séquence incomplète »
            'unlocks'  => SEQ_UNLOCKS,
            'progress' => array_map(fn($c) => round(seq_unlock_progress($c, $seq['points']), 3), array_combine(array_keys(SEQ_UNLOCKS), array_keys(SEQ_UNLOCKS))),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    </script>
</head>
<body class="page-user">
    <div class="maq-ribbon" role="note">
        <span>Maquette locale, données fictives, rien n'est enregistré</span>
        <form class="maq-level" method="get">
            <label for="maqNiv">Niveau simulé</label>
            <select id="maqNiv" name="niv" onchange="this.form.submit()">
                <?php foreach (SEQ_NAMES as $i => $name): ?>
                <option value="<?= $i + 1 ?>"<?= $i + 1 === $simLevel ? ' selected' : '' ?>><?= $i + 1 ?> <?= h($name) ?> (<?= SEQ_THRESHOLDS[$i] ?> pts)</option>
                <?php endforeach; ?>
            </select>
        </form>
        <button type="button" class="maq-reset" id="maqReset">Réinitialiser la maquette</button>
    </div>

    <div class="container">
        <header class="maq-header">
            <span class="maq-logo">ADN<b>MOVIE</b></span>
        </header>

        <main class="user-profile-layout">

            <!-- ═══════════════ HERO (repris du profil) ═══════════════ -->
            <section class="hero-split-container">
                <div class="hero-left-pane">
                    <div class="user-avatar-large">
                        <img alt="" src="/assets/default-avatar.png">
                    </div>
                    <div>
                        <h1 class="user-name" style="margin:0 0 5px 0; font-size:1.4rem;">Spécimen_0451</h1>
                        <div class="mut-marker-line" id="mutMarkerLine" hidden></div>
                    </div>
                </div>
                <div class="hero-right-pane">
                    <h3 style="font-size:0.7rem; color:var(--text-dim); text-transform:uppercase; letter-spacing:2px; margin-bottom:15px;">Dossier d'identification</h3>
                    <p style="font-size:0.9rem; line-height:1.6; color:var(--text-muted); margin:0;">
                        Spécimen trouvé dans une salle sombre de cinéma, l'identification n'a pas encore été faite, mais le spécimen semble se plaire sur un canapé devant un bon film.
                    </p>
                </div>
            </section>

            <!-- ═══════════════ ADN & BADGES (repris du profil) ═══════════════ -->
            <!-- En-tête commun : le switch bascule entre l'ADN (hélice + badges) et le laboratoire -->
            <div class="dash-card-header adn-head">
                <h4 class="adn-head-title"><span id="adnHeadTitle">ANALYSE &amp; DISTINCTIONS</span></h4>
                <div class="adn-switch" id="adnSwitch" role="group" aria-label="Affichage de la séquence">
                    <span class="adn-switch-thumb" aria-hidden="true"></span>
                    <button type="button" class="adn-switch-btn" data-view="adn" aria-pressed="true">ADN</button>
                    <button type="button" class="adn-switch-btn" data-view="lab" aria-pressed="false">
                        Laboratoire<span class="adn-switch-dot" id="adnSwitchDot" aria-hidden="true"></span>
                        <span class="mut-sr" id="adnSwitchState"></span>
                    </button>
                </div>
            </div>

            <div class="adn-views" id="adnViews">
            <section class="user-adn adn-view is-active" data-view="adn" aria-label="Analyse et distinctions">
                <div class="adn-flex-container">
                    <div class="adn-radar-wrapper">
                        <div class="adn-radar-container">
                            <?php renderAdnChart($film, $serie, 0, 'userAdnChart', false, 0, $stats, $stats); ?>
                        </div>
                    </div>
                    <div class="user-badges-section">
                        <?php foreach ($badges as $b): ?>
                        <div class="badge-item">
                            <div class="badge-info">
                                <span class="badge-name" style="color:<?= h($b['color']) ?>;font-size:0.65em;font-weight:800;"><?= h($b['label']) ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- ═══════════════ LABORATOIRE (nouveau) ═══════════════ -->
            <section class="mut-panel adn-view" data-view="lab" id="mutPanel" aria-label="Laboratoire de mutation" hidden>

                <!-- Barre d'état -->
                <div class="mut-statusbar">
                    <div class="mut-status-left">
                        <p class="mut-title">Mutez votre ADN pour 24 h</p>
                        <p class="mut-subtitle">Vos recos changent, votre vrai profil reste intact.</p>
                        <div class="mut-status-line">
                            <span class="mut-dot" id="mutDot" aria-hidden="true"></span>
                            <span id="mutState">ADN PUR</span>
                            <span class="mut-mono" id="mutSeqId" title="Identifiant de la séquence du jour, renouvelé à minuit">SÉQ. <?= h($seqId) ?></span>
                        </div>
                    </div>
                    <div class="mut-status-right">
                        <div class="mut-integrity" title="Ressemblance entre votre ADN réel et l'ADN muté (même calcul que le comparateur ADN)">
                            <span class="mut-label">Intégrité</span>
                            <div class="mut-integrity-row" data-media="serie">
                                <span class="mut-integrity-name">Séries</span>
                                <div class="mut-integrity-bar" aria-hidden="true"></div>
                                <span class="mut-mono mut-integrity-val">100 %</span>
                            </div>
                            <div class="mut-integrity-row" data-media="film">
                                <span class="mut-integrity-name">Films</span>
                                <div class="mut-integrity-bar" aria-hidden="true"></div>
                                <span class="mut-mono mut-integrity-val">100 %</span>
                            </div>
                        </div>
                        <button type="button" class="mut-btn mut-btn--ghost" id="mutReset" disabled title="Retire tous les mutagènes. Votre ADN réel ne bouge pas, le délai de 24 h continue.">
                            <svg viewBox="0 0 16 16" width="13" height="13" aria-hidden="true"><path d="M2.5 8a5.5 5.5 0 1 0 1.6-3.9" stroke="currentColor" stroke-width="1.4" fill="none" stroke-linecap="round"/><path d="M2.2 2.2v3h3" stroke="currentColor" stroke-width="1.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Réinitialiser
                        </button>
                    </div>
                </div>

                <div class="mut-grid">

                    <!-- ── Colonne 1 : écart génomique ── -->
                    <div class="mut-col mut-col--tracks">
                        <div class="mut-col-head">
                            <span class="mut-label">Écart génomique</span>
                            <div class="mut-media" id="mutMedia" role="group" aria-label="ADN affiché">
                                <span class="mut-media-thumb" aria-hidden="true"></span>
                                <button type="button" data-media="serie" aria-pressed="false">Séries</button>
                                <button type="button" data-media="film" aria-pressed="true">Films</button>
                            </div>
                        </div>
                        <div class="mut-filters" id="mutFilters" aria-live="polite"></div>
                        <div class="mut-tracks" id="mutTracks"></div>
                        <div class="mut-legend">
                            <span class="mut-legend-item"><i class="mut-lg-ghost"></i>ADN réel</span>
                            <span class="mut-legend-item"><i class="mut-lg-live"></i>ADN muté</span>
                        </div>
                    </div>

                    <!-- ── Colonne 2 : hélice + ports ── -->
                    <div class="mut-col mut-col--core">
                        <div class="mut-helix" id="mutHelixWrap">
                            <!-- Ports : 3 pour les séries à gauche, 3 pour les films à droite, chacun collé à sa moitié de l'hélice -->
                            <div class="mut-port-col" data-media="serie" id="mutPortsSerie"></div>
                            <!-- Hélice du profil (mêmes calques que components/adn-chart.php), pilotée par la séquence mutée -->
                            <div class="mut-dna" id="mutDna" aria-hidden="true">
                                <img src="/assets/fond.png" alt="" class="mut-dna-fond">
                                <div class="mut-dna-layer mut-dna-reflets" id="mutDnaReflets"></div>
                                <div class="mut-dna-layer mut-dna-bars" id="mutDnaBars"></div>
                                <div class="mut-dna-tag" id="mutDnaTag"></div>
                            </div>
                            <div class="mut-port-col" data-media="film" id="mutPortsFilm"></div>
                            <div class="mut-helix-hud" aria-hidden="true">
                                <span class="mut-hud-tl mut-mono">SÉRIES <b id="mutHudSerie">0/3</b></span>
                                <span class="mut-hud-tr mut-mono">FILMS <b id="mutHudFilm">0/3</b></span>
                            </div>
                            <div class="mut-scan" aria-hidden="true"></div>
                            <!-- Purge : chaque dose remplit d'un tiers la moitié de l'encart de son côté, de haut en bas -->
                            <div class="mut-purge-fill" data-media="serie" aria-hidden="true"></div>
                            <div class="mut-purge-fill" data-media="film" aria-hidden="true"></div>
                            <!-- Appliquer (clic, une mutation par 24 h) ou Purger (maintenir, quand trois doses sont posées d'un côté) -->
                            <!-- Maintien de la purge : un front rouge descend sur tout l'encart, le glitch monte avec lui -->
                            <div class="mut-purge-hold" aria-hidden="true"><span class="mut-purge-front"></span></div>
                            <div class="mut-action-bar">
                                <button type="button" class="mut-action" id="mutAction" data-mode="apply" aria-describedby="mutActionHint">
                                    <span class="mut-action-ring" aria-hidden="true"></span>
                                    <span class="mut-action-label" id="mutActionLabel">Appliquer</span>
                                </button>
                                <span class="mut-sr" id="mutActionHint">Appliquer valide la séquence pour 24 heures. Pour une purge, gardez le bouton enfoncé (clic ou touche Espace) pendant 7 secondes.</span>
                            </div>
                        </div>
                    </div>

                    <!-- ── Colonne 3 : réserve ── -->
                    <div class="mut-col mut-col--reserve">
                        <div class="mut-col-head">
                            <span class="mut-label">Réserve</span>
                            <span class="mut-mono mut-reserve-count" id="mutReserveCount"></span>
                        </div>
                        <p class="mut-reserve-hint">Glissez un mutagène dans un port, ou touchez-le pour le régler.</p>
                        <div class="mut-tabs" role="group" aria-label="Filtrer par famille" id="mutTabs"></div>
                        <div class="mut-reserve" id="mutReserve"></div>
                    </div>
                </div>

                <!-- Pied : journal de séquence -->
                <div class="mut-footer">
                    <div class="mut-log" id="mutLog" role="log" aria-live="polite" aria-label="Journal de séquence"></div>
                </div>
            </section>
            </div><!-- /.adn-views -->
        </main>
    </div>

    <script src="molecules.js?v=<?= $v('molecules.js') ?>"></script>
    <script src="mutagenes.js?v=<?= $v('mutagenes.js') ?>"></script>
</body>
</html>
