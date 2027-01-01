(function () {
    'use strict';

    // Fiche article : la barre du bas suit les modifications du formulaire principal (data-save-form), pas celles de la galerie ni des variantes.
    document.querySelectorAll('[data-save-bar]').forEach(function (bar) {
        var form = document.getElementById(bar.getAttribute('data-save-bar'));
        var state = bar.querySelector('[data-save-state]');
        var idle = state.textContent;
        var leaving = false;

        var read = function () {
            return JSON.stringify(Array.from(new FormData(form), function (entry) {
                return entry[1] instanceof File ? [entry[0], entry[1].name, entry[1].size] : entry;
            }));
        };
        // Après un refus du serveur, les valeurs affichées ne sont pas enregistrées : la fiche reste « modifiée ».
        var saved = bar.hasAttribute('data-unsaved') ? null : read();
        var isDirty = function () { return read() !== saved; };
        var refresh = function () {
            var dirty = isDirty();
            bar.classList.toggle('is-dirty', dirty);
            var text = dirty ? 'Modifications non enregistrées' : idle;
            if (state.textContent !== text) { state.textContent = text; }
        };

        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        form.addEventListener('submit', function () { leaving = true; });
        // Enregistrer la galerie ou une variante recharge la page : on prévient avant de perdre la fiche en cours.
        window.addEventListener('beforeunload', function (event) {
            if (!leaving && isDirty()) { event.preventDefault(); event.returnValue = ''; }
        });
        // Retour arrière du navigateur : la page revient telle qu'on l'a quittée.
        window.addEventListener('pageshow', function () { leaving = false; refresh(); });
        refresh();
    });
})();
