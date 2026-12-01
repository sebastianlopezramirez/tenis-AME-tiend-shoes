---
tipo: plan
spec: "003"
estado: aprobado
creado: 2026-11-30
aprobado: 2026-11-30
---
# Plan — Spec 003 · Panel de Filo

## Hallazgos en Bagisto 2.4.14 (leídos en `packages/Webkul`, sin modificarlo)
| # | Qué hace Bagisto | Consecuencia para el plan |
|---|---|---|
| H1 | Permisos: `Bouncer::hasPermission` deja pasar todo si el rol es `permission_type = all`; si es `custom`, busca la clave en `roles.permissions` (JSON). Sin permiso: el menú no lo muestra y la ruta responde **401** (`abort(401)`). | Basta con crear un rol `custom` con las 13 claves (RF-01). El rol de Sebastian (`all`) no se toca (RF-05). |
| H2 | El ajuste `general.design.admin_logo.logo_image` (no depende del canal) reemplaza el logo en la cabecera, el inicio de sesión, olvidé/restablecer contraseña, los correos del panel y la página de error. **Es una sola imagen**: el cambio a `dark-logo.svg` solo pasa cuando no hay logo configurado. | Un solo archivo de logo debe verse bien en modo claro y oscuro (D3, D4). |
| H3 | El modo oscuro pone la clase `dark` en `<html>` (cookie `dark_mode`). Las páginas de inicio de sesión no tienen modo oscuro. | El ajuste de modo oscuro es CSS con `html.dark` (D4). |
| H4 | El pie usa traducciones con `:bagisto` y `:webkul` (`components.layouts.powered-by.description`, `users.sessions.powered-by-description`, `users.forget-password.create.powered-by-description`, `users.reset-password.powered-by-description`; correos: `copy-right`). **No reciben el año.** | Traducción propia con el año calculado (D5). |
| H5 | "Ayuda y recursos" (`admin.help.index`) está en la barra lateral y en el menú del celular, marcado **"Always Visible"**: no depende de ningún permiso. | Ocultarlo solo a Filo con CSS y bloquear la ruta para roles que no son `all` (D6). |
| H6 | El menú de perfil muestra la imagen fija `cache/logo/bagisto.png` y "Versión : v2.4.14". | Se oculta solo para Filo (D6). |
| H7 | En el listado de productos, la columna de estado usa `catalog.products.index.datagrid.disable` = "Desactivar". | Traducción propia → "Inactivo" (D5). |
| H8 | Ganchos del panel: `bagisto.admin.layout.head.after` (panel) y `bagisto.admin.layout.head` (pantallas de inicio de sesión). | Por ahí se inyecta nuestro CSS, igual que en la tienda (D4, D6). |

## Decisiones
**D1 · Rol por migración (RF-01).** Migración `…_ame_operacion_role.php`: crea o actualiza (`updateOrCreate` por nombre) el rol **"Operación AMÉ"**, `permission_type = custom`, con las **13 claves** de la spec en una constante `AmePanel::PERMISOS` (única fuente: la usa la migración y la verifica el test). `down()` borra el rol solo si no tiene usuarios distintos del de Filo.
- *Por qué:* producción queda idéntica a desarrollo sin marcar casillas. *Cómo medirlo:* test que compara el JSON guardado con la constante (ni una clave más). *Si falla:* `migrate:rollback` + corregir la constante.

**D2 · Usuario de Filo sin clave conocida (RF-02).** La misma migración lee `config('ame.panel.filo_email')` (variable `AME_FILO_EMAIL`, nombre `AME_FILO_NOMBRE`, por defecto "Filo"). Si hay correo:
- No existe → crea el usuario activo con ese rol y clave `Hash::make(Str::random(64))`, que nadie conoce ni se guarda. Anota su id en `core_config` (`ame.panel.filo_admin_id`) para que `down()` borre **solo ese** usuario.
- Existe con rol `custom` → solo le asigna el rol, sin tocar la clave.
- Existe con rol **`all`** (p. ej. alguien puso el correo de Sebastian) → **no lo toca** y lo deja en el log. Nunca se degrada a un administrador.
- *Si falla* (el correo de restablecer no llega): es el correo del servidor (lista de despliegue), no del rol.

