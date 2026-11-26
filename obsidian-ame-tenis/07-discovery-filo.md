# 🔍 AME SHOW ROOM — Discovery con Filo (Dueño del almacén)

> Propósito: Definir el modelo de datos ANTES de escribir código.
> Lo que Filo responda hoy determina la BD, los filtros y el panel admin.
> Si lo definimos mal aquí → lo reescribimos todo después.
>
> Estado: 🟡 RESPONDIDO 2026-10-01 — faltan 5 puntos (ver "Pendientes del discovery")

---

## 🦶 BLOQUE 1 — Sistema de tallas (el más crítico)

> Define cómo se almacena el inventario en la base de datos.
> Un error aquí obliga a migrar la BD entera.

**Pregunta de apertura:**
> "Cuando te llega un tenis, ¿cómo viene marcado? ¿En US, en EU, en centímetros o en número colombiano?"

| Pregunta | Respuesta de Filo | Impacto técnico |
|----------|------------------|-----------------|
| ¿Qué sistema de tallas usas? (US / EU / cm) | **EU** (sistema cerrado). Filo pasa medidas en cm + guía con foto de etiqueta | Define el tipo de columna en BD |
| ¿Solo adultos o también niños/bebés? | Solo adultos: hombre y mujer | Si hay niños → escala separada |
| ¿Hombre y mujer tienen la misma numeración? | No, sí hay diferencia | Si difieren → columna `genero_talla` |
| ¿Vendes medias tallas? (38.5, 39.5) | EU sin medias; US sí (36 EU = 35 CO = 5.5 US dama) — va en tabla de Filo | Si sí → `DECIMAL`, si no → `INT` |
| ¿Cuál es la talla mínima y máxima que manejas? | Mín. 35 mujer / 37 hombre · Máx. 42 CO (11 US) | Define el rango del selector |
| ¿Alguna marca numera diferente? | Sí en US, pero la tienda se rige por EU (no cambia) | Si sí → tabla de conversión por marca |

**Decisiones técnicas según lo que responda:**

```
CASO A — Un solo sistema (ej: solo EU, solo adultos)
→ tabla simple: talla VARCHAR(5), stock INT

CASO B — Dos sistemas (US + EU)
→ tabla conversión:
   talla_us | talla_eu | talla_cm
   8        | 41       | 26.0
   9        | 42       | 26.5

CASO C — Adultos Y niños
→ columna tipo_talla ENUM('infantil','adulto')
  (el 22 de niño ≠ el 22 de adulto)
```

---

## 🔍 BLOQUE 2 — Filtros del catálogo

> Cada filtro que el cliente usa para buscar = una columna en la BD.
> Filtros que no se definen ahora = ALTER TABLE después (migraciones = riesgo).

**Pregunta de apertura:**
> "Cuando alguien entra a buscar un tenis, ¿por qué lo busca primero: por marca, precio, color, deporte?"

### Checklist de filtros — confirmar SÍ / NO con Filo:

| Filtro | ¿Lo maneja? | Opciones (llenar con Filo) | Columna en BD |
|--------|------------|---------------------------|---------------|
| **Marca** | ✅ SÍ | Nike / Adidas / Puma / New Balance / Vans / … | `brand VARCHAR(50)` |
| **Género** | ✅ SÍ | Hombre / Mujer / Unisex / Niño/a | `gender ENUM(...)` |
| **Categoría de uso** | ❌ NO (manda la tendencia) | Running / Basketball / Casual / Fútbol / Formal | `category VARCHAR(50)` |
| **Color** | ✅ SÍ — colores principales | Blanco / Negro / Rojo / … | `color VARCHAR(30)` |
| **Rango de precio** | ✅ SÍ — líneas 210k / 230k / 250k / outlet 119k + cupones | <$150k / $150k-$300k / >$300k | (calculado, no columna) |
| **Material** | ❌ NO | Cuero / Tela / Sintético / Mesh | `material VARCHAR(30)` |
| **Colección** | ✅ SÍ — SALE (outlet) / NEW / Tendencias | Temporada / Edición especial | `collection VARCHAR(50)` |

**Orden de búsqueda del cliente (Filo):** 1° talla → 2° marca

**Pregunta de cierre del bloque:**
> "¿Hay algo que tus clientes siempre te preguntan para decidir cuál llevar?"
> *(Eso también es un filtro — agrégualo a la tabla)*

---

## 📦 BLOQUE 3 — Datos de cada producto

