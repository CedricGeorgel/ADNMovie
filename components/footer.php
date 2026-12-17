<?php
require_once __DIR__ . '/../functions/i18n.php';
/**
 * FOOTER.PHP - Pied de page minimaliste
 * Les scripts sont chargés via renderScripts() dans header.php — pas ici.
 */
function renderFooter() {
    if (function_exists('has_vip_access') && has_vip_access()):
    ?>
    <!-- ── Vidsrc player modal (VIP et plus) ─────────────────────────────── -->
    <div id="vidsrc-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:#000;flex-direction:column;">
        <div style="display:flex;justify-content:flex-end;padding:6px 10px;background:rgba(0,0,0,0.6);flex-shrink:0;">
            <button id="vidsrc-close"
                    style="background:none;border:none;color:#fff;font-size:1.4rem;cursor:pointer;padding:4px 10px;line-height:1;"
                    aria-label="<?= _h('commun.fermer') ?>">✕</button>
        </div>
        <iframe id="vidsrc-frame" src="" style="flex:1;width:100%;border:none;"
                allowfullscreen allow="autoplay; fullscreen; picture-in-picture"></iframe>
        <div id="vidsrc-next-banner" style="display:none;position:absolute;bottom:28px;right:24px;z-index:10;display:none;align-items:center;gap:6px;">
            <button id="vidsrc-next-btn"
                    style="background:rgba(10,10,22,0.92);border:1px solid rgba(255,255,255,0.22);color:#fff;font-size:0.82rem;font-weight:600;padding:10px 20px;border-radius:10px;cursor:pointer;backdrop-filter:blur(10px);letter-spacing:.3px;transition:background .15s;">
                <?= _h('commun.episode_suivant') ?>

            </button>
            <button id="vidsrc-next-dismiss"
                    style="background:rgba(10,10,22,0.7);border:1px solid rgba(255,255,255,0.12);color:rgba(255,255,255,0.45);font-size:0.72rem;padding:7px 9px;border-radius:8px;cursor:pointer;backdrop-filter:blur(10px);"
                    aria-label="<?= _h('commun.fermer') ?>">✕</button>
        </div>
    </div>
    <script>
    (function () {
        var ctx = null, lastSave = 0, nextBannerShown = false, mouseOverModal = false;
        // Dernière position connue du lecteur ; doneSent = lecture déjà enregistrée comme terminée (95 %)
        var lastProgress = 0, lastDuration = 0, doneSent = false, DONE_RATIO = 0.95;

        window.openVidsrcModal = function (url, context) {
            ctx = context;
            lastSave = 0;
            lastProgress = 0; lastDuration = 0; doneSent = false;
            nextBannerShown = false;
            window.__nextEpisode = null;
            var banner = document.getElementById('vidsrc-next-banner');
            if (banner) banner.style.display = 'none';
            document.getElementById('vidsrc-frame').src = url;
            var m = document.getElementById('vidsrc-modal');
            m.style.display = 'flex';
            document.body.style.overflow = 'hidden';

            // Récupère l'épisode suivant dès l'ouverture, quelle que soit la page
            if (ctx.type === 'tv' && ctx.season && ctx.episode) {
                fetch('/api/api_next_episode.php?tmdb_id=' + ctx.tmdb_id + '&season=' + ctx.season + '&episode=' + ctx.episode)
                    .then(function (r) { return r.json(); })
                    .then(function (ne) { window.__nextEpisode = ne; })
                    .catch(function () {});
            }
        };

        // Refermer le focus si une pub ouvre un onglet depuis le player
        var modal = document.getElementById('vidsrc-modal');
        if (modal) {
            modal.addEventListener('mouseenter', function () { mouseOverModal = true; });
            modal.addEventListener('mouseleave', function () { mouseOverModal = false; });
        }
        window.addEventListener('blur', function () {
            if (ctx && mouseOverModal) {
                setTimeout(function () { window.focus(); }, 50);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('vidsrc-close').addEventListener('click', closeModal);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeModal();
            });
            document.getElementById('vidsrc-next-btn').addEventListener('click', function () {
                var ne = window.__nextEpisode;
                if (!ne || !ctx) return;
                // On passe à la suite : l'épisode en cours est considéré comme terminé
                if (!doneSent && lastDuration > 0) { doneSent = true; saveProgress(lastProgress, lastDuration, 1); }
                closeModal();
                window.location.href = 'serie/' + ctx.tmdb_id + '/saison/' + ne[0] + '/episode/' + ne[1] + '?autoplay=1';
            });
            document.getElementById('vidsrc-next-dismiss').addEventListener('click', function () {
                document.getElementById('vidsrc-next-banner').style.display = 'none';
            });
        });

        function closeModal() {
            // Dernière position à la fermeture (la sauvegarde périodique peut avoir 30 s de retard)
            if (ctx && !doneSent && lastProgress > 60 && lastDuration > 0) {
                doneSent = lastProgress / lastDuration >= DONE_RATIO;
                saveProgress(lastProgress, lastDuration, doneSent ? 1 : 0);
            }
            document.getElementById('vidsrc-modal').style.display = 'none';
            document.getElementById('vidsrc-next-banner').style.display = 'none';
            document.getElementById('vidsrc-frame').src = '';
            document.body.style.overflow = '';
            ctx = null;
        }

        function saveProgress(progress, duration, completed) {
            if (!ctx) return;
            fetch('/api/api_watch_progress.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json' },
                keepalive: true, // part même si la page se ferme juste après
                body:    JSON.stringify({
                    type:     ctx.type,
                    tmdb_id:  ctx.tmdb_id,
                    season:   ctx.season  || null,
                    episode:  ctx.episode || null,
                    progress: progress,
                    duration: duration,
                    completed: completed
                })
            });
        }

        window.addEventListener('message', function (event) {
            if (!event.data) return;
            if (event.data.type !== 'PLAYER_EVENT') return;
            if (!ctx) return;
            var d = event.data.data;
            var status   = d.player_status   || '';
            var progress = d.player_progress || 0;
            var duration = d.player_duration || 0;
            if (progress > 0 && duration > 0) { lastProgress = progress; lastDuration = duration; }

            if (status === 'completed') {
                saveProgress(progress, duration, 1);
            } else if (status === 'playing') {
                if (!doneSent && duration > 0 && progress / duration >= DONE_RATIO) {
                    // 95 % : on n'attend pas la fin du générique, tout de suite terminé
                    doneSent = true; lastSave = Date.now();
                    saveProgress(progress, duration, 1);
                } else if (progress > 60) {
                    var now = Date.now();
                    if (now - lastSave > 30000) {
                        lastSave = now;
                        saveProgress(progress, duration, 0);
                    }
                }
                if (!nextBannerShown && ctx.type === 'tv' && duration > 0 && (duration - progress) <= 240 && window.__nextEpisode) {
                    nextBannerShown = true;
                    document.getElementById('vidsrc-next-banner').style.display = 'flex';
                }
            }
        });
    })();
    </script>
    <?php endif; // lecteur VIP ?>

    <footer class="main-footer">
        <div class="container">
            <div class="footer-no_hover">
                <span class="footer-copy"><?= _h('pied_de_page.projet_passionne', ['x' => date('Y')]) ?></span>

                <div class="footer-minimal">
                    <?php /* Masqués pour l'instant : textes générés par IA, à relire (legal.php reste en place).
                    <a class="footer-no_hover" href="legal.php?tab=cgu">CGU</a>
                    <span style="color:var(--border);margin:0 6px;">·</span>
                    <a class="footer-no_hover" href="legal.php?tab=confidentialite">Confidentialité</a>
                    <span style="color:var(--border);margin:0 6px;">·</span>
                    <a class="footer-no_hover" href="legal.php?tab=cookies">Cookies</a>
                    <span style="color:var(--border);margin:0 6px;">·</span>
                    */ ?>
                    <a class="footer-no_hover" href="soutenir.php"><?= _h('pied_de_page.soutenir_projet') ?></a>
                    <a class="footer-no_hover" href="report.php"><?= _h('pied_de_page.envoyer_ticket') ?></a>
                    <?= i18n_switch_link() ?>
                </div>
            </div>
        </div>
    </footer>
    <?php
}
?>