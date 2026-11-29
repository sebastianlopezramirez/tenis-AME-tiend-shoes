---
tipo: spec
spec: "002"
nombre: Tema AMÉ (núcleo para vender)
objetivo: Que la tienda se vea y se sienta AMÉ SHOW ROOM (no Bagisto) en las páginas que llevan a una venta, rápida en celular y clara sobre el flete
fase: 6
fase_nombre: Validar
estado: aprobada técnicamente (26/26) · falta aprobación de Filo
aprobado: 2026-11-26
etapa: 1
entrega: Etapa 1 · tienda vendiendo
rf: [RF-01, RF-02, RF-03, RF-04, RF-05, RF-06, RF-07, RF-08, RF-09, RF-10, RF-11, RF-12, RF-13]
creado: 2026-11-26
---
# Spec 002 — Tema AMÉ (núcleo para vender)

## Por qué
Hoy la tienda es el tema de fábrica de Bagisto: otra marca, otros colores y textos que no aplican ("Envío gratuito", "© Webkul"). Filo pidió una tienda **sobria, blanca, limpia y muy elegante**, pensada primero para celular, y aprobó como base el prototipo `ame-showroom-v3r8.html`. Con 229 productos reales ya cargados (Spec 001), falta que el cliente los encuentre, los entienda y los compre sin desconfiar.

## Quién lo usa
El cliente final, casi siempre desde el celular (llega por Instagram o WhatsApp). Filo solo prende interruptores en el panel (Nuevo, Destacado, Estado).

## Base de diseño
Prototipo aprobado `ame-showroom-v3r8.html` (2026-10-09): fondo `#FDFAF5`, superficie `#F0E9DC`, bordes `#D8CEBC`, texto `#1A1611`, acento rojo `#E8202A`, franjas oscuras `#111009`; títulos **Bebas Neue**, texto **DM Sans**. Logo: `assets/logo-ame.jpeg` (1254×1254, diseñado sobre negro).
Se ajusta lo que cambió desde el prototipo: **sin guayos**, **flete al recibir**, solo reseñas reales (y no en esta spec).

## Requisitos (EARS)
- **RF-01 (identidad):** Las páginas de la tienda deben usar los colores y las letras del prototipo aprobado, en modo claro.
- **RF-02 (encabezado):** El encabezado debe ser una franja oscura con el logo AMÉ nítido, el menú **Hombre · Mujer**, el buscador, la cuenta y el carrito con su contador. En celular, el menú se abre desde un botón.
- **RF-03 (cinta de anuncios):** Siempre debe verse arriba una cinta con "Envíos a toda Colombia · El flete se paga al recibir".
- **RF-04 (pie):** El pie debe ser una franja oscura con el logo, los enlaces Hombre y Mujer, las 2 cuentas de Instagram (@ame_show.room, @ame_outlet.showroom), el WhatsApp de AMÉ, la frase **"Para que AMÉS cada par"** y "© AMÉ SHOW ROOM". El número de WhatsApp debe poder cambiarse sin tocar código (en pruebas: 313 792 1336, de Sebastian; en producción, el de AMÉ). No debe nombrar a Bagisto ni a Webkul.
- **RF-05 (inicio):** El inicio debe abrir con el logo y la frase **"Para que AMÉS cada par"**, y mostrar **hasta 4 productos** en cada una de las secciones **Lo nuevo** (productos con "Nuevo" activado), **Tendencia** (productos con "Destacado" activado) y **Más comprados** (por ventas). Si una sección no tiene productos, no se muestra.
- **RF-06 (categoría):** La página de Hombre y la de Mujer deben mostrar los productos activos en cuadrícula (2 por fila en celular) con filtros en este orden: **talla, marca, color, precio**. La talla se muestra en CO.
- **RF-07 (tarjeta):** Cada producto del listado debe mostrar foto, nombre y precio. Si tiene precio de oferta, debe mostrar el precio de lista tachado y el de oferta.
- **RF-08 (ficha):** La ficha debe mostrar el nombre como título principal, la foto, el precio (o lista tachado + oferta), el selector de talla en **CO**, el aviso "El flete se paga al recibir (Interrapidísimo)" junto al precio y el botón para agregar al carrito.
- **RF-09 (sin foto):** Cuando un producto activo no tenga foto, se debe mostrar una imagen de reemplazo con la identidad AMÉ (nunca el dibujo genérico de Bagisto).
- **RF-10 (carrito y checkout):** El carrito y el checkout deben verse con la identidad AMÉ (mismos componentes de Bagisto, principio 1 de la constitución). El carrito debe repetir el aviso del flete al recibir.
- **RF-11 (marca blanca):** Ninguna página de la tienda debe mostrar el nombre, el logo o los textos de Bagisto/Webkul (incluido el favicon y "Desarrollado por…"). El título del sitio no debe decir "guayos".
- **RF-12 (SEO base):** Inicio, categoría y ficha deben tener un título y una descripción propios y un solo título principal (H1). El inicio: título **"AMÉ SHOW ROOM | Tenis en Envigado"** y descripción "Tenis Nike, Adidas, New Balance y On para hombre y mujer. 2 locales en Envigado y envíos a toda Colombia." La ficha debe incluir los datos del producto para buscadores (nombre, precio en COP, disponibilidad).
- **RF-13 (rendimiento y accesibilidad):** En celular, inicio, categoría y ficha deben lograr Lighthouse ≥ 90, LCP < 2,5 s, CLS < 0,1 e INP < 200 ms (principio 6), con contraste de texto AA.

