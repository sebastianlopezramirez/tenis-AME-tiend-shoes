---
tipo: plan
spec: "002"
estado: aprobado
creado: 2026-11-26
aprobado: 2026-11-26
---
# Plan — Spec 002 · Tema AMÉ (núcleo para vender)

## Resumen
Un paquete propio `packages/Ame/Theme` registra un tema de tienda **`ame`** en Bagisto. Bagisto busca cada vista **primero en el tema activo** y, si no la encuentra, usa la de fábrica (`ThemeViewFinder::addThemeNamespacePaths`). Por eso el tema AMÉ reemplaza **solo** lo que la spec pide y deja el resto de Bagisto intacto (principio 3).
- **Páginas propias** (inicio, categoría, ficha): HTML completo desde el servidor (Blade) + **CSS nativo** + **JS vanilla mínimo**. Sin Vue y sin Tailwind (principio 1).
- **Carrito y checkout**: los componentes Vue de Bagisto, cargados **solo en esas rutas**, con una hoja de estilos AMÉ encima.

## Línea base medida (2026-11-26, tema de fábrica, Lighthouse móvil, `artisan serve`)
| Página | Rend. | Acces. | SEO | LCP | CLS | TBT | JS ejecutado |
|---|---|---|---|---|---|---|---|
| Inicio | 34 | 93 | 83 | 14,0 s | 0,03 | 940 ms | 2,8 s |
| Hombre | 7 | 89 | 83 | 22,0 s | 0,379 | 4.690 ms | 7,0 s |
| Ficha | 26 | 93 | 83 | 16,0 s | 0,016 | 2.710 ms | 4,7 s |
Causas: (1) entorno de desarrollo (sin compresión: −1,6 MB posibles; `APP_DEBUG`; respuesta del servidor hasta 6,5 s) y (2) **estructural**: Vue dibuja en el navegador lo que el servidor podría enviar hecho; enlaces no rastreables; sin `robots.txt`.

## Línea base en entorno D13 (2026-11-26, T03 — **punto de partida real**)
Sitio Herd `http://ame-medicion.test` (nginx gzip nivel 5), `APP_ENV=production`, `APP_DEBUG=false`, `config/route/view/event:cache`, tema `ame` con vistas de fábrica de respaldo. Lighthouse 12 móvil.
| Página | Rend. | Acces. | B. prác. | SEO | FCP | LCP | CLS | TBT | Peso total | Servidor |
|---|---|---|---|---|---|---|---|---|---|---|
| Inicio | 86 | 96 | 79 | 92 | 2,2 s | 2,8 s | 0 | 320 ms | 211 KB | 190 ms |
| Hombre | **44** | 96 | 79 | 92 | 3,0 s | 4,0 s | **0,385** | 760 ms | 251 KB | 380 ms |
| Ficha | 72 | 96 | 76 | 92 | 2,3 s | 3,2 s | 0,001 | 790 ms | 254 KB | 270 ms |
Lectura: el entorno explica la mayor parte de la diferencia con `artisan serve` (HTML de 327 KB → 23 KB comprimido). Lo que queda es **estructural** y es lo que atacan las páginas propias: CLS de la categoría (las tarjetas aparecen cuando Vue termina), TBT por el JS de Vue, imagen LCP sin prioridad (`prioritize-lcp-image` ~600 ms en Hombre) y `robots.txt` ausente.
Fallos que son del entorno y no se corrigen en código: `is-on-https`, `redirects-http`, `uses-http2` (el sitio de medición no tiene SSL; producción sí).
**Cómo repetir la medición (T22):** `herd link ame-medicion` (¡Herd reescribe `APP_URL`!) → respaldar `.env` → `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=http://ame-medicion.test` → `php artisan optimize` → Lighthouse móvil a las 3 URLs → restaurar `.env` con `APP_URL=http://localhost:8000` → `php artisan optimize:clear`.

