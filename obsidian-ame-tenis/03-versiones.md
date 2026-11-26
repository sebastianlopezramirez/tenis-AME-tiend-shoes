# 📋 AME SHOW ROOM — Historial de Versiones

## v3r5 — Septiembre 2026 ← ACTUAL
Archivo: ame-showroom-v3r5.html (365 KB) | Checks: 13/13 | divs: 0

### Cambios
- FIX iOS Safari: localStorage con try/catch + color-scheme CSS
- Logo sin fondo: mix-blend-mode:multiply (luz) + invert(1) (oscuro)
- Botón compartir: Web Share API + fallback WhatsApp por producto
- Drawer dinámico: Subcategoría | Color (puntos) | Talla | Marca
- Cascada filtros: cambiar Categoría resetea Subcategoría+Color+Talla

### Bug corregido en v3r5b
Problema: renderDrawerFilters() tenía comillas JS rotas.
Causa: \'  en Python triple-quoted string → ' simple → SyntaxError JS → todo el script falla.
Fix: reescribir con template literals JS (backticks).

---

## v3r4 — Agosto 2026
Archivo: ame-showroom-v3r4.html (357.7 KB) | Checks: 12/12 | divs: 0

### Cambios
- Redes sociales (GMB/IG/FB) siempre visibles en el nav
- Volver debajo del banner carrusel (lado izquierdo)
- Círculos quick-add negros con var(--text)
- Filtros blanco/negro según modo con var(--text)
- Drawer informativo muestra categoría/género activo

---

## v3r3 — Agosto 2026
Archivo: ame-showroom-v3r3.html (355.2 KB) | Checks: 11/11 | divs: 0

### Cambios
- Precio verde (--price: #22C55E) para más intención de venta
- Botón agregar negro (--btn-add: #111)
- Drawer lateral derecho con filtros + redes sociales
- Nav reordenado: Logo → Redes → Cart → Theme → Hamburger

### Bug corregido
Overlay del drawer usaba div → cambiado a span con display:block

---

## Lecciones aprendidas

| Versión | Lección |
|---------|---------|
| v3r3 | span necesita display:block para actuar como overlay |
| v3r3 | Verificar orden DOM dentro del bloque HTML correcto |
| v3r5 | iOS Safari private mode → localStorage lanza SecurityError |
| v3r5 | color-scheme CSS necesario para que iOS respete el tema |
| v3r5 | \' en Python triple-quoted = ' simple → bug JS silencioso |
| v3r5 | Template literals JS son la solución para onclick con strings |
| v3r5 | Un SyntaxError JS rompe TODO el script → nada funciona |
