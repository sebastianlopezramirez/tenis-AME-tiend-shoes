# AGENTS.md - AMÉ SHOW ROOM Sneakers

## Metodología
- Manual SDD (solo lectura): `D:\obsidian\obsidian-central\SDD\Metodologia\SDD-PROYECTO-NUEVO.md`
- Proyecto en SDD desde: 2026-09-28 · Perfil de stack: 1 (adaptado a Bagisto 2.4)
- Respuestas siempre en 4 pasos: ENTENDER → PENSAR → ESCRIBIR → VERIFICAR. En español.

## Memoria de sesiones (Obsidian)
- Vault: `D:\obsidian\obsidian-central` · carpeta `Tienda-Tenis` (leer y escribir solo ahí; `SDD/` es solo lectura).
- **Al iniciar sesión:** lee solo `01_Ultima-Sesion.md` y la sección "Ahora" de `02_Pendientes.md`.
- **Al cerrar ("Actualiza el Obsidian"):** sigue los 7 pasos del protocolo de cierre del manual. No cambies la estructura del vault.
- Puente: `Tienda-Tenis/08_Repo/specs` y `/docs` son *junctions* a este repo. Vista general: `SDD-dashboard`.
- Frontmatter obligatorio en cada `spec.md` (`tipo: spec`, `spec`, `nombre`, `objetivo`, `fase`, `fase_nombre`, `estado`, `etapa`, `entrega`, `rf`) y en `plan.md`/`tasks.md`/`validacion.md` (`tipo`, `spec`, `estado`).

## Proyecto
Tienda en línea de tenis para Filo (AMÉ SHOW ROOM, 2 locales en Envigado) con inventario único, pagos Wompi y venta en almacén (POS).
Base: Laravel 12 + Bagisto 2.4.14 + MySQL 8.4 (PHP 8.3 con Herd). Código propio en `packages/Ame/`; tema AMÉ en Blade + CSS nativo + JS vanilla, checkout Vue de Bagisto reutilizado.
App en `bagisto-prueba/prueba-bagisto` · Brief: `docs/brief.md` · Constitución: `docs/constitution.md`.

## Comandos (ejecutar dentro de `bagisto-prueba/prueba-bagisto`)
- Ejecutar: `php artisan serve --no-reload` → http://localhost:8000 (nunca 127.0.0.1)
- Lint: `php vendor\bin\pint --test packages\Ame`
- Tema AMÉ (CSS/JS/imágenes, sin compilación): editar en `packages/Ame/Theme/src/Resources/assets/` y publicar con `php artisan vendor:publish --tag=ame-theme-assets --force` (copia a `public/themes/shop/ame/`; la URL lleva `?v=<hash>`)
- Bagisto guarda páginas completas en caché para visitantes sin sesión: después de cambiar vistas del tema, `php artisan responsecache:clear`. Datos personales en páginas propias (p. ej. contador del carrito) solo mediante un *replacer* (`Ame\Theme\Support\CartCountReplacer`). La clave de caché de Bagisto ignora el `?…`: todo parámetro que cambie el HTML de un listado va en `AmeCacheProfile::LISTING_PARAMS`.
- Logo, favicon y fuentes: `python tools/generar_recursos_marca.py` dentro de `packages/Ame/Theme` (Pillow; fuente del logo en `tools/fuentes/`), luego publicar
- Tests propios: `php artisan test --testsuite=Ame` (corre contra `prueba_bagisto_test` vía `.env.testing`; nunca contra la base de desarrollo).
- Línea base de fallos **conocidos** de Bagisto (no se tocan):
  - Core Unit Test = 111 ✅ / 2 ❌ — CoreTest formato de precio (COP + locale es). 2026-11-24.
  - Admin Catalog Products = 95 ✅ / 4 ❌ (2026-11-26):
    - 2 × `SimpleTest` "validation error for weight" → **por diseño (D13)**: el peso dejó de ser obligatorio.
    - 2 × `ProductFlatDerivedColumnsTest` "category null" → **ya estaban** (siguen fallando sin nuestras migraciones).
  - **Revisión T22 (2026-11-29, Spec 002 aplicada):**
    - Core Unit = 111 ✓ / 2 ✗ → **los mismos 2** (el cambio a COP de la T09 no agregó fallos).
    - FPC Unit = 24 ✓. FPC Feature = 82 ✓ / 5 ✗: 1 **por diseño** (`FullPageCacheConfigurationTest` espera su perfil; usamos `AmeCacheProfile`, que lo extiende) + 4 `Category/ProductCacheInvalidationTest` que **fallan igual sin el tema** (entorno de pruebas de Bagisto). En la tienda real guardar un producto **sí** borra de la caché su categoría, el inicio y la ficha (probado en desarrollo).
    - Shop Feature = 670 ✓ / 29 ✗: 10 fallan en Bagisto limpio (sin tema ni migraciones AMÉ: direcciones con `\n`, impuestos del carrito, pedidos, comparar, RMA); 4 `CheckoutTest` **por diseño** (esperan 8 métodos de pago con PayPal Smart Button; está apagado, T19); el resto **por diseño** porque prueban vistas de Bagisto que el tema reemplaza (`HomePageTest`, `HeaderCategoriesTest`, `FooterCopyrightTest`, `MiniCartTest`, `ChannelVisibilityTest`, `ProductImageTemplateTest`); 2 `CartTest` con `QueryException` solo en la corrida completa (pasan solos: intermitentes).
    - Cómo se separó: proveedor `Ame\Theme` apagado en `bootstrap/providers.php` + `down()` de las 4 migraciones del tema **solo en `prueba_bagisto_test`**, correr, y restaurar.
  - Un fallo que no esté en esta lista es nuevo: investigarlo antes de seguir.

## Estilo y convenciones
- Código, clases y nombres en inglés; textos al cliente, docs y commits en español.
- Códigos Bagisto: empiezan con letra, solo letras, números y `_`.
- Tallas: código US, etiqueta CO. Precios COP sin decimales. Zona America/Bogota.

## Reglas
- Lee `docs/constitution.md` y la spec activa antes de tocar código.
- Sigue `SDD-PROYECTO-NUEVO.md`: una tarea cada vez, tests primero, y PARA.
- No añadas dependencias ni cambies el esquema de datos sin actualizar antes spec y plan.
- No modifiques archivos de `specs/` salvo petición explícita.
- Nunca edites `vendor/` ni `packages/Webkul/`. Conserva el `LICENSE` de Bagisto.

## Al terminar cualquier tarea
- Ejecuta los tests y el lint de arriba y confirma que todo pasa. Marca la tarea en `tasks.md`.
