---
tipo: validacion
spec: "002"
estado: aprobada técnicamente · falta la aprobación de Filo
creado: 2026-11-28
---
# Validación — Spec 002 · Tema AMÉ

Recorrido RF por RF con evidencia (Fase 6, 2026-11-29). Fuentes: suite `Ame` (**240 tests, 1.088 aserciones**, contra `prueba_bagisto_test`; 162 son del tema), Chrome real (360 / 320 / 1440 px), Lighthouse móvil en el entorno D13 y las **14 capturas** de `capturas/`. Commits del tema: `99ee7a2` → `43cc03a`. 0 archivos de `packages/Webkul` modificados.

## Veredicto
**APROBADA TÉCNICAMENTE.** Los 13 requisitos se cumplen con evidencia. Antes de cerrar la spec falta **un solo criterio que no depende del código: que Filo apruebe cómo se ve en su celular**. Tres verificaciones quedan para cuando haya datos reales (no bloquean): LCP con fotos de Filo, INP de campo en producción y la decisión sobre la búsqueda "tenis".

## Requisitos
| RF | Qué exige | Evidencia | ✓ |
|---|---|---|---|
| RF-01 | Colores y letras del prototipo, modo claro | `BaseCssTest` (paleta como variables CSS; contraste AA calculado en 10 pares); `BrandAssetsTest` (Bebas Neue + DM Sans woff2 propias); capturas | ✅ |
| RF-02 | Encabezado negro: logo nítido, Hombre · Mujer, buscador, cuenta, carrito con contador; menú de celular | `HeaderTest` (9 tests: logo sin salto, categorías del panel, buscador con etiqueta, cuenta y carrito accesibles, contador, botón de menú); `CartCountCacheTest` (el contador nunca es el de otro visitante); Chrome 360: menú abre y cierra con Escape | ✅ |
| RF-03 | Cinta "Envíos a toda Colombia · El flete se paga al recibir" siempre arriba | `FooterTest` (cinta sobre el encabezado); `CheckoutBrandingTest` y `AccountBrandingTest` (también en carrito, checkout y cuenta); capturas | ✅ |
| RF-04 | Pie negro: logo, Hombre/Mujer, 2 Instagram, WhatsApp configurable, frase, © AMÉ, sin Bagisto/Webkul | `FooterTest` (5 tests, incluido cambiar el WhatsApp con `AME_WHATSAPP` sin tocar código) | ✅ |
| RF-05 | Inicio: logo + frase; hasta 4 en Lo nuevo / Tendencia / Más comprados; sección vacía no se muestra | `HomeHeroTest` (5) + `HomeSectionsTest` (5: interruptores del panel, mover entre secciones, máx. 4 = los mismos 4 de la API, más vendidos por pares vendidos, secciones vacías ocultas); captura `01-inicio` | ✅ |
| RF-06 | Hombre / Mujer: activos en cuadrícula (2 en celular); filtros talla → marca → color → precio; talla CO | `CategoryPageTest` (mismos productos y orden que `/api/products`); `CategoryFiltersTest` (7: cada filtro = la API, orden, talla CO); `BaseCssTest` (2 por fila / 4 en escritorio); `ListingCacheTest`; también en la búsqueda (`SearchPageTest`) | ✅ |
| RF-07 | Tarjeta: foto, nombre, precio; oferta = lista tachada + oferta | `CategoryPageTest` (foto, nombre, precio, enlace); `ProductPageTest` › bloque de precio (`<del>` con "Antes" para lectores de pantalla) — el mismo componente `<x-ame::price>` de la tarjeta | ✅ |
| RF-08 | Ficha: nombre como h1, foto, precio (u oferta), talla CO, aviso de flete junto al precio, agregar al carrito | `ProductPageTest` (6 + precio COP "$ 230.000"); `AddToCartTest` (4: talla elegida al carrito, sin talla no deja, contador); Chrome: agregar al carrito → "¡Listo!" | ✅ |
| RF-09 | Sin foto → imagen AMÉ de reemplazo (nunca la de Bagisto) | `PlaceholderImageTest` (5: ficha, API, carrito de Bagisto; vuelve a la de Bagisto con el tema de fábrica) | ✅ |
| RF-10 | Carrito y checkout con identidad AMÉ (componentes de Bagisto); aviso de flete en el carrito | `CheckoutBrandingTest` (5); Chrome: compra de la ficha al checkout con Vue de Bagisto funcionando; capturas `05-carrito`, `06-checkout` | ✅ |
| RF-11 | Ninguna página muestra Bagisto/Webkul (nombre, logo, textos, favicon); título sin "guayos" | `WhiteLabelTest` (8), `AccountBrandingTest` (13, T23), `ChannelLogoTest` (5, T25: correos), `SearchPageTest` (T26); **barrido de las 48 páginas GET** de la T22 (0 menciones). Ver "Lo que sigue con aspecto Bagisto" abajo | ✅ |
| RF-12 | Inicio, categoría, ficha: título y descripción propios, un h1; título del inicio exacto; ficha con datos para buscadores | `HomeHeroTest` (título y descripción exactos), `CategoryPaginationSeoTest` (7), `ProductSeoTest` (5: JSON-LD con precio COP y disponibilidad), `RobotsSitemapTest` (7); **Lighthouse SEO 100** en las 3 páginas | ✅ |
| RF-13 | Celular: Lighthouse ≥ 90, LCP < 2,5 s, CLS < 0,1, INP < 200 ms, contraste AA | Lighthouse móvil D13 (mediana de 3): **rendimiento 100 / 99 / 100, accesibilidad 100, SEO 100, LCP 1,5–1,6 s, CLS 0**, también con foto (T24); contraste AA en `BaseCssTest`. INP: TBT 0–100 ms en laboratorio (indicador); el INP real se mide en producción | ✅ |

