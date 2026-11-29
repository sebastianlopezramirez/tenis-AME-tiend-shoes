---
tipo: validacion
spec: "002"
estado: en curso
creado: 2026-11-28
---
# Validación — Spec 002 · Tema AMÉ

> El recorrido RF por RF se completa en la **Fase 6**. Aquí ya queda la medición de rendimiento de la T21 (RF-13).

## RF-13 · Lighthouse móvil en entorno D13 (T21, 2026-11-28)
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