## Casos límite
- Inicio sin ningún producto marcado ni vendido → se muestran solo encabezado, cinta, accesos a Hombre/Mujer y pie (sin secciones vacías).
- Nombre de producto largo ("Nike Jordan Retro 1 Paris Low Blanco Gris – Mujer") → se corta con elipsis en la tarjeta, completo en la ficha.
- Producto con una sola talla → el selector la muestra igual (Jordan Retro 1 Dorado: solo US 9,5 / CO 40).
- Tallas sin stock → se mantiene el comportamiento actual de Bagisto (no se muestran) hasta la spec de agotados visibles.
- Pantallas muy angostas (320 px) y grandes (1440 px) → nada se desborda.

## Criterios de aceptación
- [ ] En el celular, una persona que no conoce Bagisto no encuentra ninguna señal de Bagisto/Webkul en inicio, Hombre, una ficha, carrito y checkout.
- [ ] El aviso de flete al recibir aparece en la cinta, la ficha y el carrito.
- [ ] Prender "Nuevo" o "Destacado" a un producto lo hace aparecer en su sección del inicio; apagarlo lo quita.
- [ ] Un producto activo sin foto se ve con la imagen AMÉ de reemplazo.
- [ ] Lighthouse móvil ≥ 90 (rendimiento, accesibilidad, SEO) en inicio, Hombre y una ficha; LCP < 2,5 s; CLS < 0,1.
- [ ] Filo aprueba cómo se ve en su celular.

## Fuera de alcance (specs de la Etapa 2 u otras)
- Agotados visibles + botón "Conseguirlo" · Guía de tallas · Nuestros Locales · Colecciones SALE / NEW / Outlet · Reseñas de clientes · Servicio a domicilio.
- Checkout para Colombia (cédula, departamentos y municipios) · Wompi · Registro con Google y cupón por registro.
- Rediseño del panel de administración (las etiquetas mal traducidas van en una spec de marca blanca del panel).
- Fotografía de productos.

## Respuestas de la entrevista (Sebastian, 2026-11-26)
1. El prototipo `ame-showroom-v3r8.html` es la **base aprobada** por Filo.
2. Alcance: **núcleo para vender** (encabezado, pie, inicio, categoría, ficha, estilos de carrito/checkout).
3. Sin foto → **imagen AMÉ de reemplazo**.
4. Inicio → interruptores **Nuevo** / **Destacado** + **Más comprados** por ventas (se oculta sin ventas).
5. Logo → **franja negra** en encabezado y pie, con `logo-ame.jpeg` en alta resolución (el de 150 px se vería borroso).
6. Flete al recibir → avisado en **cinta + ficha + carrito**.

## Clarificación (Fase 2, Sebastian, 2026-11-26)
- WhatsApp del pie: **313 792 1336** (de Sebastian) mientras hay pruebas; configurable para poner el de AMÉ en producción → RF-04.
- **4 productos** por sección del inicio → RF-05.
- Frase **"Para que AMÉS cada par"** en el inicio y el pie → RF-04, RF-05.
- Título del inicio: **"AMÉ SHOW ROOM | Tenis en Envigado"** + descripción local → RF-12.

## Pendiente con Filo (no bloquea)
- Número de WhatsApp de AMÉ para producción.
