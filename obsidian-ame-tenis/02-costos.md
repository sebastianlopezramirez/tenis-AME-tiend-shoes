---
title: Costos y Rentabilidad — AMÉ SHOW ROOM
tags: [costos, infraestructura, rentabilidad, ads]
type: note
updated: 2026-09-10
status: evergreen
related: ["[[01-arquitectura]]", "[[04-pendientes]]"]
---

# 💰 AMÉ SHOW ROOM — Costos, Rentabilidad y Propuesta

---

## 1. Infraestructura Mensual (lo que paga el desarrollador)

| Servicio | Para qué sirve | Costo/mes |
|---|---|---|
| Railway Pro (hosting + PostgreSQL) | Donde vive el código Laravel y la base de datos | $80.000 COP |
| Dominio .com (amortizado) | Dirección web del cliente | $5.200 COP |
| Zoho Mail (correo corporativo) | Email tipo ventas@ameshowroom.com | $24.000 COP |
| SSL (HTTPS) | Certificado de seguridad — obligatorio para pagos | GRATIS |
| Cloudflare Free | Seguridad, CDN, protección contra bots | GRATIS |
| UptimeRobot | Alerta si la tienda se cae | GRATIS |
| **TOTAL MENSUAL** | | **$109.200 COP/mes** |

> Imágenes de productos: Railway aguanta el catálogo actual (9 productos, ~50 MB).
> Si crece a +100 productos, migrar a Cloudflare R2 (gratis hasta 10 GB).

---

## 2. Costos de Desarrollo por Fases

Tarifa aplicada: **$120.000 COP / hora**

| Fase | Descripción | Horas | Costo |
|---|---|---|---|
| Fase 01 ✅ | Demo HTML estática (ya entregada) | 16h | $1.920.000 |
| Fase 02 | Laravel + Vanilo + PostgreSQL + Wompi + Deploy | 62h | $7.440.000 |
| Fase 03 | Panel administrador (inventario, pedidos, reportes) | 42h | $5.040.000 |
| Fase 04 | Integración API Mercado Libre | 36h | $4.320.000 |
| **TOTAL** | | **156h** | **$18.720.000 COP** |

> Fases 2–4 pendientes: **$16.800.000 COP**
> Con framework Laravel + Vanilo ya definido → precio negociado al cliente: **$5.500.000 COP**


---

## 3. Comisiones por Canal de Venta

| Canal | Comisión efectiva | Nota |
|---|---|---|
| Wompi — tarjeta crédito/débito | ~3.0% blended | Incluye IVA sobre la comisión |
| Wompi — PSE / Nequi | ~1.2% | Canal más económico |
| Transferencia bancaria | 0% | Sin costo, acordado con cliente |
| Efectivo contra entrega | 0% | Sin costo |
| Mercado Libre — Clásica | ~8–10% | Calzado deportivo |
| Mercado Libre — Premium | ~15–16.5% | Mayor visibilidad |

---

## 4. Margen de Utilidad por Producto

Supuesto: costo de compra = 55% del precio de venta → margen bruto 45%

| Producto | Precio | Costo (55%) | Margen Bruto | Neto Web (3%) | Neto ML (10%) |
|---|---|---|---|---|---|
| Air Force 1 Nike | $289.000 | $158.950 | $130.050 | $121.380 | $101.150 |
| Air Max Plus TN | $389.000 | $213.950 | $175.050 | $163.380 | $136.150 |
| Air Max 95 | $419.000 | $230.450 | $188.550 | $175.980 | $147.550 |
| Legend Essential | $219.000 | $120.450 | $98.550 | $91.980 | $76.550 |
| Nike Mind | $249.000 | $136.950 | $112.050 | $104.580 | $87.050 |
| Mercurial Superfly FG | $459.000 | $252.450 | $206.550 | $192.780 | $160.550 |
| Dream Speed FG | $499.000 | $274.450 | $224.550 | $209.580 | $174.550 |
| Phantom Club FG (niño) | $189.000 | $103.950 | $85.050 | $79.380 | $66.050 |
| Mercurial Vapor (niño) | $179.000 | $98.450 | $80.550 | $75.180 | $62.550 |
| **PROMEDIO** | **$321.222** | **$176.672** | **$144.550** | **$134.913** | **$112.428** |

> Canal web → margen neto 42% · Canal ML → margen neto 35%


---

## 5. Punto de Equilibrio

Precio promedio: $321.222 COP · Margen neto web promedio: $134.913 COP/unidad

