<?php
/**
 * COMPONENTS/MUTATION-LAB.PHP — Laboratoire de mutation, sur la page ADN de son propre profil.
 * Logique et vérifications : functions/mutations_logic.php ; API : api/api_mutations.php ;
 * interface : assets/js/mutagenes.js (+ molecules.js) et assets/mutagenes.css.
 *
 * renderMutationLabData() : données de départ (ADN réel, état serveur, images de l'hélice) ;
 * renderMutationLab()     : le panneau (section .adn-view data-view="lab").
 */
require_once __DIR__ . '/../functions/mutations_logic.php';

/**
 * @param array $filmScores  scores films, dans l'ordre de CRITERIA
 * @param array $serieScores scores séries, dans l'ordre de CRITERIA
 * @param array $badgeIds    badges obtenus (pour le Phénotype et la Surexpression)
 * @param array $badgeLibrary get_badge_library()
 */
function renderMutationLabData(string $userId, array $filmScores, array $serieScores, array $badgeIds, array $badgeLibrary): void {
    $film = []; $serie = []; $real = [];
    foreach (CRITERIA as $i => $c) {
        $film[$c]  = round((float)($filmScores[$i] ?? 0), 1);
        $serie[$c] = round((float)($serieScores[$i] ?? 0), 1);
    }
    $hasFilm  = (bool)array_filter($film);
    $hasSerie = (bool)array_filter($serie);
    foreach (CRITERIA as $c) {
        // ADN combiné (films 2/3, séries 1/3) : point de départ du Génome de synthèse
        $real[$c] = $hasFilm && $hasSerie ? round(($film[$c] * 2 + $serie[$c]) / 3, 1) : ($hasFilm ? $film[$c] : $serie[$c]);
    }

    // Images de l'hélice : quelques fichiers ont une espace avant « .png », on les retrouve par leur nom propre
    $files = [];
    foreach (['Barres', 'Reflets'] as $dir) {
        foreach (glob(__DIR__ . "/../assets/ADN/$dir/*.png") ?: [] as $f) {
            $name = basename($f);
            $files["$dir/" . str_replace(' .png', '.png', $name)] = "/assets/ADN/$dir/" . rawurlencode($name);
        }
    }

    $labels = [];
    foreach ($badgeIds as $k) if (isset($badgeLibrary[$k])) $labels[$k] = $badgeLibrary[$k]['label'];

    echo '<script>window.MUT_DATA = ' . json_encode([
        'real' => $real, 'film' => $film, 'serie' => $serie, 'files' => $files,
        'badges' => array_keys($labels), 'badgeLabels' => $labels,
        'state' => mut_state($userId),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
}

/** Identifiant de séquence du jour (simple étiquette affichée, change à minuit). */
function mut_seq_label(string $userId): string {
    $h = strtoupper(substr(hash('sha256', 'adnmovie-seq|' . $userId . '|' . date('Y-m-d')), 0, 8));
    return substr($h, 0, 4) . '-' . substr($h, 4, 4);
}

function renderMutationLab(string $userId): void {
    $seqId = mut_seq_label($userId);
?>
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
                        <div class="mut-sidefx" role="group" aria-labelledby="mutSidefxLabel" title="Les mutagènes forts ont une contrepartie. Coupez-la côté séries ou côté films, avant d'appliquer.">
                            <span class="mut-label" id="mutSidefxLabel">Effets secondaires</span>
                            <div class="mut-chips">
                                <button type="button" class="mut-chip" data-media="serie" aria-pressed="true">Séries</button>
                                <button type="button" class="mut-chip" data-media="film" aria-pressed="true">Films</button>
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
<?php
}
