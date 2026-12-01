---
tipo: spec
spec: "003"
nombre: Panel de Filo (rol + marca AMÉ en el panel)
objetivo: Que Filo maneje productos, pedidos y envíos en un panel con la marca AMÉ, sin ver ni tocar lo estructural, mientras Sebastian conserva todo Bagisto
fase: 6
fase_nombre: Validar
estado: validada 2026-11-30 · 54 tests / 223 aserciones (Spec 003) · 7/7 criterios OK
aprobado: 2026-11-30
etapa: 1
entrega: Etapa 1 · tienda vendiendo
rf: [RF-01, RF-02, RF-03, RF-04, RF-05, RF-06, RF-07, RF-08, RF-09, RF-10, RF-11]
creado: 2026-11-30
---
# Spec 003 — Panel de Filo (rol + marca AMÉ en el panel)

## Por qué
Hoy el panel solo tiene el rol **Administrador** con un usuario: Sebastian. Si Filo entra con ese usuario, puede cambiar la configuración, la apariencia, las categorías y los atributos. Eso rompe la tienda y le quita a Sebastian el trabajo que se cobra aparte (decisión del 2026-11-29). Además, el panel dice **"bagisto"** en el logo y **"Desarrollado por Bagisto… Webkul"** en el pie, y trae publicidad de Bagisto ("Ayuda y recursos"). Filo debe sentir que el sistema es de AMÉ.

## Quién lo usa
- **Filo** (dueño de AMÉ): entra al panel a diario, desde el computador y a veces desde el celular, para subir productos, cambiar precios y stock, ver pedidos y despacharlos.
- **Sebastian** (desarrollador): entra con el rol Administrador para todo lo demás.

## Requisitos (EARS)
- **RF-01 (rol):** Debe existir un rol **"Operación AMÉ"** con exactamente estos permisos de Bagisto: `dashboard` · `catalog`, `catalog.products`, `catalog.products.create`, `catalog.products.edit`, `catalog.products.delete`, `catalog.products.copy` · `sales`, `sales.orders`, `sales.orders.view` · `sales.shipments`, `sales.shipments.view`, `sales.shipments.create`. Se crea igual en desarrollo y en producción, sin marcar casillas a mano, y se puede revertir.
- **RF-02 (usuario de Filo):** Cuando el correo de Filo esté configurado (variable del `.env`), se debe crear su usuario con ese correo y el rol "Operación AMÉ", **sin ninguna clave conocida**. Filo pone la suya con "¿Olvidó su contraseña?". Si el correo no está configurado, solo se crea el rol.
- **RF-03 (lo que Filo sí puede):** Con el usuario de Filo se debe poder: ver el panel de inicio; listar, crear, editar (precio, descripción, fotos, stock por local, Nuevo/Destacado, estado), copiar y eliminar productos; ver pedidos; ver envíos y crear un envío desde un pedido.
- **RF-04 (lo que Filo no puede):** Con el usuario de Filo **no** deben aparecer en el menú, y al entrar por la URL directa Bagisto debe negar el acceso, a: configuración, ajustes (canales, monedas, impuestos, inventarios, **usuarios y roles**, importaciones), apariencia, categorías, atributos, familias, CMS, marketing, reportes, clientes, cancelar pedidos, facturas y reembolsos.
- **RF-05 (administrador intacto):** El rol **Administrador** de Sebastian debe conservar todas las funciones y menús de Bagisto, incluido "Ayuda y recursos".
- **RF-06 (logo y favicon):** El panel (cabecera e inicio de sesión) debe mostrar el **logo AMÉ** y la pestaña del navegador el **favicon AMÉ**. El logo se debe leer bien en **modo claro y en modo oscuro**, sin una caja blanca alrededor. Fuente: `logo-AME-tienda-shoes.png` (raíz del repo, letras negras); para el modo oscuro, la versión de fondo negro que ya usa la tienda.
- **RF-07 (pie):** El pie del panel y del inicio de sesión debe decir **"Desarrollado por Sebastian Lopez Ramirez · © {año actual} AMÉ SHOW ROOM · Derechos reservados"** en lugar de "Desarrollado por Bagisto… Webkul". El año **cambia solo** (en 2026 dice 2026; en 2027, 2027).
- **RF-08 (sin publicidad de Bagisto para Filo):** Con el usuario de Filo, el menú no debe mostrar **"Ayuda y recursos"** ni ningún enlace a sitios de Bagisto o Webkul.
- **RF-09 (marca blanca para Filo):** En todo el recorrido de Filo, **desde el inicio de sesión hasta cerrar sesión** (incluidos el título de la pestaña y el correo para restablecer la contraseña), no debe aparecer el nombre, el logo ni los textos de Bagisto o Webkul.
- **RF-10 (textos en español correcto):** Se deben revisar las pantallas que Filo usa (inicio de sesión, panel, productos, pedidos y envíos) y corregir los textos mal traducidos. El primero, ya identificado: en el listado de productos, el estado **"Desactivar" → "Inactivo"**. Solo se cambia donde el texto describe un **estado**; donde es un botón que hace la acción, "Desactivar" es correcto.
- **RF-11 (sin tocar Bagisto):** Todo se hace desde el paquete `Ame`, sin modificar `packages/Webkul`, para que una actualización de Bagisto no borre los cambios (principio de la constitución).

