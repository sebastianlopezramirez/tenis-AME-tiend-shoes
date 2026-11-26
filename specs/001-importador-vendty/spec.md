---
tipo: spec
spec: "001"
nombre: Importador de Vendty
objetivo: Cargar una sola vez el inventario real de tenis con stock desde los Excel de Vendty, por local, sin datos sucios
fase: 6
fase_nombre: Validación
estado: aprobada con pendiente (T23)
aprobado: 2026-11-24
etapa: 1
entrega: Etapa 1 · tienda vendiendo
rf: [RF-01, RF-02, RF-03, RF-04, RF-04b, RF-05, RF-06, RF-07, RF-08, RF-09, RF-10, RF-11, RF-12, RF-13]
creado: 2026-11-24
---
# Spec 001 — Importador de Vendty

## Por qué
Vendty no entregó API. El inventario real de AMÉ (~572 variantes de tenis con stock) solo existe en el Excel de "Existencia de inventario" que exporta Vendty. Sin cargarlo no se puede probar el tema, los filtros ni el pago con datos reales, y cargarlo a mano tomaría días y traería errores.

## Quién lo usa
Sebastian (administrador técnico), una vez por local, antes del lanzamiento. Filo solo revisa el resultado en el panel.

## Entrada
Un Excel exportado de Vendty por almacén. Columnas usadas: `Almacen`, `Categoria`, `Producto` (patrón `MODELO/MARCA/GÉNERO/TALLA GÉNERO/COLOR`), `Codigo`, `Precio Venta`, `Unidades`, `Descripcion`. **`Precio Compra` nunca se importa.**

## Requisitos (EARS)
- **RF-01 (alcance):** Cuando se importe un Excel, el sistema debe tomar solo las filas con `Categoria` = TENIS y `Unidades` > 0, e ignorar las demás sin reportarlas como error.
- **RF-02 (local):** Antes de importar, el sistema debe pedir la fuente de inventario destino (AME-SHOW-ROOM u OUTLET-AME) y cargar las unidades solo en esa fuente.
- **RF-03 (precio y visibilidad):** Cuando cree un producto, el sistema debe usar `Precio Venta` como precio y dejarlo **inactivo** (no visible en la tienda) hasta que Filo lo revise y lo active. El producto debe quedar con **compra de invitado** activada, para que un cliente pueda comprar sin crear cuenta.
- **RF-04 (una sola vez):** Si ya se importó un Excel para esa fuente, el sistema debe rechazar una nueva importación a la misma fuente y no modificar nada.
- **RF-04b (segundo local):** Cuando el código de Vendty de una fila ya exista porque vino del Excel del otro local, el sistema debe cargar sus unidades en la fuente elegida y actualizar el precio con el `Precio Venta` de este Excel (gana el último importado), sin cambiar el nombre ni el estado activo/inactivo. Si el producto (modelo + color + género) ya existe pero la talla es nueva, el sistema debe agregarla como variante nueva de ese producto, con su código, precio y unidades en la fuente elegida, sin modificar ningún otro dato del producto (nombre, estado, categorías, descripción ni lo que Filo haya editado).
- **RF-05 (vista previa):** Cuando se pida una vista previa, el sistema debe mostrar cuántos productos, variantes y unidades se crearían y la lista de filas rechazadas, **sin guardar nada**.
- **RF-06 (limpieza):** El sistema debe corregir las marcas y colores con un diccionario de equivalencias conocidas (NKE→NIKE, REEBOOK→REEBOK, OFF→OFF WHITE, LV→LOUIS VUITTON) y normalizar mayúsculas y tildes.
- **RF-07 (rechazo):** Si una fila no tiene marca, talla o género reconocibles, no tiene color, o su código está repetido dentro del mismo archivo, el sistema no debe importarla y debe anotarla en un reporte con número de fila, código de Vendty y motivo. El resto de filas sí se importa.
- **RF-08 (color):** El sistema debe asignar como color del filtro la primera palabra del color de Vendty que coincida con una de las opciones del atributo `color`, y conservar el texto completo del color en el nombre del producto. Si ninguna palabra coincide, el sistema debe crear una opción de color nueva con la primera palabra (normalizada) y listarla en el reporte como "color nuevo" para asignarle su muestra de color.
- **RF-09 (estructura):** El sistema debe agrupar las filas por **modelo + color + género** en un producto configurable, con una variante por talla (US como código, CO como etiqueta). El SKU de cada variante es el `Codigo` de Vendty. El mismo modelo y color en Hombre y en Mujer son 2 productos distintos (con el Excel actual: 229 productos, tras rechazar los 2 lotes sin talla).
- **RF-10 (categoría):** El sistema debe asignar cada producto a la categoría Hombre o Mujer según el GÉNERO de la fila de Vendty. Si el género es UNISEX, el producto va a las dos categorías. El atributo Género toma el valor de la fila (HOMBRE, MUJER o **UNISEX**); si la opción UNISEX no existe, el sistema la crea (como RF-08 / RF-11).
- **RF-11 (marcas nuevas):** Si una marca, ya corregida con el diccionario, no existe como opción del atributo marca, el sistema debe crearla y listarla en el reporte como "marca nueva".
- **RF-12 (nombre):** El sistema debe nombrar cada producto como `Modelo Color – Género` en formato título; en el modelo, las palabras con números o de 1–2 letras quedan en mayúsculas (ej. "Nike AF1 Clasico 2026 Blanco Completo – Hombre", "Nike DN 2025 Gris Morado – Unisex"). Las tildes se conservan solo si Vendty las trae.
- **RF-13 (peso):** El sistema no debe asignar peso a los productos importados (el flete lo paga el cliente al recibir). El peso debe dejar de ser obligatorio, de modo que Filo pueda editar y guardar un producto sin peso, y el carrito, el pedido y el despacho deben funcionar igual sin peso.

