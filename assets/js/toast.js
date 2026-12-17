/**
 * TOAST.JS — Bandeaux de notification (remplace les fenêtres alert() du navigateur).
 *
 *   adnToast('Message');                      // erreur (par défaut)
 *   adnToast('Enregistré.', 'success');       // 'error' | 'success' | 'info'
 *
 * Le message est inséré en texte brut (textContent) : aucun HTML interprété.
 * Se ferme au clic, ou seul après quelques secondes (plus longtemps si le message est long).
 * Chargé une seule fois, quel que soit le nombre de scripts qui l'incluent.
 */
(function () {
    if (window.adnToast) return;

    var wrap = null;

    function getWrap() {
        if (wrap && document.body.contains(wrap)) return wrap;
        wrap = document.createElement('div');
        wrap.className = 'adn-toast-wrap';
        wrap.setAttribute('aria-live', 'polite');
        document.body.appendChild(wrap);
        return wrap;
    }

    function dismiss(el) {
        if (!el || !el.parentNode) return;
        el.classList.add('is-leaving');
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 220);
    }

    window.adnToast = function (message, type) {
        if (message === undefined || message === null || String(message).trim() === '') return;
        type = (type === 'success' || type === 'info') ? type : 'error';
        message = String(message);

        var go = function () {
            var el = document.createElement('div');
            el.className = 'adn-toast adn-toast--' + type;
            el.setAttribute('role', type === 'error' ? 'alert' : 'status');

            var text = document.createElement('span');
            text.className = 'adn-toast__text';
            text.textContent = message;

            var close = document.createElement('button');
            close.type = 'button';
            close.className = 'adn-toast__close';
            close.setAttribute('aria-label', __('commun.fermer'));
            close.textContent = '×';

            el.appendChild(text);
            el.appendChild(close);
            el.addEventListener('click', function () { dismiss(el); });

            getWrap().appendChild(el);

            // 5 s minimum, +40 ms par caractère, 12 s maximum
            setTimeout(function () { dismiss(el); }, Math.min(12000, 5000 + message.length * 40));
        };

        if (document.body) go();
        else document.addEventListener('DOMContentLoaded', go);
    };
})();
