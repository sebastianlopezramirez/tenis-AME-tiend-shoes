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

    /* ---------- Agregar al carrito (RF-08, D8) ----------
       Envía el formulario de la ficha a la API del carrito de Bagisto (misma lógica que su
       página Vue) y actualiza el contador del encabezado sin recargar la página. */
    function setCartCount(quantity) {
        document.querySelectorAll('[data-ame-cart-count]').forEach(function (counter) {
            counter.textContent = String(quantity);
            counter.hidden = !quantity;
        });
    }

    function setupAddToCart(form) {
        var button = form.querySelector('[type="submit"]');
        var message = form.querySelector('[data-ame-cart-msg]');
        var csrf = document.querySelector('meta[name="csrf-token"]');

        function say(text, ok) {
            message.textContent = text;
            message.classList.toggle('is-ok', Boolean(ok));
        }

        form.noValidate = true; // our message instead of the browser bubble

        // Color x size: the sizes shown are only those of the chosen color (each size carries its data-ame-color).
        var colors = form.querySelectorAll('[name="ame_color"]');
        var sizeLabels = form.querySelectorAll('.ame-size');
        var hint = form.querySelector('[data-ame-size-hint]');
        var colorName = form.querySelector('[data-ame-color-name]');

        if (colors.length) {
            sizeLabels.forEach(function (label) {
                label.hidden = true; // they appear when a color is chosen
            });

            colors.forEach(function (color) {
                color.addEventListener('change', function () {
                    colorName.textContent = color.getAttribute('data-label');

                    if (hint) {
                        hint.hidden = true;
                    }

                    sizeLabels.forEach(function (label) {
                        var input = label.querySelector('input');
                        var belongs = input.getAttribute('data-ame-color') === color.value;

                        label.hidden = !belongs;

                        if (!belongs) {
                            input.checked = false;
                        }
                    });
                });
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var colorInputs = form.querySelectorAll('[name="ame_color"]');

            if (colorInputs.length && !form.querySelector('[name="ame_color"]:checked')) {
                say('Elige tu color para agregarlo al carrito.');
                colorInputs[0].focus();
                return;
            }

            var sizes = form.querySelectorAll('[name="selected_configurable_option"]');

            if (sizes.length && !form.querySelector('[name="selected_configurable_option"]:checked')) {
                say('Elige tu talla para agregarlo al carrito.');
                sizes[0].focus();
                return;
            }

            button.disabled = true;
            say('Agregando…', true);

            var data = new FormData(form);
            data.delete('ame_color'); // only for choosing sizes on the page; the cart API does not use it

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf ? csrf.content : ''
                },
                body: data,
                credentials: 'same-origin'
            })
                .then(function (response) {
                    return response.json().then(function (json) {
                        return { ok: response.ok, json: json };
                    });
                })
                .then(function (result) {
                    if (!result.ok) {
                        say(result.json.message || 'No pudimos agregarlo. Intenta de nuevo.');
                        return;
                    }

                    setCartCount(result.json.data ? result.json.data.items_qty : 0);
                    say('¡Listo! Lo agregamos a tu carrito.', true);
                })
                .catch(function () {
                    say('Sin conexión. Revisa tu internet e intenta de nuevo.');
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    }

    document.querySelectorAll('[data-ame-add-to-cart]').forEach(setupAddToCart);

    /* ---------- Filtros de categoría (RF-06) ----------
       En celular quedan plegados para no tapar los productos; en escritorio, siempre abiertos. */
    if (window.matchMedia('(min-width: 900px)').matches) {
        document.querySelectorAll('.ame-filters').forEach(function (filters) {
            filters.open = true;
        });
    }

    // Empty price boxes are not sent: cleaner links to share (/hombre?size[]=11, not …&price_min=&price_max=).
    document.querySelectorAll('.ame-filters__form').forEach(function (form) {
        form.addEventListener('submit', function () {
            form.querySelectorAll('input[type="number"]').forEach(function (input) {
                input.disabled = input.value === '';
            });
        });
    });
})();