## Ajustes al implementar
- **T06 · Contraste AA (RF-13):** dos colores del prototipo no llegan a 4,5:1 sobre el crema. `--text-2` #8A7F72 (3,76) → **#71675B** (5,32); el rojo como **texto o fondo de botón** usa **#C4191F** (`--accent-text`, el tono de hover del prototipo, ~5,8). `#E8202A` se mantiene para líneas, bordes y detalles. El test `BaseCssTest` calcula el contraste de cada par en cada corrida.
- **T09 · Formato del precio COP (RF-08):** Bagisto mostraba "135.000,00 $" (moneda sin configurar: 2 decimales, miles con ",", sin posición). Se corrige con **los ajustes de moneda de Bagisto** (migración reversible `2026_11_26_100002_format_cop_currency`: 0 decimales, miles ".", `left_with_space`) → **"$ 135.000" en toda la tienda** (ficha, carrito, checkout, correos, facturas), sin formateador propio. Equivale a editarlo en Admin › Configuración › Monedas. ⚠️ Revisar en la T22 la línea base de `CoreTest` (formato de precio) en `AGENTS.md`.
- **T11 · Imagen de reemplazo (D9):** el reemplazo "por tema" de Bagisto exige que la imagen esté en una **compilación de Vite** (`TemplateRegistry::placeholderUrl`), que el tema AMÉ no tiene (principio 1). Se usa `Ame\Theme\Support\AmeProductImage` (extiende `Webkul\Product\ProductImage`, solo cambia `getPlaceholderUrl()`, registrada en el contenedor): la imagen AMÉ sale en ficha, APIs de producto y **carrito/checkout de Bagisto**. La imagen que Filo suba en el panel sigue ganando; el panel de administración conserva la de Bagisto.
- **T11 · ⚠️ Caché de páginas de Bagisto (FPC):** Bagisto guarda páginas completas para visitantes sin sesión (`Webkul\FPC` + `spatie/laravel-responsecache`, 7 días, se borra con los eventos de producto/categoría). **Todo dato personal en nuestras páginas necesita un *replacer***, como hace Bagisto con su mini-carrito. Se agregó `CartCountReplacer` (contador del encabezado); prueba de mutación: sin él, el visitante B veía el "1" del visitante A. Aplica a las próximas páginas (categoría, inicio): nada personal fuera de un replacer. En desarrollo, tras cambiar vistas: `php artisan responsecache:clear`.
- **T14 · ⚠️ Clave de la caché de páginas sin "?…":** el hasher de Bagisto (`Webkul\FPC\Hasher\DefaultHasher`) **ignora la URL después del `?`** (salvo la búsqueda), y sus listeners solo borran la URL base. Con categorías renderizadas en el servidor, `/hombre?size[]=11` recibía el `/hombre` guardado. Se agregó `Ame\Theme\Support\AmeCacheProfile` (extiende el de Bagisto): las páginas con filtros, orden, límite o página **no leen ni escriben** la caché; `/hombre` sola sí (y `?utm_…` también). Prueba de mutación hecha.
- **T14 · Formato de filtros:** el formulario GET envía `size[]=…` y `price_min/price_max`; el repositorio de Bagisto espera `size=1,2` y `price=min,max` (y **falla con 500** si recibe arreglos). `CategoryPage::normalize()` traduce; los enlaces con comas también sirven.
- **T16 · Sin caché propia en el inicio (cambia D6):** D6 pedía una caché de 10 min que se borrara al guardar un producto. No hace falta: la caché de páginas de Bagisto **ya borra el inicio** al crear/editar/borrar un producto y al crear o cancelar un pedido (`Webkul\FPC\Listeners\Product` y `Order`), que es justo cuando cambian "Lo nuevo", "Tendencia" y "Más comprados". Una segunda caché solo agregaría datos viejos posibles. "Más comprados" = líneas padre de `order_items` (sin pedidos `canceled`/`fraud`/`closed`), restando canceladas y reembolsadas, solo productos activos y visibles.
- **T16 · Repositorio compartido:** `ProductRepository::getAll()` deja sus *joins* en el repositorio (singleton); un `findWhereIn()` después falló con "Column 'id' is ambiguous". Tras `getAll()` se usa una consulta nueva del modelo.
- **T18 · Carrito y checkout por ganchos (D2):** en vez de copiar sus vistas Vue (600+ líneas), `Listeners\CheckoutBranding` usa los `view_render_event` de Bagisto (como su paquete PayPal): fuentes + `ame-checkout.css` en el `<head>` (solo carrito/checkout/confirmación), franja AMÉ antes de su cabecera (que se envuelve para ocultar solo su logo) y aviso de flete junto al total. Las actualizaciones de Bagisto no rompen nada mientras existan esos ganchos (el test lo vigila).
- **T19 · Marca blanca (RF-11, D11):** (1) **traducciones propias** en `Resources/lang/vendor/shop/es/` cargadas con `translation.loader->addPath()` — títulos "Carrito | AMÉ SHOW ROOM", "Finalizar compra | …", textos del logo, y la clave cruda `shop::checkout.onepage.index.bagisto` (error de Bagisto); (2) migración reversible: `logo_alt` del canal = "AMÉ SHOW ROOM" (Bagisto usaba `APP_NAME`) y **PayPal Smart Button desactivado** (AMÉ cobra con Wompi; el botón cargaba el script de PayPal con "Bagisto_Cart"; Filo puede reactivarlo en el panel); (3) middleware `RemovePlatformSignature` quita `<meta name="generator" content="Bagisto">` y `<!-- Built With Bagisto -->` del layout de Bagisto (no tiene gancho y copiarlo obligaría a seguir sus cambios). La barra de depuración de desarrollo sí muestra rutas con "bagisto" — no existe con `APP_DEBUG=false`.
- **T20 · robots.txt y mapa del sitio (RF-12, D12):** Bagisto ya sirve `/robots.txt` y `/sitemap.xml`, pero (1) su robots agrega `Content-Signal: …` (propuesta de Cloudflare), que Lighthouse marca como error, y (2) su sitemap es un **índice de archivos** que solo existe después de crearlo en Admin › Marketing › Sitemaps y procesar la cola — estaba vacío — e incluía las páginas CMS de ejemplo ("Contenido de la Página…") y las variantes de talla. Se reemplaza el controlador por `Ame\Theme\Http\Controllers\SitemapController` (enlazado en el contenedor, extiende el de Bagisto; mismas rutas y nombres): robots con `Disallow: /checkout/, /customer/, /search, /compare, /api/` y la dirección del sitemap con el host de la petición; sitemap **en vivo** (inicio + árbol de categorías visibles + `product_flat` activo, visible, con `url_key` y **sin padre en `products`**). Siempre al día, sin cola ni tarea programada. Lighthouse SEO 92 → **100** en las 3 páginas. Las páginas filtradas no se bloquean en robots: llevan `noindex` y Google tiene que poder leerlo. ⚠️ Para Filo / producción: (a) las 10 páginas CMS (`/page/about-us`, envíos, privacidad…) tienen texto de ejemplo y el diseño de Bagisto — necesitan contenido real antes de enlazarlas o sumarlas al sitemap; (b) las variantes de talla importadas tienen `visible_individually = 1` y su URL responde 200 (contenido duplicado): corregir en el importador de la Spec 001 (cambio, fase 7); (c) `Content-Signal` (uso por IA) quitado; si Filo quiere decidir sobre rastreadores de IA se hace con `User-agent` específicos.
- **T21 · Rendimiento medido (RF-13):** meta cumplida sin cambios (100/99/100, LCP ≤ 1,6 s, CLS 0; ver `validacion.md`). **Lista de despliegue:** HTTPS + HTTP/2 y `Cache-Control: public, max-age=31536000, immutable` para `/themes/shop/ame/` (los archivos llevan `?v=<hash>`, cambian de URL al cambiar). **Repetir** Hombre y ficha cuando haya fotos reales (hoy el LCP es el SVG de reemplazo).
- **T23 · Fase 7 — páginas de cuenta (RF-11):** el test de marca blanca de la T19 solo revisaba el camino de compra; Sebastian encontró "Velocity", "© Webkul" y 5 botones de login social en `/customer/login`. **Lección: un test solo protege lo que revisa** → la T22 recorre todas las páginas que un visitante puede abrir. Mismo patrón que el checkout (ganchos + `ame-checkout.css`), pero la franja va en `layout.content.before` porque el registro de Bagisto dispara dos veces `sign-up.logo.before` y nunca `logo.after` (error de Bagisto). Login social apagado: el instalador lo deja encendido sin claves, los botones solo llevaban a un error. "Mi cuenta" (pedidos, direcciones), contacto y páginas CMS siguen con el aspecto de Bagisto → Etapa 2.
- **T22 · Revisión de calidad — hallazgos fuera de las tareas:**
  - ⚠️ **Correos al cliente con el logo "Velocity":** `emails/layout.blade.php` de Bagisto usa el logo del canal y, si está vacío (hoy), `images/logo.svg` de Bagisto. Igual en la cabecera de las páginas que siguen con aspecto Bagisto. Arreglo: subir el logo AMÉ como logo del canal (Configuración › Canales) — decisión pendiente con Sebastian.
  - **Páginas con aspecto Bagisto (sin su nombre):** resultados de búsqueda (`/search`, **se llega desde el buscador del encabezado AMÉ**), comparar, contacto, 404, páginas CMS y "Mi cuenta" por dentro.
  - `APP_NAME` y `MAIL_FROM_NAME` → **lista de despliegue** (el `.env` del servidor no está en el repo).
  - ✅ Resuelto en la **T25**: logo y favicon AMÉ como logo del canal (migración que solo llena lo vacío). Nuevo para la lista de despliegue: el pie de los correos dice "contact@example.com" → correo de contacto real de AMÉ en Configuración › Correos (lo da Filo).
  - Lección: **las capturas encuentran lo que los tests no buscan** (miga de pan, datos de prueba visibles).
