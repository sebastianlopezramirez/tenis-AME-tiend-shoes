---
tipo: validacion
spec: "001"
estado: aprobada con pendiente
creado: 2026-11-26
---
# Validación — Spec 001 · Importador de Vendty

Recorrido RF por RF con evidencia. Fuentes: suite `Ame` (85 tests, 245 assertions, contra `prueba_bagisto_test`), importación real en desarrollo del 2026-11-26 (Excel de septiembre, hash `120f30bf…`) y verificación en la tienda.

## Requisitos
| RF | Qué exige | Evidencia | ✔ |
|---|---|---|---|
| RF-01 | Solo TENIS con unidades > 0; el resto se ignora sin error | `VendtyRowParserTest` (14 de 17 del mini pasan el filtro); real: 10.946 ignoradas, 572 candidatas | ✅ |
| RF-02 | Se elige la fuente; unidades solo en esa fuente | `CommandValidationTest` (sin `--fuente` / fuente inexistente → exit 1); real: 1.410 en AME-SHOW-ROOM, 0 en OUTLET | ✅ |
| RF-03 | Precio de Vendty; productos inactivos | `CatalogImporterTest` (precio por fila, `status = 0`); real: 0 de 229 activos en `product_flat` | ✅ |
| RF-04 | Una sola vez por fuente; 2º intento sin cambios | `ImportCommandTest` (2º intento exit 1, base igual) + índice `unique` (`ImportsTableTest`); real: 1 registro con hash | ✅ |
| RF-04b | 2º local: suma stock, precio nuevo, no toca nombre/estado; talla nueva → variante | `SecondSourceTest` (4 tests). Real: **pendiente T23** (falta el Excel del OUTLET) | ⏳ |
| RF-05 | Vista previa sin guardar nada | `PreviewTest` (7 tablas sin cambios); real: base 7/29/0 antes y después | ✅ |
| RF-06 | Diccionario de marcas/colores; mayúsculas y tildes | `DictionaryTest`; real: 0 opciones NKE/REEBOOK/OFF/LV | ✅ |
| RF-07 | Rechazos con fila, código y motivo; el resto sí entra | `ImportAnalyzerTest`, `PreviewTest` (CSV); real: 2 lotes "Sin talla" en el reporte | ✅ |
| RF-08 | Color = primera palabra que coincida; si no, color nuevo | `ColorAndNameTest`, `OptionCreatorTest`; real: cage→beige, Dorado/Vinotinto asignados | ✅ |
| RF-09 | Modelo + color + género; variante por talla; SKU = código | `CatalogImporterTest`; real: 229 padres, 570 variantes, 0 SKU duplicados | ✅ |
| RF-10 | Hombre/Mujer por género; UNISEX en las dos + opción UNISEX | `CatalogImporterTest`; real: 131 Hombre, 98 Mujer (los únicos UNISEX eran lotes rechazados) | ✅ |
| RF-11 | Marcas nuevas se crean y se reportan | `OptionCreatorTest`, `CatalogImporterTest`; real: 6 marcas creadas (ALO, GOLDEN GOOSE, LOUIS VUITTON, OFF WHITE, SKECHERS, VALENTINO) | ✅ |
| RF-12 | Nombre `Modelo Color – Género`; códigos en mayúsculas | `ColorAndNameTest` (6 casos); real: 229 nombres únicos | ✅ |
| RF-13 | Sin peso; guardar, vender y despachar sin error | `NoWeightEndToEndTest` (panel → carrito → pedido → despacho) + prueba de mutación | ✅ |

## Criterios de aceptación de la spec
| Criterio | Evidencia | ✔ |
|---|---|---|
| Vista previa con las variantes candidatas y la lista de rechazadas | Real: 570 variantes, 2 rechazadas con motivo (CSV `20261126-0840-default.csv`) | ✅ |
| Unidades por fuente en Bagisto = unidades aceptadas del Excel | Real: 1.410 = 1.410 en AME-SHOW-ROOM | ✅ |
| Ningún producto importado aparece en la tienda hasta activarlo | Real: 0 de 229 activos | ✅ |
| Una segunda importación a la misma fuente se rechaza sin cambios | `ImportCommandTest` | ✅ |
| Ningún precio de compra queda guardado | `CatalogImporterTest` (55.000 ausente); real: 0 valores de costo | ✅ |
| Los filtros de marca y color no muestran variantes mal escritas | Real: 0 opciones NKE/REEBOOK/OFF/LV · tienda (API `/api/products`, Jordan Retro 1 activado por Sebastian): Hombre ✓, Dorado ✓ / Negro ✗, NIKE ✓ / ADIDAS ✗, talla 9.5 ✓ / 7 ✗, Mujer vacío — todos correctos | ✅ |
| Producto sin peso: se edita, se guarda, se compra y se despacha | `NoWeightEndToEndTest` | ✅ |

## Calidad (constitución)
- Principio 3: 0 archivos de `packages/Webkul` modificados (T19).
- Principio 4: suite `Ame` 85 ✅ · Pint PASS; fallos de Bagisto = línea base de `AGENTS.md`.
- Principio 8: log propio `storage/logs/importador-vendty.log` + reporte CSV por importación.

## Hallazgos de la validación
- **Compra de invitado** venía apagada → Fase 7: RF-03 la activa; importador corregido (test en rojo → verde) y los 229 de desarrollo ajustados una sola vez (anotado en el log).
- Guardar un formulario del panel abierto **antes** de un ajuste lo revierte (pasó con el ID 143) → regla para el instructivo de Filo: recargar antes de editar.
- El color en el padre **sí** alimenta el filtro de la tienda (duda abierta en la T14, cerrada).
- La etiqueta "Desactivar" del panel es una mala traducción de "Inactivo" → backlog de marca blanca.

## Pendiente para cerrar
- [x] Filtros en la tienda con un producto activado ✅ 2026-11-26.
- [ ] T23 · Importación del OUTLET cuando Filo envíe el Excel (valida RF-04b con datos reales).
- [ ] Repetir T21–T22 con el Excel de Vendty actualizado (restaurar respaldo T20) antes de producción.

## Veredicto (2026-11-26)
**APROBADA CON PENDIENTE.** 13 de 14 RF y 7 de 7 criterios de aceptación validados con evidencia. RF-04b está probado por tests (`SecondSourceTest`), pero falta confirmarlo con el Excel real del OUTLET (T23). Cuando se haga la T23 → veredicto **APROBADA** y spec en `estado: validada`.