**D3 · Logo del panel (RF-06).** Nueva función `admin_logo()` en `tools/generar_recursos_marca.py` a partir de `logo-AME-tienda-shoes.png`:
1. Recorta al borde del dibujo (298×180) con un margen pequeño.
2. Vuelve transparente **solo el blanco conectado al borde** (relleno desde las esquinas). Así no se le abren huecos a la textura blanca de dentro de las letras.
3. Escala a 2× la altura que usa Bagisto (`h-10` = 40 px → 80 px de alto) y guarda PNG optimizado + favicon.

Migración `…_ame_admin_logo.php` (como la T25): copia a `storage/app/public/configuration/ame/` y llena `general.design.admin_logo.logo_image` y `favicon` **solo si están vacíos**; `down()` borra solo sus archivos.
- *Por qué el peso importa:* el logo carga en cada pantalla de Filo; meta ≤ 15 KB. *Cómo medirlo:* tamaño del archivo + captura a 40 px. *Si falla:* si "SHOW ROOM · Sneakers" no se lee a 40 px, se usa solo la palabra "AMÉ" en la cabecera (decisión con captura en mano).

**D4 · Modo oscuro sin segunda imagen (RF-06).** CSS propio inyectado en `bagisto.admin.layout.head.after`:
`html.dark img[src*="configuration/ame/"] { filter: invert(1) hue-rotate(180deg); }`
El negro pasa a blanco y el rojo vuelve a ser rojo (invertir y girar el color 180° conserva el tono).
- *Por qué:* no se toca la vista de Bagisto y no se descarga una segunda imagen. *Cómo medirlo:* captura en modo oscuro. *Si falla* (el rojo se ve raro) → plan B: fondo claro redondeado detrás del logo, solo en modo oscuro.

**D5 · Traducciones propias del panel (RF-07, RF-09, RF-10).** Archivo `src/Resources/lang/vendor/admin/es/app.php` (mismo mecanismo que la tienda, `vendor/shop`). Solo trae las claves que cambian; lo demás sigue de Bagisto:
- las 4 claves del pie + `copy-right` de los correos → `'Desarrollado por Sebastian Lopez Ramirez · © '.date('Y').' AMÉ SHOW ROOM · Derechos reservados'`. El archivo de traducción es PHP: `date('Y')` se calcula en cada petición, **así el año cambia solo** sin código extra;
- `catalog.products.index.datagrid.disable` → "Inactivo";
- lo que encuentre el barrido (T de RF-10).
- *Cómo medirlo:* test que pide cada pantalla en español y busca el texto exacto. *Si falla* (Filo tiene el panel en inglés) → se agrega `vendor/admin/en/app.php` con lo mismo.

**D6 · Lo que solo se oculta a Filo (RF-05, RF-08, RF-09).** El mismo gancho de D4, **solo cuando el rol no es `all`**, agrega CSS que oculta:
- el enlace a `admin/help` (barra lateral y menú del celular);
- la fila del menú de perfil con `bagisto.png` y la versión (`:has(> img[src*="logo/bagisto.png"])`).

Además, un *listener* de `RouteMatched` responde **401** en `admin.help.index` para roles que no son `all`, igual que hace Bagisto sin permiso. Para Sebastian no cambia nada.
- *Por qué no se borra el HTML:* habría que copiar vistas de 900 líneas de Bagisto que se romperían en cada actualización. *Cómo medirlo:* barrido en el navegador con el texto **visible** (`innerText`) + test de la ruta 401. *Si falla* (Bagisto cambia el HTML en una actualización) → el barrido automático lo detecta.