- **T26 · Búsqueda propia (RF-06, RF-07, RF-11):** misma lógica que `/api/products` (sugerencia, `getAll` con `query`, término guardado para el reporte del panel), página en Blade sin Vue, filtros y paginación de la categoría. ⚠️ **La búsqueda no puede ir a la caché de páginas:** con Vue los productos llegaban por la API (sin caché); ahora van en el HTML y los listeners de Bagisto no borran `/search?…` al cambiar un producto → `AmeCacheProfile` la excluye (prueba de mutación). Sigue siendo `noindex` y bloqueada en `robots.txt`. ⚠️ **Decisión pendiente:** "tenis" no aparece en ningún nombre de producto, así que esa búsqueda da 0 resultados (igual en Bagisto). Opciones: tratar "tenis/zapatillas/sneakers" como "todo el catálogo", o agregar la palabra a las meta-palabras clave de los productos al importar.
- **T05/T06 · Logo en escritorio:** el prototipo sube el logo a 54 px desde 900 px; el archivo de 92 px se ve un poco menos nítido en pantallas 2× de escritorio. Si Filo lo nota, regenerar a 108 px.

## Decisiones
| # | Decisión | Por qué | RF |
|---|---|---|---|
| D1 | Paquete `Ame\Theme` que registra el tema `ame` desde su provider (`themes.shop.ame`, vistas en `packages/Ame/Theme/src/Resources/views`) y una migración reversible que pone el canal `default` en el tema `ame` | Todo el tema vive en `packages/Ame`; volver al de fábrica = revertir la migración | RF-11 |
| D2 | **Layout propio** para las páginas propias: carga solo `ame.css` + `ame.js`. En **carrito y checkout** el layout además carga el bundle de Bagisto (Vue + su CSS) y `ame-checkout.css` encima | El JS de Vue (316 KB, hasta 7 s de ejecución) sale de inicio/categoría/ficha | RF-10, RF-13 |
| D3 | **CSS nativo** en un solo archivo `ame.css` con variables del prototipo (`--bg`, `--surface`, `--accent`…); CSS crítico del encabezado **en línea** en el `<head>`; sin paso de compilación (archivo servido desde `public/themes/shop/ame/`, versionado por hash) | Principio 1; menos peticiones = mejor LCP | RF-01, RF-13 |
| D4 | Letras **Bebas Neue** y **DM Sans** alojadas en el propio sitio (woff2, solo los pesos usados, `font-display: swap`, precarga de la del título) | Sin llamadas a Google Fonts: más rápido y sin saltos de texto (CLS) | RF-01, RF-13 |
| D5 | **Logo:** recortar `logo-ame.jpeg` (1254 px) a su contenido y exportarlo en WebP + PNG al doble del alto del encabezado. Encabezado y pie en **negro `#000`** (el logo viene sobre negro puro; con `#111009` se vería el borde del recuadro) | Nítido en pantallas de alta densidad, sin recuadro visible | RF-02, RF-04 |
| D6 | **Inicio** (Blade): 3 consultas con el repositorio de productos de Bagisto — `new = 1`, `featured = 1` y más vendidos (por `order_items`), máx. 4 c/u, solo activos; caché de 10 min que se borra con los eventos `catalog.product.update.after` | Filo controla con los interruptores; el inicio sale rápido | RF-05 |
| D7 | **Categoría** (Blade): usa el **mismo método del repositorio** que la API `/api/products` (ya verificado: filtros correctos en la T22 de la Spec 001). Filtros como **formulario GET** (funciona sin JS) en orden talla → marca → color → precio; talla con su etiqueta **CO**; paginación con enlaces reales | Mismos resultados que Bagisto; Google puede rastrear los enlaces; cero JS para filtrar | RF-06, RF-07, RF-12 |
| D8 | **Ficha** (Blade): tallas como botones de radio (etiqueta CO); "Agregar al carrito" con un `fetch` vanilla a la ruta existente `shop.api.checkout.cart.store` (CSRF) y contador del carrito actualizado; datos estructurados **JSON-LD Product** (nombre, precio COP, disponibilidad) | Reusa la lógica de carrito de Bagisto sin cargar Vue | RF-08, RF-12 |
| D9 | **Imagen de reemplazo** AMÉ propia (SVG liviano: fondo beige + marca suave) usada por un helper del tema cuando el producto no tiene foto | Nunca el dibujo genérico de Bagisto | RF-09 |
| D10 | Configuración `config/ame-theme.php` (WhatsApp desde `.env` `AME_WHATSAPP`, Instagram, texto de la cinta, frase de marca) | Cambiar el número sin tocar código | RF-03, RF-04 |
| D11 | **Marca blanca:** favicon AMÉ, título del sitio, y textos de Bagisto que aún aparezcan en carrito/checkout reemplazados con traducciones propias (`lang/vendor/shop/es`) | Cero rastros de Bagisto/Webkul en la tienda | RF-11 |
| D12 | **SEO base:** título/descripción por página, un `<h1>`, `canonical`, `robots.txt`; títulos de categoría desde el meta título que Sebastian ya cargó | Corrige los 2 fallos SEO medidos (enlaces, robots) | RF-12 |
| D13 | **Entorno de medición** parecido a producción para Lighthouse: sitio de **Herd** (nginx con compresión) + `APP_DEBUG=false` + `config:cache`, `route:cache`, `view:cache`; misma URL de producto en cada medición | `artisan serve` falsea los números (sin compresión, sin caché) | RF-13 |

