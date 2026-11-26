---
tipo: plan
spec: "001"
estado: aprobado
creado: 2026-11-25
aprobado: 2026-11-25
---
# Plan — Spec 001 · Importador de Vendty

## Resumen
Un comando de consola en un paquete propio (`packages/Ame/VendtyImport`) lee el Excel de Vendty con `maatwebsite/excel` (ya instalado por Bagisto), limpia y agrupa las filas, y crea los productos con los repositorios internos de Bagisto, los mismos que usa el panel. No se edita ningún archivo de `packages/Webkul` ni de `vendor` (principio 3). No se agregan dependencias.

## Decisiones
| # | Decisión | Por qué | RF |
|---|---|---|---|
| D1 | Paquete `Ame\VendtyImport` en `packages/Ame/VendtyImport`, registrado en `composer.json` (psr-4) y en `bootstrap/providers.php` | Código propio separado del núcleo; se actualiza Bagisto sin perder nada | — |
| D2 | Comando `php artisan ame:importar-vendty {archivo} --fuente={codigo} [--vista-previa]` | Lo corre Sebastian una vez por local; la fuente se elige explícitamente | RF-02, RF-05 |
| D3 | Lectura con `maatwebsite/excel` por encabezados; si falta una columna requerida, se detiene sin escribir nada. La columna `Precio Compra` se descarta al leer | Evita importar un archivo equivocado; el costo nunca entra a la base | RF-01, caso límite |
| D4 | Clase `VendtyRowParser` (pura, sin base de datos): parte `Producto` por `/`, limpia espacios, talla `8,5 HOMBRE` → `8.5`, género, color en texto | Se prueba con tests unitarios rápidos, sin base de datos | RF-01, RF-06, RF-07 |
| D5 | Diccionario de correcciones en `config/ame-vendty.php` (marcas y colores) | Una corrección nueva se agrega sin tocar código | RF-06 |
| D6 | Agrupación por `modelo + color + género`; SKU del padre y `url_key` = slug del nombre (ej. `nike-af1-clasico-2026-blanco-completo-hombre`) | Una página por producto real; URL legible para Google | RF-09, RF-12 |
| D7 | Creación: `ProductRepository::create` (tipo `configurable`, familia `default`, `super_attributes` = solo las tallas presentes) y luego `update` con nombre, precio, `status = 0`, marca, género, color, categorías. A cada variante se le pone SKU = `Codigo` de Vendty y el inventario en la fuente elegida | Mismo camino que el panel → los datos quedan iguales que si Filo los creara a mano | RF-03, RF-09 |
| D8 | Todo el archivo se escribe en **una transacción**: si algo inesperado falla, se revierte completo | Nunca queda una importación a medias | RF-04 |
| D9 | Tabla nueva `ame_vendty_imports` (fuente única, nombre de archivo, hash, filas, unidades, fecha), con migración del paquete | Registra qué local ya se importó y bloquea repetir | RF-04 |
| D10 | Si el `Codigo` ya existe (vino del otro local): solo se cargan unidades en la fuente elegida y se actualiza el precio (repositorios de inventario y de valores, sin el `update` completo); nunca nombre ni estado. Si el producto existe pero la talla es nueva: se crea **solo la variante** (mismas piezas que `Configurable::createVariant`: producto simple con `parent_id`, valores, inventario, canal), sin llamar al `update` del padre, que reescribe booleanos, categorías y relacionados | Segundo Excel sin duplicar ni pisar correcciones de Filo | RF-04b |
| D11 | Opción de color o marca que no exista → se crea con `AttributeOptionRepository` (nombre interno + etiqueta `es`) y va al reporte como "nueva" | Los filtros quedan completos y Sebastian sabe qué revisar (muestra de color) | RF-08, RF-11 |
| D12 | Categorías por `slug` (`hombre`, `mujer`); si no existen, el comando se detiene antes de escribir. UNISEX → las dos | Condición previa verificada por el propio comando | RF-10 |
| D13 | Peso: migración del paquete que pone `is_required = 0` al atributo `weight` (con `down()` que lo revierte). El importador no envía peso. **Hallazgo T10:** Bagisto crea las variantes con peso 0 y su formulario exige `variants.*.weight` por código; el 0 cumple esa regla, así que el padre queda sin peso y las variantes en 0 sin que nadie lo escriba. **Hallazgo T17 (prueba de mutación):** Bagisto ya salta `weight` en el padre de un configurable (`Configurable::$skipAttributes`), así que los productos importados funcionan **con o sin** esta migración; D13 solo cambia algo para productos **simples** creados a mano | Cambio de **configuración** desde `packages/Ame`, sin editar archivos del núcleo; reversible | RF-13 |
| D14 | Reporte CSV en `storage/app/ame/reportes/AAAAMMDD-HHMM-{fuente}.csv` (fila, código, motivo) + resumen en consola + log `storage/logs/importador-vendty.log` | Diagnóstico bajo demanda: todo se reconstruye leyendo el archivo (principio 8) | RF-05, RF-07 |
| D15 | Vista previa = el mismo cálculo de D3–D12, pero sin escribir en la base | Lo que muestra la vista previa es exactamente lo que se importará | RF-05 |