| Escenario | Costos fijos/mes | Unidades canal web | Unidades canal ML |
|---|---|---|---|
| Solo infraestructura | $109.200 COP | ~1 unidad | ~1 unidad |
| Infra + amortización desarrollo (12 meses) | $1.509.200 COP | ~12 unidades | ~14 unidades |
| **Meta recomendada con rentabilidad** | — | **15–20 uds/mes** | **18–25 uds/mes** |

---

## 6. Proyección ROI

Escenario: ventas crecientes desde lanzamiento · Margen neto combinado ~40%

| Período | Unidades/mes | Utilidad estimada acumulada |
|---|---|---|
| Mes 1–3 | 10–15 | $3.700.000 COP |
| Mes 4–6 | 18–22 | $10.800.000 COP |
| Mes 7–12 | 25–35 | $35.100.000 COP |
| **ROI a 12 meses** | | **~93%** |
| **Payback estimado** | | **~8 meses desde lanzamiento** |

> Inversión total referencial: desarrollo $16.800.000 + infra año 1 $1.310.400 = $18.110.400 COP

---

## 7. Costos Mensuales que Asume el Cliente

| Concepto | Valor | Tipo |
|---|---|---|
| Mantenimiento web (hosting + soporte dev) | $400.000 COP | Fijo |
| Presupuesto Meta Ads (pauta Facebook/Instagram) | $500.000 – $1.000.000 COP | Variable |
| Gestión Meta Ads (cobro desarrollador/agencia) | $400.000 – $600.000 COP | Fijo |
| Presupuesto Google Ads (pauta buscador) | $500.000 – $1.500.000 COP | Variable |
| Gestión Google Ads (cobro desarrollador/agencia) | $400.000 – $600.000 COP | Fijo |
| Comisión Wompi por venta | ~3% por transacción | Variable |
| Comisión Mercado Libre por venta | ~10% por transacción | Variable |

> Mínimo sin pauta: **$400.000 COP/mes**
> Con pauta básica en ambos canales: **$2.200.000 – $4.100.000 COP/mes**
> Del presupuesto de pauta, el dinero se convierte en ventas — no es gasto del dev.


---

## 8. Funcionalidades de la Página

| # | Funcionalidad | Descripción |
|---|---|---|
| 1 | Catálogo de productos | Listado con fotos, tallas, colores y filtros por categoría |
| 2 | Página de detalle de producto | Galería de imágenes, descripción, precio y botón de compra |
| 3 | Carrito de compras | Agregar, quitar y modificar cantidades en tiempo real |
| 4 | Checkout completo | Formulario de envío + selección de método de pago |
| 5 | Pasarela Wompi | Tarjeta crédito/débito, PSE, Nequi |
| 6 | Pago contra entrega / transferencia | Opción manual para clientes locales |
| 7 | Registro e inicio de sesión | Cuenta del cliente con historial de pedidos |
| 8 | Panel administrador | Gestión de productos, pedidos, inventario y clientes |
| 9 | Integración Mercado Libre | Sincronización de catálogo, stock y pedidos |
| 10 | Botón WhatsApp flotante | Contacto directo para consultas de talla o envío |
| 11 | Página de contacto | Formulario + mapa de tienda física |
| 12 | Páginas legales | Política de devoluciones, términos y condiciones, privacidad |
| 13 | Diseño responsive | Funciona en celular, tablet y computador |
| 14 | Notificaciones por email | Confirmación de pedido al cliente y al admin |

---

## 9. Funcionalidades SEO Incluidas

| Funcionalidad SEO | Para qué sirve |
|---|---|
| HTML5 semántico (h1, h2, article, section) | Google entiende mejor la estructura |
| Meta title y description por página | Lo que aparece en los resultados de búsqueda |
| Schema markup para productos | Muestra precio y stock directo en Google (rich snippets) |
| URLs amigables (/sneakers/air-force-1-nike) | Posicionan mejor que URLs con IDs |
| Sitemap XML automático | Le dice a Google qué páginas indexar |
| Robots.txt | Controla qué páginas rastrea Google |
| Velocidad optimizada (stack vanilla) | Sin frameworks pesados — carga rápida por defecto |
| Open Graph tags | Vista previa con imagen al compartir en WhatsApp/Instagram |
| Google Analytics 4 | Mide visitas, conversiones y comportamiento |
| Google Search Console | Monitorea posicionamiento y detecta errores de indexación |

---

## 10. Estrategia de Pauta Recomendada

> Arrancar solo con **Meta Ads** los primeros 3 meses.
> Audiencia: 18–35 años · Medellín y área metropolitana · Catálogo dinámico de productos.
> Google Ads se activa después cuando ya hay historial de conversiones para optimizar.
> Esto evita dispersar el presupuesto del cliente desde el inicio.

---

*Actualizado: Septiembre 2026 · Sesión Claude — análisis completo AMÉ SHOW ROOM*