## Casos límite
- **Ya existe un usuario con el correo de Filo** → no se crea otro ni se le cambia la clave; solo se le asigna el rol "Operación AMÉ".
- **La migración corre dos veces** (o en producción después de desarrollo) → no duplica el rol ni el usuario.
- **Revertir la migración** → borra solo el rol y el usuario que ella creó; nunca el usuario de Sebastian.
- **Filo escribe a mano** `/admin/settings/users` o `/admin/configuration` → acceso negado, sin error de servidor.
- **Filo edita un producto** → ve la ficha completa, incluidos SKU, URL y categorías (Bagisto no permite permisos por campo). Es un límite conocido y va al instructivo ("no tocar SKU ni URL").
- **Filo intenta cambiar su propio rol** desde "Mi cuenta" → no puede.
- **Panel en el celular** (360 px) → el logo no se deforma ni tapa el menú.
- **Modo oscuro** → el logo se lee y no aparece ningún recuadro blanco.

## Criterios de aceptación
- [ ] Una prueba automática confirma que el rol tiene **exactamente** los permisos de RF-01, ni uno más.
- [ ] Con el usuario de Filo: entra a productos, crea uno, cambia el stock por local, ve un pedido y crea su envío.
- [ ] Con el usuario de Filo: cada pantalla de RF-04 está fuera del menú y niega el acceso por URL directa.
- [ ] Con el usuario de Sebastian: el menú tiene lo mismo que hoy, incluido "Ayuda y recursos".
- [ ] Barrido automático del recorrido de Filo, incluido el correo de restablecer la contraseña: **0** apariciones de "Bagisto" o "Webkul".
- [ ] Capturas del panel en modo claro y oscuro, en computador y celular, con el logo AMÉ legible.
- [ ] 0 archivos de `packages/Webkul` modificados.

## Fuera de alcance
- Venta en almacén (POS), membresía y su interruptor · pedido manual desde el panel (`sales.orders.create`), que va con la decisión de la membresía.
- Cupones (no se ha decidido quién los maneja) · clientes, reportes, facturas y reembolsos para Filo (se revisan tras el 1.er mes).
- Permisos por campo dentro de la ficha del producto.
- Traducir el panel completo: solo las pantallas de Filo.
- Panel de inicio personalizado para Filo.
- Instructivo para Filo (documento aparte).

## Respuestas de la entrevista (Sebastian, 2026-11-30)
1. La migración crea **el rol y el usuario de Filo sin clave** (correo desde el `.env`; Filo pone su clave con "Olvidé mi contraseña").
2. Pie: **"desarrollado por Sebastian Lopez Ramirez - creditos reservados AME SHOW ROOM 2026"** → redacción propuesta en RF-07, por confirmar.
3. **Sebastian conserva todas las funciones de Bagisto** y no le molesta ver la marca AMÉ; **Filo solo ve lo que él autorice** → marca AMÉ para todos (RF-06, RF-07), "Ayuda y recursos" solo se oculta a Filo (RF-05, RF-08).
4. Textos: **barrido de las pantallas de Filo** (RF-10).

## Clarificación (Fase 2, Sebastian, 2026-11-30)
- Pie: **"Desarrollado por Sebastian Lopez Ramirez · © {año} AMÉ SHOW ROOM · Derechos reservados"** ("derechos", no "créditos") → RF-07.
- El año del pie **cambia solo** cada año → RF-07.
- En desarrollo, el usuario de Filo se prueba con un correo de prueba (`filo@ame.test`); en producción se pone el correo real en el `.env` → RF-02.

## Cambio durante la implementación (T04, Sebastian, 2026-11-30)
- **Hallazgo:** el formulario de producto carga el árbol de categorías con el permiso `catalog.categories`. Sin él, la caja queda vacía, el formulario no envía `categories[]` y Bagisto guarda `[]`: **cada vez que Filo guardara un producto, este saldría de Hombre/Mujer**.
- **Decisión:** quien puede editar o crear productos puede **leer** el árbol y la búsqueda de categorías (`AmeBouncer`). La pantalla Categorías y cualquier cambio a categorías siguen negados → **RF-04 no cambia**; se agrega a RF-03: "el formulario de producto carga y guarda sus categorías".

## Pendiente con Filo (no bloquea)
- Su **correo** para crear el usuario (en desarrollo se usa uno de prueba).