## Pruebas (principio 4)
- Suite `Ame` en `phpunit.xml` → `packages/Ame/*/tests`.
- **Base de pruebas separada** `prueba_bagisto_test` (vía `.env.testing`), instalada una vez con Bagisto, para no tocar la base de desarrollo.
- Excel de prueba pequeño (`tests/fixtures/vendty-mini.xlsx`, ~15 filas) con un caso de cada tipo: talla con coma, marca mal escrita, sin marca, código repetido, UNISEX, color nuevo, ROPA, unidades 0, mismo modelo en hombre y mujer.
- **Unitarios** (parser y diccionario): RF-01, RF-06, RF-07, RF-08, RF-12.
- **Feature** (comando contra la base de pruebas): vista previa no escribe (RF-05) · crea productos inactivos con precio y SKU de Vendty (RF-03, RF-09) · categorías (RF-10) · opciones nuevas (RF-08, RF-11) · segunda importación a la misma fuente rechazada (RF-04) · segundo local suma stock y actualiza precio sin tocar nombre ni estado (RF-04b) · ningún precio de compra en la base · producto sin peso se guarda desde el panel, entra al carrito, genera pedido y despacho (RF-13).
- Lint: `pint --test packages/Ame`.

## Trazabilidad RF → decisión → prueba
| RF | Decisión | Prueba |
|---|---|---|
| RF-01 | D3, D4 | unitario parser |
| RF-02 | D2 | feature fuente |
| RF-03 | D7 | feature inactivo + precio |
| RF-04 | D8, D9 | feature segunda importación |
| RF-04b | D10 | feature segundo local |
| RF-05 | D14, D15 | feature vista previa |
| RF-06 | D4, D5 | unitario diccionario |
| RF-07 | D4, D14 | unitario + reporte |
| RF-08 | D11 | feature color nuevo |
| RF-09 | D6, D7 | feature estructura |
| RF-10 | D12 | feature categorías |
| RF-11 | D11 | feature marca nueva |
| RF-12 | D6 | unitario nombre/slug |
| RF-13 | D13 | feature panel + carrito + despacho |

## Rendimiento y SEO
- Volumen: ~572 filas → ~231 productos. Crear un producto en Bagisto dispara indexadores (precio, inventario, flat). Se estima de 1 a 5 minutos; en consola no hay límite de 30 s.
- **Cómo medirlo:** el comando imprime la duración total y por cada 50 productos.
- **Si falla o va lento:** procesar por lotes de 50 dentro de la misma transacción y, al final, `php artisan indexer:index` para reconstruir los índices.
- SEO: productos inactivos → Google no indexa páginas sin foto ni descripción. `url_key` limpia desde el nombre. Al activarlos Filo, ya tienen título y URL correctos.

## Riesgos
| Riesgo | Plan B |
|---|---|
| `ProductRepository::create` genera las variantes con SKU propio | Actualizar el SKU de cada variante justo después (D7); test lo verifica |
| Quitar la obligación del peso rompe algún cálculo (carrito, envío) | El test de RF-13 lo detecta; si falla, se vuelve a peso oculto = 1 (revertir D13) |
| Una actualización de Bagisto vuelve a marcar el peso como obligatorio | Volver a correr la migración del paquete; queda anotado en AGENTS.md |
| Indexadores lentos con 231 productos | Lotes + `indexer:index` al final |
| Talla US 5 mujer sin etiqueta CO | Condición previa: se crea la opción con la etiqueta que confirme Filo |

## Orden de construcción (detalle en `tasks.md`, Fase 4)
1. Base de pruebas + suite `Ame` + paquete vacío registrado.
2. Parser y diccionario (unitarios).
3. Migraciones (`ame_vendty_imports`, peso no obligatorio).
4. Comando: vista previa → importación → segundo local → reporte.
5. Prueba real con el Excel de SHOW ROOM en la base de desarrollo (con respaldo previo de la base).