## Casos límite
| Caso | Evidencia | ✓ |
|---|---|---|
| Inicio sin productos marcados ni vendidos → solo encabezado, cinta, accesos y pie | `HomeSectionsTest` (secciones vacías no se pintan); visto en desarrollo: "Más comprados" desapareció al apagar la Prueba 1 | ✅ |
| Nombre largo → elipsis en la tarjeta, completo en la ficha | `ame.css`: `.ame-card__name` con `-webkit-line-clamp: 2`; la ficha lo pone entero en el `h1` (`ProductPageTest`) | ✅ (revisado en código) |
| Producto con una sola talla | Jordan Retro 1 Dorado: la ficha muestra 1 botón (Chrome, T24) | ✅ |
| Tallas sin stock → no se muestran (como Bagisto) | Las tallas salen de `ConfigurableOption::getAllowedVariants()` de Bagisto, que solo incluye variantes `isSaleable()` (línea 53); Gazelle: 4 variantes con stock = 4 botones | ✅ (revisado en código, sin test propio) |
| 320 px y 1440 px sin desborde | Chrome 2026-11-29: inicio, Hombre, Mujer, ficha, búsqueda, login y carrito → 0 desbordes, 0 errores JS en ambos anchos | ✅ |

## Criterios de aceptación
- [x] Ninguna señal de Bagisto/Webkul en inicio, Hombre, ficha, carrito y checkout (y además login, registro, contraseña, búsqueda y correos).
- [x] El aviso de flete aparece en la cinta, la ficha y el carrito (y en el checkout).
- [x] Prender "Nuevo" o "Destacado" lo pone en su sección del inicio; apagarlo lo quita (`HomeSectionsTest`).
- [x] Un producto activo sin foto se ve con la imagen AMÉ (`PlaceholderImageTest`).
- [x] Lighthouse móvil ≥ 90 (rendimiento, accesibilidad, SEO) en inicio, Hombre y ficha; LCP < 2,5 s; CLS < 0,1.
- [ ] **Filo aprueba cómo se ve en su celular.** → enviarle las capturas de `capturas/` (o un enlace de prueba) y anotar aquí su respuesta.

## Cambios durante la implementación (Fase 7)
| Tarea | Motivo | Resultado |
|---|---|---|
| T23 | Sebastian vio "Velocity", "© Webkul" y login social en `/customer/login` | Login, registro, olvido y restablecer con identidad AMÉ; login social apagado |
| T24 | No se puede esperar las fotos de Filo | 2 pares de prueba con foto generada (sin marca); Lighthouse con foto = 100 |
| T25 | Hallazgo de la T22: correos con el logo "Velocity" | Logo y favicon AMÉ del canal (solo llena lo vacío) |
| T26 | Pedido de Sebastian: la búsqueda conservaba el aspecto de Bagisto | Búsqueda propia sin Vue, mismos resultados que la API, fuera de la caché |