## Pruebas (principio 4)
- Suite `Ame` (base `prueba_bagisto_test`, catálogo de `AmeCatalog`), tests **feature por HTTP**:
  - Inicio, Hombre y ficha responden 200, con **un solo `<h1>`**, título y descripción propios, y **sin** las palabras "Bagisto", "Webkul" ni "guayos" (RF-11, RF-12).
  - La cinta y el aviso de flete aparecen en inicio, ficha y carrito (RF-03, RF-08, RF-10).
  - Prender/apagar "Nuevo" y "Destacado" mueve el producto entre secciones; una sección vacía no se pinta (RF-05).
  - Filtros por GET devuelven lo mismo que la API de Bagisto para talla, marca, color y precio (RF-06).
  - Producto sin foto → imagen de reemplazo AMÉ (RF-09).
  - Ficha: talla en CO, JSON-LD con precio en COP; agregar al carrito por la ruta de la API funciona (RF-08).
  - Páginas propias **no** cargan el bundle de Vue; carrito y checkout **sí** (D2).
- **Medición manual** (Lighthouse móvil en el entorno D13) de inicio, Hombre y una ficha, guardada en `validacion.md` frente a la línea base (RF-13).
- **Visual:** capturas en 360 px y 1440 px para la aprobación de Filo.