> Define la estructura de la tabla `products` y si necesitamos `product_variants`.

| Pregunta | Respuesta | Impacto |
|----------|-----------|---------|
| ¿Tienes código/referencia propio para cada tenis? | SKU propio | Campo `sku` en BD |
| ¿Un mismo tenis viene en varios colores? | Sí → variantes | Si sí → tabla `product_variants` separada |
| ¿Cuántas fotos por producto puedes dar? | Normalmente 1 (a veces 2–3) | Diseño de galería |
| ¿Tienes fotos propias o usas las del proveedor? | ⏳ SIN RESPONDER | Define flujo de carga de imágenes |
| ¿Pones descripción o solo nombre + precio + talla? | Solo nombre + precio + talla | Campo `description TEXT` opcional |
| ¿Manejas precio lista y precio oferta al mismo tiempo? | Sí, en productos en oferta | Campo `price_sale` + `price_original` |
| ¿Los tenis tienen garantía? ¿Política de cambio? | ⏳ SIN RESPONDER | Sección legal / ficha de producto |

**La pregunta más importante de este bloque:**
> "¿Si el tenis Nike Air Max viene en blanco y en negro, ¿son dos productos diferentes o es el mismo con dos variantes?"

```
Si son PRODUCTOS SEPARADOS:
→ tabla products (simple)
  id | sku | name | color | price | stock...

Si son VARIANTES del mismo producto:
→ tabla products + tabla product_variants
  products: id | name | brand | category
  variants: id | product_id | color | hex | img | price | stock
```

---

## 🏪 BLOQUE 4 — Reglas del negocio

> Cómo se comporta la tienda según las decisiones comerciales de Filo.

| Pregunta | Respuesta | Qué define en código |
|----------|-----------|---------------------|
| ¿Producto agotado: lo escondo o lo muestro con badge "Agotado"? | Mostrar con badge "Agotado" + opción "Conseguirlo" | `show_out_of_stock BOOL` en config |
| ¿Haces pedidos por encargo? | Sí | Lógica "Pre-order" en checkout |
| ¿Los cupones aplican a todos los productos o puedes excluir marcas? | A todos los productos | Tabla `coupon_exclusions` |
| ¿Vendes solo en Medellín o a toda Colombia? | Toda Colombia | Calculadora de envío |
| ¿Tienes precio especial para clientes frecuentes? | No, mismo precio para todos | Sistema de roles / puntos |
| ¿Cuántos productos tienes ahora aproximadamente? | ~221 tenis (modelo+color) con stock, 1.410 unidades con talla + 1.471 outlet sin detallar (ver Hallazgos) | Plan de migración inicial |
| ¿Cuántos esperas tener en 6 meses? | ⏳ SIN RESPONDER | Escalabilidad de la BD |

---

## 📊 Hallazgos del Excel de inventario (Vendty, export 2026-10-01)

Archivo: `obsidian-central/Tienda-Tenis/assets/existencia_inventario_….xlsx`

| Dato | Valor |
|------|-------|
| Filas totales (cada fila = 1 talla de 1 modelo-color) | 11.518 (histórico) |
| Filas con stock > 0 | 573 |
| Modelos de tenis con stock | 152 |
| Modelo + color con stock (= productos configurables en Bagisto) | ~221 |
| Unidades con talla definida | 1.410 |
| Unidades outlet "VARIOS" sin modelo ni talla | 1.471 (119.000) + 315 niño outlet (100.000, "Plan separe") |
| Marcas con stock | Nike (dominante), Adidas, New Balance, On, Asics, Puma… |
| Otras categorías en Vendty | Tacones, ropa, zapatos, accesorios (hoy sin stock) |
| Formato del nombre en Vendty | `MODELO/MARCA/GÉNERO/TALLA GÉNERO/color` → se puede importar automático |

### ⚠️ Contradicciones a resolver con Filo

1. **Tallas:** Vendty guarda las tallas en **US** con medias (5,5 MUJER, 8,5 HOMBRE), no en EU. Rango con stock: mujer 5,5–8,5 US · hombre 7–11 US.
2. **Precios:** casi todo está a **135.000** en Vendty; Filo habló de líneas 210k/230k/250k. ¿Precio web distinto o Vendty desactualizado?
3. **Outlet:** 1.471 unidades sin modelo ni talla → no se pueden vender online hasta que se detallen.
4. **Niños:** hay un lote "tenis niño outlet" aunque dijo "solo adultos".
5. **Categorías:** ¿la web es solo tenis o también tacones/ropa/zapatos?