## Lo que sigue con aspecto Bagisto (sin su nombre ni su logo) → Etapa 2
Contacto, comparar, página 404, páginas informativas (CMS, con texto de ejemplo) y "Mi cuenta" por dentro (pedidos, direcciones). Todas ya llevan el logo y el favicon AMÉ (T25) y ninguna nombra a Bagisto (barrido T22).

## Pendientes que no bloquean
1. **Aprobación de Filo** en su celular (único criterio abierto).
2. **LCP con fotos reales** de Hombre y ficha (la foto de prueba viajó con 3–5 KB; estimado con foto real 1,8–1,9 s).
3. **INP de campo** en Google Search Console al publicar.
4. **Decisión: búsqueda "tenis"** da 0 resultados (ningún nombre lo contiene; igual en Bagisto) → tratarla como "todo el catálogo" o agregar la palabra al importar.
5. **Lista de despliegue:** HTTPS + HTTP/2, `Cache-Control` de 1 año para `/themes/shop/ame/`, `APP_NAME="AMÉ SHOW ROOM"`, `MAIL_FROM_NAME`, correo de contacto real en Configuración › Correos (hoy "contact@example.com"), hostname del canal, WhatsApp de AMÉ en `AME_WHATSAPP`, enviar `/sitemap.xml` a Search Console.
   **Fotos de producto en el VPS** (2026-11-29; las fotos viven en `storage/app/public` del servidor, no en el PC de desarrollo):
   - **Disco de 40 GB o más** (fotos + base de datos + respaldos; ~1.150 fotos ≈ 0,2–1,2 GB según se reduzcan o no).
   - **Respaldos que incluyan `storage/app/public`** (ahí quedan las fotos que sube Filo; sin eso, se pierden si el VPS falla).
   - **PHP con `upload_max_filesize` y `post_max_size` ≈ 10M** (hoy 2M: una foto de celular de 3–8 MB no subiría).
   - Opcional y gratis: **Cloudflare** delante del dominio para que guarde copias de `/cache/*` y `/storage/*`. Si el disco pasa del 70 %, mover las fotos a **Cloudflare R2** (10 GB gratis).
6. **Datos de desarrollo de la validación** (revertir antes de importar datos reales): `tools/fotos_prueba_t24.php revertir` y `tools/inicio_demo_t22.php revertir`.

---

## Anexo · RF-13 · Lighthouse móvil en entorno D13 (T21, 2026-11-28)
**Entorno:** sitio Herd `http://ame-medicion.test` (nginx con gzip), `APP_ENV=production`, `APP_DEBUG=false`, `php artisan optimize`, caché de páginas limpia y calentada con una visita. Lighthouse 12.8.2, móvil (Moto G Power simulado, 4G lenta), **3 corridas por página, se reporta la mediana**. Script: `%TEMP%\ame-d13-full.ps1` (respalda y restaura `.env`); lector: `%TEMP%\ame-lh-leer.ps1`.

| Página | Rend. (3 corridas) | Acces. | B. prác. | SEO | FCP | LCP | CLS | TBT | Peso | Servidor |
|---|---|---|---|---|---|---|---|---|---|---|
| Inicio `/` | **100** (100/100/100) | **100** | 79 | **100** | 1,1 s | **1,6 s** | **0** | 40 ms | 84 KB | 406 ms |
| Hombre `/hombre` | **99** (91/99/100) | **100** | 79 | **100** | 1,1 s | **1,6 s** | **0** | 100 ms | 85 KB | 236 ms |
| Ficha `/nike-air-force-1-blanco-hombre` | **100** (100/100/100) | **100** | 79 | **100** | 1,1 s | **1,5 s** | **0** | 60 ms | 84 KB | 379 ms |

**Meta RF-13:** rendimiento, accesibilidad y SEO ≥ 90 · LCP < 2,5 s · CLS < 0,1 → **cumplida en las 3 páginas.**

### Frente a la línea base (T03, mismo entorno)
| Página | Rend. | Acces. | SEO | LCP | CLS | TBT | Peso |
|---|---|---|---|---|---|---|---|
| Inicio | 86 → **100** | 96 → **100** | 92 → **100** | 2,8 → **1,6 s** | 0 → 0 | 320 → **40 ms** | 211 → **84 KB** |
| Hombre | 44 → **99** | 96 → **100** | 92 → **100** | 4,0 → **1,6 s** | 0,385 → **0** | 760 → **100 ms** | 251 → **85 KB** |
| Ficha | 72 → **100** | 96 → **100** | 92 → **100** | 3,2 → **1,5 s** | 0,001 → **0** | 790 → **60 ms** | 254 → **84 KB** |

