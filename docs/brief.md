---
tipo: brief
estado: aprobado
aprobado: 2026-11-24
---
# Brief - AMÉ SHOW ROOM Sneakers
> TL;DR: Filo vende a distancia con un PDF que se desactualiza y sin pago en línea · 50 % de las ventas a distancia pagadas en la tienda a 3 meses · comprador en celular que llega por Instagram/WhatsApp

## Cliente / responsable
- Cliente: AMÉ SHOW ROOM (Filo) · 2 locales en Envigado (AME-SHOW-ROOM y OUTLET-AME) · Instagram @ame_show.room y @ame_outlet.showroom
- Responsable del desarrollo: Sebastian Lopez Ramirez

## Problema de negocio (P1 ✅)
AMÉ vende presencial en sus locales y se promociona por Instagram. Para ventas a distancia, Filo manda un **PDF con diseños y tallas disponibles**. El PDF se desactualiza, el cliente busca a mano, cada venta exige atención uno a uno y **no hay pago en línea**. El inventario vive en Vendty (POS), que no tiene API.

## Objetivo medible (P3 ✅)
- Línea base: ~2 ventas a distancia al día (~60/mes).
- Meta: **50 %** de las ventas a distancia pagadas en la tienda a los **3 meses** (~30 pedidos/mes); **80 %** a los 6 meses (~48/mes).

## Usuarios / público (P2 ✅)
- **Filo (admin/operación):** en vez del PDF envía un link (catálogo, producto o búsqueda filtrada); carga productos y stock; despacha pedidos.
- **Comprador (toda Colombia):** abre el link en el celular, filtra por talla y marca, compra o comparte por WhatsApp.
- **Sebastian (administrador técnico):** configuración, diseño, integraciones y soporte.

## Imprescindible (v1) — P4 ✅ aprobado 2026-11-24 (incluye POS)
Base técnica confirmada en la Prueba 1 (Bagisto 2.4 + MySQL 8, 2026-11-24).
1. **Tienda con marca AMÉ** (tema propio, mobile first): inicio con Tendencias / Más vendidos / Lo nuevo, Outlet, listado con filtros compartibles (talla → marca → género → color → precio → colección), ficha con botones de talla CO.
2. **Tallas:** stock en US, el cliente ve CO; producto por modelo + género; **guía de tallas** (EU/CO/US/cm) en cada ficha.
3. **Agotados visibles** con "Agotado" + botón "Conseguirlo" (WhatsApp con SKU y talla).
4. **Pago con Wompi** (producto pagado por adelantado).
5. **Envío:** el cliente paga el flete a Interrapidísimo al recibir; avisos claros.
6. **Checkout para Colombia:** cédula, departamentos y municipios, campos innecesarios fuera.
7. **Inventario en 2 locales** (AME-SHOW-ROOM / OUTLET-AME); reserva al pedir, descuento al despachar.
8. **Carga inicial** del inventario desde el Excel de Vendty (importador).
9. **Cupones** (código, %/valor fijo, vencimiento, usos) + **registro con Google** + cupón por registro + exportar clientes.
10. **Páginas:** Nuestros Locales, políticas (garantía 1 mes, cambios, envío), SEO básico.
11. **Panel para Filo** con rol operativo + **instructivo**.
12. **Producción:** VPS, dominio, SSL, staging, backups, logs y diagnóstico bajo demanda.
13. **Venta en almacén (POS)** en los 2 locales: registrar ventas del local en el mismo inventario, **comprobante de venta** propio (prefijo, garantía) y **reporte por canal** (web / AME-SHOW-ROOM / OUTLET-AME) → reemplaza a Vendty (2–4 semanas en paralelo tras el lanzamiento). *Decidido 2026-11-24: entra en la v1, dentro de los $2.000.000.*

## Puede esperar (v2+) — se cotiza aparte
- Agente IA · Addi · factura electrónica DIAN (solo si se la exigen) · pauta digital.

## Restricciones (P5 ✅ 2026-11-24)
- **Fecha — entrega por etapas (decidido 2026-11-24), contando desde el anticipo:**
  - **Etapa 1 · Tienda vendiendo (semana 1):** tema básico con la marca, catálogo cargado desde Vendty, ficha con tallas, Wompi, checkout para Colombia, tienda en línea (Filo manda el link en vez del PDF).
  - **Etapa 2 · Completa (semana 2):** agotados visibles, guía de tallas, cupones + Google + exportar clientes, páginas, roles e instructivo.
  - **Etapa 3 · Reemplazo de Vendty (semana 3):** POS en los 2 locales, comprobante, reporte por canal; Vendty en paralelo 2–4 semanas.
  - Estimación base: ≈ 80–120 h. Registrar horas reales por bloque y ajustar el plazo al cerrar la Etapa 1 si la estimación fue optimista.
  - El diseño depende de las respuestas de Filo: cada ronda de ajustes que se demore corre la etapa.
- Presupuesto: desarrollo $2.000.000 (anticipo $1.000.000) + mantenimiento $250.000/mes.
- **Hosting (decidido 2026-11-24):** lo paga **Filo aparte** (~$60.000/mes: VPS + dominio + backups), con **cuentas a su nombre**; Sebastian lo contrata, configura y le pasa el valor exacto del proveedor. El dominio siempre a nombre de Filo.
- Tecnología: Laravel + Bagisto 2.4 + MySQL 8; Blade + CSS nativo + JS vanilla en lo propio; PHP 8.3+.
- Terceros a nombre de Filo: Wompi, dominio, VPS.

## Fuera de alcance (P6 ✅ 2026-11-24) — todo esto se cotiza aparte
| No incluye la v1 | Por qué |
|---|---|
| Calcular el flete en la página | El cliente paga el flete a Interrapidísimo al recibir |
| Contraentrega del producto | El tenis se paga por adelantado con Wompi |
| Otras pasarelas en la web (PayU, Addi, PayPal…) | Solo Wompi |
| Cargar productos dentro del mantenimiento | Los sube Filo con el instructivo; cargas masivas se cotizan |
| Ropa, tacones, zapatos y niños | v1 = tenis de adultos |
| Factura electrónica DIAN | Solo si se la llegan a exigir |
| App móvil (Play Store / App Store) | La web es mobile first |
| Agente IA | — |
| Pauta digital (Google / Meta) | Servicio aparte, desde cuentas de Filo |
| Fotografía de productos | Filo entrega las fotos |
| Rediseños o secciones nuevas después de la entrega | Ver mantenimiento |

## Métricas de éxito y cómo se medirán
- Pedidos pagados (panel) vs. ventas a distancia reportadas por Filo, mensual.
- PDFs enviados → tienden a cero.
- Paquetes devueltos por rechazo del flete: ≤ 1–2 al mes.
- Lighthouse móvil ≥ 90 · LCP < 2,5 s.

## Fuentes
- Obsidian `Tienda-Tenis`: 06_Reuniones (08/09, 16/09, 01/10), 07_Recursos/📋 Requerimientos de Filo, 05_Decisiones, 04_Sesiones/2026-11-24 (Prueba 1).

## Dudas abiertas
- Confirmar con Interrapidísimo el cobro del flete en destino.
- Las 2 direcciones actuales de los locales (hay 3 registradas).
- Contradicciones del Excel: precios (135k vs 210/230/250k), outlet "VARIOS", lote niño, otras categorías.
- Cupones: ¿los maneja Filo o son servicio de Sebastian?