---

## ✅ DECISIONES TÉCNICAS (resultado del discovery 2026-10-01)

> En Bagisto no se crean columnas a mano: tallas, colores y filtros son **atributos**.
> Un tenis con colores y tallas = **producto configurable** con variantes hijas (cada una con su SKU y stock).

| Tema | Decisión | Por qué |
|------|----------|---------|
| Tallas | ✅ Respaldado por la guía de Filo (coincide con Vendty). Vendty usa US. Propuesta: stock por talla US (como Vendty) + mostrar EU vía tabla de conversión por género (CASO B) | Evita convertir el inventario al sincronizar con Vendty |
| Conversión EU/CO/US/cm | Tabla aparte solo para la **guía de tallas** (género, eu, co, us, cm) + foto de etiqueta | Es información para el cliente, no inventario |
| Género | Categorías Hombre / Mujer | Permite URLs indexables (/mujer, /hombre) → SEO |
| Variantes | Configurable: super-atributos `color` + `talla_eu` | Un mismo tenis en varios colores = 1 ficha |
| Filtros | talla_eu → marca → color → precio (filterable) | Orden que pidió Filo |
| Colecciones | Categorías SALE / NEW / Tendencias (un producto puede estar en varias) | Se gestionan desde el admin sin código |
| Precios | `price` + `special_price` nativo | Lista + oferta al mismo tiempo |
| Cupones | Cart rules nativas, aplican a todo | No hace falta tabla de exclusiones |
| Agotados | Mostrar con badge + botón "Conseguirlo" → WhatsApp con SKU y talla | Encargo sin lógica de pre-order (barato, dentro del alcance) |
| Ficha | Nombre, precio, talla, 1 foto WebP | Ligera → mejor LCP en móvil |
| Envío | Toda Colombia, cálculo automático | Ya confirmado 2026-09-30 |

## ⏳ Pendientes del discovery

- [x] Tabla de medidas de Filo recibida (CO/US/EU/cm) → vault `07_Recursos/Guía de tallas AMÉ` (completa, 11 filas)
- [x] Foto de etiqueta recibida (US 7 / EUR 40 / 25 cm = 37 hombre ✅) → vault `assets/etiqueta-talla-ame.webp`
- [x] Talla mín/máx: mujer 35–39 CO · hombre 37–42 CO (máx. 42 CO / 11 US)
- [ ] Garantía y política de cambios
- [ ] ¿Fotos propias o del proveedor?
- [x] Excel de inventario analizado (ver Hallazgos)
- [ ] Meta de productos a 6 meses
- [ ] Resultado reunión Vendty (API inventario/ventas) — 2026-10-01 3pm

---

## 📸 BLOQUE 5 — Activos que debe entregar Filo

> Esta lista se la entregas al final de la reunión. Es lo que te debe a ti.
> Sin esto no puedes avanzar en contenido real.

```
☐ Logo en PNG sin fondo (mínimo 400×400px)
☐ Fotos de cada local físico (mínimo 3 por local, buena luz)
☐ Número de WhatsApp del negocio (con código de país: 57...)
☐ Usuario exacto de Instagram
☐ Usuario exacto de Facebook
☐ Usuario exacto de TikTok (si tiene)
☐ Link de Google Business Profile (si tiene)
☐ Lista completa de marcas que maneja
☐ Lista de tallas disponibles (en el sistema que use)
☐ Mínimo 10 productos reales con:
   - Nombre del tenis
   - Marca
   - Precio de venta
   - Tallas disponibles y stock de cada una
   - Al menos 1 foto por producto
☐ Colores más comunes que maneja
```

---

## 🗂️ Cómo usar este archivo después de la reunión

1. Llenar la columna "Respuesta de Filo" en cada tabla durante o inmediatamente después de la reunión
2. Con el Bloque 1 respondido → definir el esquema de tallas en `01-arquitectura.md`
3. Con el Bloque 2 respondido → agregar la lista definitiva de filtros a `01-arquitectura.md`
4. Con el Bloque 3 respondido → decidir si usamos `products` simple o `products + variants`
5. Marcar este archivo como ✅ COMPLETADO cuando todas las columnas estén llenas
6. Ese día empieza la Fase 1 de desarrollo real

---

> Ver `04-pendientes.md` para el backlog completo.
> Ver `01-arquitectura.md` para las decisiones técnicas que resulten de este discovery.