**Por qué mejoró:** sin Vue en las páginas propias (D2: el TBT baja de 760–790 ms a ≤ 100 ms), tarjetas pintadas en el servidor (el CLS de Hombre pasa de 0,385 a 0), CSS crítico en línea + un solo `ame.css` de 3 KB (D3), letras propias woff2 (D4) e imagen LCP con `fetchpriority="high"`. Cada página pide **9 recursos**.

### Lo que queda en rojo y por qué no es del código
- **Buenas prácticas 79** = `is-on-https` y `redirects-http`: el sitio de medición no tiene SSL. En producción con HTTPS sube. Mismo motivo para `uses-http2` / `modern-http-insight`.
- **`uses-long-cache-ttl` (7 recursos sin caché, ~75 KB):** nginx de Herd no envía cabeceras de caché. Los archivos del tema llevan `?v=<hash>`, así que en producción se pueden cachear **1 año** (`Cache-Control: public, max-age=31536000, immutable` para `/themes/shop/ame/`). No cambia la primera visita (lo que mide Lighthouse); acelera las siguientes. → **lista de despliegue**.

### Mejoras posibles (no necesarias para la meta)
- **`ame.css` bloquea el pintado ~160–190 ms.** Ya hay CSS crítico en línea; cargarlo diferido arriesga saltos (CLS). Se deja.
- **Logo del pie (`logo-ame-560.webp`, 16,7 KB):** en páginas cortas entra en pantalla y se descarga aunque es `lazy`; se muestra más pequeño que 560 px (Lighthouse estima 15 KB de ahorro). Si hiciera falta: una versión de pie más chica.

### Repetición con foto (T24, 2026-11-29)
Mismo entorno y método. Productos: Jordan Retro 1 (Hombre) y Adidas Gazelle 2026 Rojo Verde (Mujer) con foto de prueba generada (1200 px, ~160 KB en JPG).

| Página | Rend. (3 corridas) | Acces. | SEO | LCP | CLS | TBT | Peso | Elemento LCP |
|---|---|---|---|---|---|---|---|---|
| Hombre `/hombre` | **100** (99/100/100) | 100 | 100 | **1,5 s** | 0 | 20 ms | 87 KB | foto de la tarjeta (350×360) |
| Mujer `/mujer` | **100** (100/100/100) | 100 | 100 | **1,5 s** | 0 | 0 ms | 88 KB | foto de la tarjeta (350×360) |
| Ficha `/jordan-retro-1-2026-dorado-negro-hombre` | **100** (100/100/100) | 100 | 100 | **1,6 s** | 0 | 0 ms | 89 KB | foto de la ficha (560×610) |

**Lectura:** la foto subida por el panel llega como WebP redimensionado (Bagisto: `cache/medium` 350 px y `cache/large` 560 px), con `fetchpriority="high"` y medidas fijas (CLS 0). ⚠️ La foto de prueba viajó con **3–5 KB** porque el redimensionado alisa el grano artificial; una foto real de un tenis pesaría ~30–60 KB. En 4G lenta simulada (~1,6 Mbps) eso agrega ~0,2–0,3 s al LCP → **estimado 1,8–1,9 s, dentro de la meta (< 2,5 s)**. Se confirma con las fotos de Filo.

### ⚠️ Límites de esta medición
1. **Sin fotos reales.** En Hombre y la ficha el elemento LCP es la **imagen de reemplazo AMÉ (SVG de 0,8 KB)**: los productos aún no tienen fotos. Una foto real pesa más y el LCP puede subir. → **Repetir la medición de Hombre y la ficha cuando Filo suba fotos** (Fase 6), con la misma URL de producto.
2. **INP no se mide en laboratorio.** El TBT (40–100 ms) es su indicador; lejos del riesgo. El INP real (< 200 ms) se confirma con los datos de campo de Google Search Console en producción.
3. Hombre tuvo una corrida de 91 (variación normal de Lighthouse en Windows con otras tareas abiertas); la mediana es 99.