**D7 · Correo de restablecer contraseña (RF-09).** El correo usa el layout de correos del panel: el logo sale de D3 y el pie de D5. Test con `Notification::fake()` / render del correo → 0 "Bagisto"/"Webkul". Hallazgo esperado: el "contáctenos en :email" usa el correo de contacto (hoy `contact@example.com`), que ya está en pendientes con Filo.

**D8 · Pruebas (todas en la suite `Ame`).**
- `PanelRoleTest`: las claves del rol; usuario creado, existente `custom`, existente `all` intacto; migración dos veces sin duplicar; `down()` no borra a Sebastian.
- `PanelAccessTest`: con el usuario de Filo, 200 en panel, productos (listar, crear, editar), pedido y crear envío; **401** en cada ruta de RF-04 (configuración, usuarios, roles, canales, apariencia, categorías, atributos, familias, CMS, marketing, reportes, clientes, cancelar pedido, facturas, reembolsos) y en `admin/help`.
- `PanelBrandingTest`: logo y favicon configurados; pie exacto con el año actual en panel e inicio de sesión; "Inactivo"; CSS de D6 presente para Filo y ausente para Sebastian; menú de Sebastian con "Ayuda y recursos".
- Barrido en navegador (`playwright-core`, `%TEMP%\ame-shot\panel.js`): inicio de sesión → panel → productos → editar → pedidos → envíos → cerrar sesión, con el usuario de Filo; **texto visible, títulos, `alt` y `src` de imágenes** sin "Bagisto"/"Webkul"; capturas claro/oscuro × computador/celular (360 px) en `specs/003-panel-filo/capturas/`.
- Prueba de mutación: quitar el CSS de D6 o el listener → el test debe fallar.

## Archivos (todo en `packages/Ame/Theme`, 0 en `packages/Webkul`)
- `src/Support/AmePanel.php` (constante de permisos, nombre del rol)
- `src/Database/Migrations/2026_11_30_100001_ame_operacion_role.php` · `…100002_ame_admin_logo.php`
- `src/Listeners/AdminBranding.php` (ganchos de CSS + `RouteMatched`) · registro en `ThemeServiceProvider`
- `src/Resources/pages/admin/head.blade.php` · `src/Resources/assets/css/ame-admin.css`
- `src/Resources/lang/vendor/admin/es/app.php`
- `src/Resources/assets/images/logo-panel.png` (+ favicon) · `tools/generar_recursos_marca.py`
- `config/ame.php` (o el que ya exista): `panel.filo_email`, `panel.filo_nombre` · `.env.example`: `AME_FILO_EMAIL=`, `AME_FILO_NOMBRE="Filo"`
- Tests: `PanelRoleTest`, `PanelAccessTest`, `PanelBrandingTest`

**D9 · Árbol de categorías para el formulario de producto (T04, decisión de Sebastian).** `Http\Middleware\AmeBouncer` extiende el `Bouncer` de Bagisto (binding en el provider, Webkul sin tocar) y deja pasar `admin.catalog.categories.tree` y `.search` (solo lectura) a quien tenga `catalog.products.edit` o `.create`. Todo lo demás lo decide Bagisto.
- *Por qué:* sin el árbol, Bagisto borra las categorías del producto al guardar (`AbstractType::update` → `sync([])`). *Cómo medirlo:* `PanelAccessTest` (árbol 200 para Filo; pantalla/crear/guardar categorías 401; rol sin productos 401) + mutación + `tools/verificar_panel_filo.php`. *Si falla* (una actualización de Bagisto cambia `checkIfAuthorized`): la prueba lo detecta.

## Barrido de textos de Filo (T10, 2026-11-30)
Recorrido en navegador real como Filo (`%TEMP%\ame-shot\panel-textos.js`): panel, productos, editar producto, pedidos, un pedido, envíos y "Mi cuenta" → 7 pantallas 200, ~430 textos visibles (texto, `placeholder`, `title`, `aria-label`) leídos uno por uno.

