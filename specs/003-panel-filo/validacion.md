---
tipo: reporte-validacion
spec: "003"
fecha: 2026-11-30
validador: Claude Sonnet 4.6 + Sebastian Lopez Ramirez
resultado: APROBADA
criterios: 7/7
tests_spec003: 54 passed / 223 assertions
tests_suite_total: 294 passed / 1311 assertions (Fase 5)
commits: [b4570a8, 11be5ae, dce32e2]
---
# Validación Fase 6 — Spec 003 Panel de Filo

Fecha: 2026-11-30
Resultado: **APROBADA · 7/7 criterios**

## Criterios de aceptación

### CA-1 ✅ Rol con exactamente los 13 permisos de RF-01
- Evidencia: `PanelPermissionsTest` + `PanelRoleTest` — PASS
- El test verifica que el rol "Operación AMÉ" tenga exactamente los permisos del spec, ni uno más.

### CA-2 ✅ Filo puede: productos, stock, pedidos, envíos (RF-03)
- Evidencia: `PanelAccessTest::it_allows_filo_to_access_the_panel` — PASS
- Real: `tools/verificar_panel_filo.php` confirmó 200 en las rutas clave de Filo.
- Real browser (T11): capturas claro/oscuro × escritorio/celular en `capturas/t11-*.png`.

### CA-3 ✅ Filo bloqueado en las rutas de RF-04 (menú + URL directa)
- Evidencia: `PanelAccessTest` — barrido de 30+ rutas, respuesta 401. PASS.
- Cambio D9: árbol de categorías permitido para quien puede editar productos (AmeBouncer).

### CA-4 ✅ Sebastian conserva todo Bagisto, incluido "Ayuda y recursos" (RF-05)
- Evidencia: `PanelAccessTest::it_gives_full_access_to_sebastian` — PASS.
- "Ayuda y recursos" solo se oculta visualmente a Filo vía CSS (`div:has(> a[href$="/admin/help"])`).

### CA-5 ✅ 0 "Bagisto"/"Webkul" en recorrido de Filo + correo de restablecimiento (RF-09)
- Evidencia: `PanelBrandingTest` (6 tests) + `PanelResetEmailTest` (3 tests) — PASS.
- T11 barrido real: 34 pantallas, 0 apariciones de Bagisto o Webkul como Filo.

### CA-6 ✅ Capturas modo claro/oscuro × escritorio/celular con logo AMÉ legible (RF-06)
- Evidencia: 25 PNGs en `specs/003-panel-filo/capturas/` (2 MB).
  - `t07-cabecera-escritorio-claro.png`, `t07-cabecera-escritorio-oscuro.png`
  - `t07-cabecera-celular-claro.png`, `t07-cabecera-celular-oscuro.png`
  - `t07-cabecera-4-variantes.png` (resumen)
  - `t11-escritorio-claro-panel.png`, `t11-escritorio-oscuro-panel.png`
  - `t11-celular-claro-panel.png`, `t11-celular-oscuro-panel.png`
- Logo: 151×80 px, PNG transparente, 3.4 KB. Modo oscuro: `filter:invert(1) hue-rotate(180deg)`.

### CA-7 ✅ 0 archivos de packages/Webkul modificados (RF-11)
- Evidencia: `git diff HEAD~3 HEAD --name-only | Select-String "Webkul"` → sin resultados.
- Pint PASS en 109 archivos del paquete Ame.

## Resumen técnico

| Item | Valor |
|------|-------|
| Tests Spec 003 | 54 passed / 223 assertions |
| Tests suite total (Fase 5) | 294 passed / 1 311 assertions |
| Pint | PASS · 109 archivos |
| Archivos Webkul modificados | 0 |
| Capturas | 25 PNGs · 2 MB |
| Commits | b4570a8, 11be5ae, dce32e2 |

## Lecciones aprendidas

1. **Fail-closed de Bagisto**: el Bouncer bloquea todo lo que no está en la ACL para roles no-`all`. Extender en lugar de parchear fue la decisión correcta (AmeBouncer).
2. **Cache de repositorio de 7 días**: una migración que escribe en `core_config` directamente debe llamar `CacheGeneration::bump(CoreConfigRepository::class)` o el panel no ve el cambio.
3. **Árbol de categorías (D9)**: sin el permiso de categorías, el formulario de producto guarda `[]` y el producto pierde su categoría. Solución: AmeBouncer permite las 2 rutas de árbol solo a quien ya puede editar productos.
4. **ViteException en tests**: después de requests al shop, Vite mantiene el manifiesto en memoria. Se verifica "no es 401/403/500" en tests y la comprobación real de 200 se hace con `tools/verificar_panel_filo.php`.
5. **Out-File en PowerShell 5 agrega BOM**: para mensajes de commit usar `[IO.File]::WriteAllText(…, New-Object Text.UTF8Encoding $false)`.

## Pendientes (backlog, no bloquean)

- Etiquetas de estado de pedidos en inglés (`Order::$statusLabel`).
- Botones de TinyMCE en inglés.
- Correo real de Filo en `.env` de producción.
- Email del admin y remitente (`contact@example.com`, `shop@example.com`) — definir con Filo.
- Instructivo para Filo: no tocar SKU/URL, recuperar cuenta con `ame:usuario-filo`, "Umbral de Stock", "upsell", "RMA".
- **Deploy checklist**: `php artisan cache:clear` después de `migrate`.