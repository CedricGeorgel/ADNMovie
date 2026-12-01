<?php
/**
 * FOOTER.PHP - Pied de page minimaliste
 * Les scripts sont chargés via renderScripts() dans header.php — pas ici.
 */
function renderFooter() {
    ?>
    <!-- ── Vidsrc player modal ───────────────────────────────────────────── -->
    <div id="vidsrc-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:#000;flex-direction:column;">
        <div style="display:flex;justify-content:flex-end;padding:6px 10px;background:rgba(0,0,0,0.6);flex-shrink:0;">
            <button id="vidsrc-close"
                    style="background:none;border:none;color:#fff;font-size:1.4rem;cursor:pointer;padding:4px 10px;line-height:1;"
                    aria-label="Fermer">✕</button>
        </div>
        <iframe id="vidsrc-frame" src="" style="flex:1;width:100%;border:none;"
                allowfullscreen allow="autoplay; fullscreen; picture-in-picture"></iframe>
    </div>
    <script>
    (function () {
        var ctx = null, lastSave = 0;

        window.openVidsrcModal = function (url, context) {
            ctx = context;
            lastSave = 0;
            document.getElementById('vidsrc-frame').src = url;
            var m = document.getElementById('vidsrc-modal');
            m.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        };

        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('vidsrc-close').addEventListener('click', closeModal);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeModal();
            });
        });

        function closeModal() {
            document.getElementById('vidsrc-modal').style.display = 'none';
            document.getElementById('vidsrc-frame').src = '';
            document.body.style.overflow = '';
            ctx = null;
        }

        function saveProgress(progress, duration, completed) {
            if (!ctx) return;
            fetch('/api/api_watch_progress.php', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json' },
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
            if (!event.data || event.data.type !== 'PLAYER_EVENT') return;
            if (!ctx) return;
            var d = event.data.data;
            var status   = d.player_status   || '';
            var progress = d.player_progress || 0;
            var duration = d.player_duration || 0;

            if (status === 'completed') {
                saveProgress(progress, duration, 1);
            } else if (status === 'playing' && progress > 60) {
                var now = Date.now();
                if (now - lastSave > 30000) {
                    lastSave = now;
                    saveProgress(progress, duration, 0);
                }
            }
        });
    })();
    </script>

    <footer class="main-footer">
        <div class="container">
            <div class="footer-no_hover">
                <span class="footer-copy">© <?= date('Y') ?> Projet passionné</span>

                <div class="footer-minimal">
                    <a class="footer-no_hover" href="legal.php?tab=cgu">CGU</a>
                    <span style="color:var(--border);margin:0 6px;">·</span>
                    <a class="footer-no_hover" href="legal.php?tab=confidentialite">Confidentialité</a>
                    <span style="color:var(--border);margin:0 6px;">·</span>
                    <a class="footer-no_hover" href="legal.php?tab=cookies">Cookies</a>
                    <span style="color:var(--border);margin:0 6px;">·</span>
                    <a class="footer-no_hover" href="report.php">Envoyer un ticket</a>
                </div>
            </div>
        </div>
    </footer>
    <?php
}
?>