| Texto que ve Filo | Dónde | Qué se hizo |
|---|---|---|
| "Order Items (1)" | Pedido | **Corregido** → "Artículos del pedido" (`lang/es.json`: Bagisto lo imprime como clave JSON `@lang('Order Items')` y no trae `es.json`) |
| ":qty Cantidad" | Editar producto › Variantes | **Corregido** → "Imagen del producto" (error del archivo es de Bagisto en `configurable.image-placeholder`; en inglés dice "Product Image") |
| "Desactivar" (estado) | Productos | **Corregido en la T06** → "Inactivo" |
| "Processing", "Pending"… | Pedido › Información, notificaciones, "Pedidos de hoy", envíos | **Backlog (decisión de Sebastian):** están escritos en inglés en el modelo `Order` de Bagisto (`$statusLabel`), no en una traducción; arreglarlo es reemplazar el modelo con Concord (`AmeOrder`) |
| "Cash On Delivery", "Money Transfer", "Free Shipping - Free Shipping" | Pedidos, pedido | **Otra spec:** son los nombres configurados de los métodos de pago y envío (también los ve el cliente) → specs de Wompi y de envío ("Envío por Interrapidísimo") |
| "Clear formatting", "Source code"… | Editar producto › Descripción | **Backlog:** botones del editor TinyMCE (librería externa con su propio paquete de idioma) |
| "Variant 5 10", "NIKE-AF1-H-PRUEBA…" | Panel, pedido | **No es texto del panel:** datos del producto de la Prueba 1 (se revierte antes de importar datos reales) |
| "Umbral de Stock", "Productos de upsell", "RMA", "Facturas Impagadas", "15:38:33 p. m." | Varias | Se entienden → **instructivo** de Filo |

**D9 en navegador real:** Filo abre el producto 10 (Adidas Adistar, categoría Hombre), el formulario carga 2 casillas con Hombre marcada, guarda → "Producto actualizado exitosamente" y en la base sigue en la categoría 2; 0 respuestas 401, 0 errores JS.

