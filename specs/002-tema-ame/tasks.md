---
tipo: tareas
spec: "002"
estado: aprobado
creado: 2026-11-26
aprobado: 2026-11-26
---
# Tareas — Spec 002 · Tema AMÉ (núcleo para vender)
Regla: una tarea cada vez · tests primero · mostrar la salida y PARAR. Cada tarea < 30 min.
Comandos dentro de `bagisto-prueba/prueba-bagisto`. Tests: `php artisan test --testsuite=Ame` · Lint: `php vendor\bin\pint --test packages\Ame`.

## Bloque A · Base del tema
- [x] **T01 · Paquete y tema `ame`** ✅ 2026-11-26 (rojo ThemeNotFound → 1 fallo por `\` vs `/` en Windows → `realpath()` → verde; tema `ame` con la `vite` de fábrica; vistas del paquete con prioridad y respaldo en Bagisto; `composer dump-autoload` tardó ~9 min; suite Ame 88 passed / 252 assertions; la tienda sigue en `default` hasta la T02) — Test primero. `packages/Ame/Theme` con provider que registra `themes.shop.ame` (vistas en el paquete) + suite. (D1)
  Hecho cuando: un test confirma que `ame` existe como tema de tienda y que una vista de prueba del paquete tiene prioridad sobre la de fábrica.
- [x] **T02 · Canal en el tema `ame`** ✅ 2026-11-26 (rojo → verde; migrate/rollback/migrate en pruebas: ame → default → ame; aplicada en desarrollo: canal = `ame`; inicio, Hombre, ficha y carrito responden 200 con el respaldo de vistas de Bagisto; hallazgo: el HTML de fábrica pesa 327–793 KB por página (plantillas de Vue en línea); suite Ame 91 passed / 256 assertions) — Test primero. Migración reversible que pone el canal `default` en `ame`. (D1, RF-11)
  Hecho cuando: tras migrar el canal usa `ame`; tras revertir, `default`; el test lo confirma.
- [x] **T03 · Entorno de medición** — Sitio de Herd con compresión, `APP_DEBUG=false` y cachés; medir con Lighthouse móvil inicio, Hombre y la ficha del Jordan Retro 1 con el tema de fábrica. (D13)
  Hecho cuando: la línea base en entorno D13 queda anotada en `plan.md` junto a la de `artisan serve`.
  ✅ 2026-11-26: sitio `ame-medicion.test` (gzip activo). Rendimiento 86 / 44 / 72 (inicio / Hombre / ficha), CLS de Hombre 0,385. Procedimiento para repetir anotado; `.env` de desarrollo restaurado (91 tests ✅).

## Bloque B · Identidad y estructura
- [x] **T04 · Layout propio** ✅ 2026-11-26 (rojo "Unable to locate component [ame::layout]" → verde 4 tests / 11 aserciones; componente anónimo `<x-ame::layout>` en `src/Resources/components`; `ThemeAsset::url()` con `?v=` hash xxh3 de 8; CSS en el paquete publicado con `vendor:publish --tag=ame-theme-assets --force`; suite Ame 95 passed / 267 assertions; Pint PASS) — Test primero. Layout para páginas propias: `<head>` con título/descripción por página, `ame.css`, sin bundle de Vue. (D2, D3)
  Hecho cuando: una página propia responde 200, enlaza `ame.css` y no carga el JS de Vue de Bagisto.
- [x] **T05 · Recursos de marca** ✅ 2026-11-26 (test primero: rojo 6 fallos → verde; script `tools/generar_recursos_marca.py` (Pillow) desde `tools/fuentes/logo-ame.jpeg`: fondo a #000 puro + recorte; logo encabezado 149×92 WebP 2,6 KB / PNG 5,0 KB; logo 560 px WebP 16,4 KB; favicon.ico 16/32/48 + apple-touch-icon 180 + icon-192 con solo "AMÉ"; Bebas Neue 13,4 KB + DM Sans variable 400–700 36,1 KB (woff2, latin, OFL); suite Ame 101 passed / 282 assertions) — Logo recortado desde `logo-ame.jpeg` (WebP + PNG 2×), favicon AMÉ, fuentes Bebas Neue y DM Sans en woff2 alojadas en el sitio. (D4, D5, RF-11)
  Hecho cuando: los archivos existen en `public/themes/shop/ame/`, el logo pesa < 30 KB y se ve nítido en 360 px.
- [x] **T06 · CSS base** ✅ 2026-11-26 (test primero: rojo "critical.css no existe" → verde; `critical.css` en línea 1,7 KB (paleta, base, franja negra, contenedor) + `@font-face` en línea + precarga de Bebas Neue; `ame.css` con tipografía, secciones, botones, cuadrícula 2/3/4, formularios, foco visible y `prefers-reduced-motion`; **contraste AA:** `text-2` #8A7F72 (3,76) → #71675B (5,32) y texto/botón rojo → `accent-text` #C4191F; #E8202A queda para líneas y detalles; layout con favicon y "Saltar al contenido"; suite Ame 113 passed / 320 assertions; Pint PASS) — `ame.css`: variables del prototipo, tipografía, contenedor, botones, cuadrícula. CSS crítico del encabezado en línea. (D3, RF-01)
  Hecho cuando: el test confirma las variables principales y el CSS en línea; contraste de texto ≥ AA.
- [x] **T07 · Encabezado** ✅ 2026-11-26 (test primero: rojo 8 → verde 9 tests / 20 aserciones; componente `<x-ame::header>` + `View\Navigation` (categorías con `getVisibleCategoryTree`, igual que la API de Bagisto; cantidad con `Cart::getCart()`); logo `<picture>` WebP/PNG con ancho y alto (sin CLS); buscador → `shop.search.index?query=`; menú con `ame.js` (defer) y sin JS el menú queda visible; estilos en el CSS crítico. **Prueba en Chrome real (playwright-core):** 360 px abre con clic, cierra con clic y con Escape, sin desborde horizontal, 0 errores JS; 1440 px menú en línea sin ☰. Vista previa solo-local `/ame/vista-previa` (test: no existe fuera de `local`). **Hallazgos:** (1) `AmeCatalog::category()` guardaba la traducción con `locale` vacío (no es asignable en bloque) → corregido con `forceFill`; (2) simular la fachada `Cart` de Bagisto cuelga la petición → se simula `Navigation::cartQuantity()` y el carrito real se prueba en la T10; (3) `.ame-section` borraba el margen lateral → `padding-block`) — Test primero. Franja negra: logo, menú Hombre · Mujer (desde categorías), buscador, cuenta, carrito con contador; menú de celular con JS vanilla. (RF-02, D5)
  Hecho cuando: el HTML tiene logo con texto alternativo, los 2 enlaces, buscador y contador; el menú abre y cierra en 360 px.
- [x] **T08 · Cinta, pie y configuración** ✅ 2026-11-26 (test primero: rojo 4 → verde 5 tests; `src/Config/ame-theme.php` (whatsapp ← `AME_WHATSAPP`, instagram, cinta, frase) + `AME_WHATSAPP` en `.env.example`; `View\Contact` arma wa.me y muestra "313 792 1336"; cinta roja sobre el encabezado (#C4191F, AA); pie negro con logo 560 (`loading="lazy"`), frase, Tienda (categorías de Bagisto), Contacto (2 Instagram + WhatsApp) y © año; test de marca blanca (sin "Bagisto"/"Webkul" en el marco). Capturas 360/1440 sin desborde ni errores JS. Suite Ame 129 passed / 363 assertions; Pint PASS) — Test primero. `config/ame-theme.php` (WhatsApp `AME_WHATSAPP`, Instagram, cinta, frase); cinta arriba; pie negro con logo, Hombre/Mujer, 2 Instagram, WhatsApp, frase y © AMÉ. (RF-03, RF-04, D10)
  Hecho cuando: el test ve la cinta y el pie completos y, al cambiar `AME_WHATSAPP`, cambia el número sin tocar código.

## Bloque C · Ficha de producto
- [x] **T09 · Ficha** ✅ 2026-11-26 (test primero: rojo → verde 10 tests / 40 aserciones; vista `views/products/view.blade.php` reemplaza `shop::products.view`; `View\ProductPage` (fotos con `product_image()`, precios con `getProductPrices()`, tallas en stock con `ConfigurableOption` — valor = id de la variante para la API del carrito); componente `<x-ame::price>` (tachado + oferta); foto principal 560×610 `fetchpriority="high"`; aviso de flete; **formato COP "$ 135.000"** con migración reversible de la moneda (aplicada en pruebas y desarrollo); soporte de tests `StoreProducts` (importa el Excel mini y activa como Filo). Chrome real 360/1440: 1 h1, "$ 135.000", talla 40, sin desborde, 0 errores JS) — Test primero. Vista propia de producto: `<h1>` con el nombre, foto, precio (o lista tachado + oferta), tallas como botones con etiqueta **CO**, aviso "El flete se paga al recibir (Interrapidísimo)". (RF-08, D8)
  Hecho cuando: el test del Jordan Retro 1 ve 1 `<h1>`, el precio en COP, la talla "40" y el aviso.
- [x] **T10 · Agregar al carrito** ✅ 2026-11-26 (test primero: 3 de 4 ya en verde — el formulario de la T09 cumple el contrato de la API y el contador lee el **carrito real** (pendiente de la T07) — y rojo el del script → verde 4 tests / 20 aserciones; `ame.js`: `fetch` POST con `FormData`, `X-CSRF-TOKEN`, `Accept: application/json`; sin talla → "Elige tu talla…" y foco en la primera talla; error de Bagisto (400) → su mensaje; éxito → contador del encabezado + "¡Listo!…"; botón deshabilitado mientras envía. **Chrome real:** sin talla → mensaje y foco; talla 40 → API 200, contador 0 → 1, el par aparece en `/checkout/cart` de Bagisto, 0 errores JS) — Test primero. `fetch` vanilla a `shop.api.checkout.cart.store` con CSRF; actualiza el contador; mensaje si no se eligió talla. (RF-08, D8)
  Hecho cuando: el test agrega la talla al carrito por la API y el contador del encabezado lo refleja.
- [x] **T11 · Imagen de reemplazo** ✅ 2026-11-26 (test primero: rojo 4 → verde 5 tests; SVG `producto-sin-foto.svg` 993 bytes, 560×610, "AMÉ · FOTO PRÓXIMAMENTE"; `AmeProductImage` extiende `ProductImage` (solo `getPlaceholderUrl()`, solo con el tema `ame`, respeta la imagen que suba Filo); el test de la T09 ahora prohíbe **todo** archivo de `themes/shop/default/build`. **Hallazgo grave corregido:** la caché de páginas de Bagisto servía el contador del carrito de otro visitante → `CartCountReplacer` + `Navigation::cartBadge()` (3 tests, con la caché aislada de Bagisto y **prueba de mutación**). Chrome real: imagen AMÉ en la ficha y en el carrito de Bagisto (que ya muestra "$ 135.000")) — Test primero. SVG AMÉ liviano + helper del tema para productos sin foto. (RF-09, D9)
  Hecho cuando: un producto sin foto muestra la imagen AMÉ y nunca la de Bagisto.
- [x] **T12 · SEO de la ficha** ✅ 2026-11-26 (test primero: rojo 3 → verde 5 tests / 46 aserciones; layout con `canonical`; `ProductPage::metaDescription()` (≤ 155, de Filo o texto de respaldo) y `jsonLd()`: Product + Brand + Offer (precio más bajo, `priceCurrency` COP de Bagisto, InStock/OutOfStock según tallas, NewCondition, vendedor AMÉ); imagen solo si hay fotos reales; `JSON_HEX_TAG` para que un nombre no cierre el `<script>`. Desarrollo: JSON-LD del Jordan con Nike, 135000, COP, InStock; suite Ame 156 passed / 501 assertions; Pint PASS) — Test primero. Título, descripción, `canonical` y JSON-LD Product (nombre, precio COP, disponibilidad). (RF-12)
  Hecho cuando: el JSON-LD es válido y trae precio y `priceCurrency: COP`.

## Bloque D · Categoría
- [ ] **T13 · Listado** — Test primero. Vista de categoría con el mismo método del repositorio que usa `/api/products`; tarjetas (foto, nombre con elipsis, precio/oferta); 2 por fila en 360 px. (RF-06, RF-07, D7)
  Hecho cuando: Hombre muestra los mismos productos que la API para la misma categoría.
- [ ] **T14 · Filtros GET** — Test primero. Formulario en orden talla (CO) → marca → color → precio; funciona sin JS. (RF-06, D7)
  Hecho cuando: para cada filtro, el resultado coincide con la API de Bagisto (test de igualdad).
- [ ] **T15 · Paginación y SEO del listado** — Test primero. Enlaces de paginación reales, `<h1>` con el nombre de la categoría, meta título/descripción de la categoría, `canonical`. (RF-12)
  Hecho cuando: la página 2 se abre por enlace y cada página tiene 1 `<h1>` y su meta.

## Bloque E · Inicio
- [ ] **T16 · Secciones** — Test primero. Lo nuevo (`new`), Tendencia (`featured`), Más comprados (ventas); máx. 4; secciones vacías ocultas; caché que se borra al guardar un producto. (RF-05, D6)
  Hecho cuando: prender/apagar los interruptores mueve el producto entre secciones y una sección vacía no aparece.
- [ ] **T17 · Portada y SEO del inicio** — Test primero. Logo + "Para que AMÉS cada par", accesos a Hombre y Mujer, título "AMÉ SHOW ROOM | Tenis en Envigado" y su descripción. (RF-05, RF-12)
  Hecho cuando: el inicio tiene 1 `<h1>`, la frase, los accesos y el meta exacto.

## Bloque F · Carrito, checkout y marca blanca
- [ ] **T18 · Carrito y checkout** — Test primero. Esas rutas cargan el bundle de Bagisto + `ame-checkout.css`; el carrito muestra el aviso de flete. (RF-10, D2)
  Hecho cuando: carrito y checkout cargan Vue y se ven con la identidad AMÉ; las páginas propias siguen sin Vue.
- [ ] **T19 · Marca blanca de textos** — Test primero. Traducciones propias para los textos de Bagisto que queden ("Envío gratuito", "Desarrollado por…"), favicon y título. (RF-11, D11)
  Hecho cuando: inicio, Hombre, ficha, carrito y checkout no contienen "Bagisto", "Webkul" ni "guayos".

## Bloque G · Cierre
- [ ] **T20 · robots.txt y revisión SEO** — `robots.txt` con el mapa del sitio; revisión de enlaces rastreables. (RF-12, D12)
  Hecho cuando: Lighthouse SEO = 100 en las 3 páginas (entorno D13).
- [ ] **T21 · Rendimiento** — Lighthouse móvil en entorno D13 de inicio, Hombre y ficha; ajustes (imágenes, CSS crítico, diferir JS) hasta la meta. (RF-13)
  Hecho cuando: rendimiento, accesibilidad y SEO ≥ 90, LCP < 2,5 s, CLS < 0,1 en las 3 páginas; resultados en `validacion.md`.
- [ ] **T22 · Revisión de calidad** — Suite `Ame`, Pint, 0 cambios en `packages/Webkul`, capturas 360 px y 1440 px. (Principios 3 y 4)
  Hecho cuando: todo verde y capturas listas para Filo.

→ Al terminar: **Fase 6 · Validación** (`validacion.md`) + aprobación de Filo en su celular.