## Condiciones previas (se dejan listas antes de importar)
- Categorías **Hombre** y **Mujer** creadas bajo "Raíz".
- Opciones de color **Dorado** y **Vinotinto** creadas en el atributo `color`, con su muestra (son el color principal de 3 productos del Excel real).

## Casos límite
- Talla con coma decimal ("8,5 HOMBRE") → US 8.5.
- Talla fuera de la escala configurada → fila rechazada (RF-07).
- Lotes de outlet sin talla y "PLAN SEPARE" → quedan fuera por RF-01 o RF-07.
- Excel con columnas distintas o archivo que no es de Vendty → no importa nada y lo dice.
- Mismo código en los 2 Excel → el segundo agrega stock a su fuente y actualiza el precio; no duplica (RF-04b).
- Modelo nuevo que solo está en el Excel del outlet → se crea igual que en el primero (inactivo).
- Talla nueva de un producto que ya existe (ej. AF1 Blanco Hombre talla 10 solo en el outlet) → se agrega como variante; el resto del producto no se toca (RF-04b).

## Criterios de aceptación
- [ ] Con el Excel actual, la vista previa muestra ~572 variantes candidatas y la lista de rechazadas con su motivo.
- [ ] Después de importar, la suma de unidades por fuente en Bagisto = la suma de `Unidades` aceptadas del Excel.
- [ ] Ningún producto importado aparece en la tienda hasta que se active.
- [ ] Una segunda importación a la misma fuente se rechaza sin cambios.
- [ ] Ningún precio de compra queda guardado en Bagisto.
- [ ] Los filtros de marca y color no muestran variantes mal escritas (NKE, REEBOOK…).
- [ ] Un producto importado sin peso se edita y se guarda en el panel sin error, y se puede comprar y despachar.

## Fuera de alcance
- Sincronización continua con Vendty (no hay API; se descartó reimportar).
- Fotos y descripciones largas (las carga Filo; servicio de fotografía fuera del brief).
- Ropa, tacones, zapatos, accesorios, niños.
- Productos sin stock ("Agotado / Conseguirlo" es otra spec).
- Pantalla de importación para Filo.

## Dudas resueltas (Sebastian, 2026-11-24)
- Vendty exporta un Excel por cada almacén → confirma RF-02.
- Talla US 5 de mujer → se crea la opción (condición previa).
- Categorías Hombre / Mujer → se crean (condición previa) y se asignan por género (RF-10).
- Colores sin opción → se crea la opción (RF-08).

## Clarificación QA (Fase 2, 2026-11-24)
- Código de Vendty: es el mismo en todos los almacenes → RF-04b, RF-07.
- Hombre y Mujer separados → RF-09 (231 productos). UNISEX en las dos categorías → RF-10.
- Marcas nuevas se crean → RF-11. El precio del segundo Excel gana → RF-04b.
- Nombre propuesto en la clarificación y aprobado → RF-12.
- Peso: Sebastian decide quitarlo y que deje de ser obligatorio (no se usa para el flete) → RF-13. El cambio se hace como configuración desde `packages/Ame`, sin editar archivos del núcleo (principio 3); el plan debe probar que no rompe el carrito ni el despacho.

## Historial de cambios
- 2026-11-26 (Fase 7 · Cambio, validación): RF-03 — los productos importados quedan con **compra de invitado** activada (Sebastian). Hallazgo al activar el primer producto en el panel: venía apagada y obligaba a crear cuenta. Los 229 ya importados en desarrollo se corrigen con un ajuste de una sola vez.
- 2026-11-26 (Fase 7 · Cambio, T16): RF-04b ampliado — talla nueva de un producto existente se agrega como variante sin tocar el resto del producto (Sebastian). Motivo: el `update` completo de Bagisto reescribe estado, categorías y relacionados.
- 2026-11-26: RF-10 — los productos UNISEX llevan el valor UNISEX en el atributo Género (obligatorio en el panel); la opción se crea si falta (Sebastian).
- 2026-11-26: análisis del Excel real (T08): 229 productos, 570 variantes, 1.410 unidades; 2 lotes del outlet sin talla rechazados (1.471 unidades no vendibles en línea). Nueva condición previa: crear Dorado y Vinotinto (Sebastian).
- 2026-11-26: RF-12 precisado en la T07. El ejemplo "Clásico" no es alcanzable (Vendty escribe CLASICO). Códigos de modelo (AF1, DN, TN, ON…) en mayúsculas; verificado con el Excel real: 231 nombres únicos.
- 2026-11-25: se quita la condición previa "talla US 5". El Excel real (T05) solo trae tallas 5.5–11, todas en la Guía de tallas AMÉ. Si apareciera una talla fuera de escala, la fila va al reporte (RF-07).