## Ajustes durante la implementación
- **T10:** `addJsonPath()` sobraba: en Laravel 12 `addPath()` ya sirve también los JSON de esa carpeta (la mutación que lo quitaba sobrevivía); se dejó solo `addPath()` con el comentario, y la prueba protege `es.json`.
- **T09 (D5, D7):** el correo de restablecer del panel no tiene pie "Desarrollado por Bagisto": su pie es `emails.thanks` ("Si necesitas ayuda, contáctanos en {correo del administrador}"). `footer.copy-right` no lo usa ninguna vista de Bagisto → se quitó de `lang/vendor/admin/es/app.php`. El correo de contacto que aparece es `emails.configure.email_settings.admin_email` (hoy `contact@example.com`), el mismo que recibe los avisos de pedidos: se define con Filo en el despliegue. En pruebas, `.env.testing` trae `APP_NAME=Bagisto` / `MAIL_FROM_NAME=Shop`: el remitente real se verifica en desarrollo.
- **T08 (D6):** el 401 de `admin.help.index` lo da `AmeBouncer` (`ALL_ROLE_ONLY_ROUTES`), no un listener de `RouteMatched`. Bagisto solo llama `checkIfAuthorized()` para roles que no son `all`, así que Sebastian conserva "Ayuda y recursos" por diseño, y los permisos del panel quedan en un solo lugar. El CSS que oculta es `ame-admin-filo.css`, en línea solo para esos roles.
- **T07 · caché de ajustes de Bagisto (importante para despliegues):** `config/repository.php` guarda en caché **7 días** las lecturas de `CoreConfigRepository`, `ChannelRepository`, `CurrencyRepository`, `LocaleRepository` y países; solo se limpian al guardar desde el panel. Una migración que escribe esas tablas con `DB::table` debe llamar `Webkul\Core\Helpers\CacheGeneration::bump(<Repositorio>::class)` (lo hace `…100003_ame_admin_logo`). Las migraciones de la Spec 002 (tema y logo del canal, moneda COP, login social) no lo hacen: en una instalación nueva no importa (caché vacía), pero **en la lista de despliegue va `php artisan cache:clear` después de `migrate`**.
- **T07 (D3, decisión de Sebastian):** logo de la cabecera **sin "Sneakers"** (ilegible a 40 px). El generador corta después de la 3.ª de las 4 franjas del dibujo (tilde · AMÉ · SHOW ROOM · Sneakers) y se detiene si la fuente cambia. 151×80, 3,4 KB.
- **T07:** `tools/clave_filo_dev.php` (solo `local`) se adelantó de la T10 para entrar como Filo con el navegador; la T12 la deja sin clave conocida (`quitar`).
- **T05 (D3):** de "transparente solo el blanco conectado al borde" a **"todo el blanco transparente"**. Con la primera regla, el interior de la "A" (y de la "O" y la "R") quedaba blanco opaco: en modo oscuro, el filtro lo convierte en un triángulo negro. La textura transparente no cambia nada visible: en claro se ve el blanco de la cabecera, y en oscuro el gris #111827 en lugar del negro (#000) que daría el blanco invertido. Además el logo pesa 2,9 KB (meta ≤ 15 KB).
- **T04:** en Pest, después de peticiones a la tienda en el mismo proceso, algunas pantallas del panel responden 404 por `ViteException` (Vite queda con el manifiesto de la tienda). **Solo en pruebas:** con una aplicación por petición, como en producción, todo da 200. Por eso las pantallas de Filo se prueban en Pest como "ni 401 ni 500" y el 200 real con `tools/verificar_panel_filo.php` (solo `APP_ENV=local`).
- **T04:** la ruta libre `admin.settings.users.destroy` es "eliminar mi propia cuenta" con clave: Filo podría borrarse a sí mismo (no a otros) → instructivo; se recupera con `php artisan ame:usuario-filo`.
- **T04:** el buscador del encabezado tiene una pestaña de categorías (`categories.search`) → cubierta por D9.
- **T01:** la configuración va en `ame-theme.panel.filo_email` / `filo_nombre` (el paquete ya tenía `config/ame-theme`), no en un `ame.panel` nuevo.
- **T03:** D2 cambia de "la misma migración" a `Support\FiloAccount` + migración `…100002_ame_filo_user.php` + comando `ame:usuario-filo`. Motivo: una migración corre una sola vez; si `AME_FILO_EMAIL` llega después del despliegue, el usuario se crea con el comando, con las mismas reglas. La migración del logo pasa a `…100003`.
- **T01:** `.env.example` tenía el comentario de WhatsApp dañado (5 "�") desde la T22 de la Spec 002 → reparado. Lección: editar archivos con tildes desde PowerShell puede perderlas; se revisa con `ame-codificacion.py` / `ame-fffd.py` (en `%TEMP%`).

## Riesgos
- **El logo completo a 40 px** puede verse diminuto → captura antes de cerrar la tarea; plan B en D3.
- **`:has()`** lo soportan Chrome, Edge, Safari y Firefox desde 2023; si Filo usa un navegador viejo, solo vería la fila de la versión (sin enlace útil).
- **Filo puede ver el HTML oculto** con las herramientas del navegador: es aceptable (no es seguridad; la seguridad es el 401 de D1/D6).
- **El barrido de RF-10 puede encontrar muchos textos** → se corrigen los que Filo ve en su recorrido; el resto va al backlog.

## Fuera del plan
Todo lo que la spec deja fuera de alcance (POS, cupones, pedido manual, permisos por campo, traducir todo el panel).
