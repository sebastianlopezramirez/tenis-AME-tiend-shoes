/*
 * AMÉ SHOW ROOM — JS vanilla de las páginas propias (Spec 002 · D2).
 * Se carga con "defer": nunca bloquea el dibujo de la página.
 */
(function () {
    'use strict';

    /* ---------- Menú del celular (RF-02) ---------- */
    function setupMenu(button) {
        var menu = document.getElementById(button.getAttribute('aria-controls'));

        if (!menu) {
            return;
        }

        function toggle(open) {
            button.setAttribute('aria-expanded', String(open));
            button.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
            menu.classList.toggle('is-open', open);
        }

        button.addEventListener('click', function () {
            toggle(button.getAttribute('aria-expanded') !== 'true');
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
                toggle(false);
                button.focus();
            }
        });
    }

    document.querySelectorAll('[data-ame-menu-toggle]').forEach(setupMenu);
})();