## Trazabilidad RF → decisión → prueba
| RF | Decisión | Prueba |
|---|---|---|
| RF-01 | D3, D4 | visual + Lighthouse |
| RF-02 | D5 | feature (encabezado) + visual |
| RF-03 | D10 | feature (cinta) |
| RF-04 | D5, D10 | feature (pie, WhatsApp configurable) |
| RF-05 | D6 | feature (interruptores y secciones) |
| RF-06 | D7 | feature (filtros = API) |
| RF-07 | D7 | feature (tarjeta, oferta) |
| RF-08 | D8 | feature (ficha, carrito, JSON-LD) |
| RF-09 | D9 | feature (reemplazo) |
| RF-10 | D2, D11 | feature (Vue solo en carrito/checkout) + visual |
| RF-11 | D1, D11 | feature (sin "Bagisto"/"Webkul"/"guayos") |
| RF-12 | D7, D8, D12 | feature (h1, meta, JSON-LD) + Lighthouse SEO |
| RF-13 | D2–D5, D13 | Lighthouse en entorno D13 |

## Riesgos
| Riesgo | Plan B |
|---|---|
| El layout de Bagisto mezcla Vue en piezas compartidas (encabezado, minicarrito) y el layout propio rompe algo del checkout | El checkout sigue usando el layout de Bagisto completo con `ame-checkout.css` encima; solo inicio/categoría/ficha usan el layout propio |
| Los filtros GET no devuelven lo mismo que la API | Test de igualdad contra la API (D7); si difieren, se llama al mismo controlador internamente |
| Lighthouse < 90 aun con el entorno D13 | Imágenes WebP con tamaños, CSS crítico, diferir `ame.js`; el informe dice qué falta |
| Una actualización de Bagisto cambia sus vistas | El tema solo reemplaza vistas propias; las de fábrica siguen funcionando como respaldo |
| Logo JPEG con textura se ve "sucio" al reducirlo | Exportar a 2× y revisar en 360 px; si no basta, pedir a Filo el archivo original del diseñador |

## Orden de construcción (detalle en `tasks.md`)
1. Paquete + tema `ame` registrado + layout mínimo + entorno de medición D13 (y medir la línea base allí).
2. Encabezado, cinta, pie, letras, logo, CSS base.
3. Ficha (con carrito por API y JSON-LD).
4. Categoría con filtros.
5. Inicio con secciones.
6. Carrito/checkout con estilos AMÉ + marca blanca de textos.
7. SEO base + medición Lighthouse + capturas para Filo.
