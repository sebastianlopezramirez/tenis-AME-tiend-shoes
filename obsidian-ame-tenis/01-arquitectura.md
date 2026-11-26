# 🏗️ AME SHOW ROOM — Arquitectura Técnica

## Stack

| Capa | Tecnología | Por qué |
|------|-----------|---------|
| Markup | HTML5 semántico | Sin div — accesibilidad + SEO |
| Estilos | CSS custom properties | Un token = dos modos automáticos |
| Lógica | Vanilla JS ES6+ | Cero dependencias, carga instantánea |
| Hosting | Archivo .html / claude.ai artifact | MVP sin costo |
| Futura BD | Laravel + MySQL | Control de inventario real |

---

## Token CSS B&W automático

```css
:root {
  color-scheme: light;
  --bg: #FDFAF5;
  --text: #1A1611;
}
:root[data-theme="dark"] {
  color-scheme: dark;
  --bg: #1A1611;
  --text: #F0E9DC;
}
```

var(--text) funciona en ambos modos. Botones, bordes, filtros → mismo token.

---

## iOS Safari fix

Bug: localStorage.getItem() lanza SecurityError en modo privado.
El script falla → data-theme="" → modo luz no funciona.

Fix:
```javascript
var t = '';
try { t = localStorage.getItem('ame_theme') || ''; } catch(e) { t = ''; }
```
Más color-scheme: light/dark en CSS para que iOS respete colores nativos.

---

## Logo sin fondo

```css
.nav__logo img { mix-blend-mode: multiply; }
[data-theme="dark"] .nav__logo img {
  mix-blend-mode: normal;
  filter: invert(1) brightness(.9);
}
```

---

## Estructura de datos PRODUCTS

```javascript
{
  id: 1, sku: 'AME-001', name: 'Air Force 1',
  brand: 'Nike', category: 'sneakers', gender: 'hombre',
  variants: [{
    color: 'Blanco / Rojo', hex: '#F0EEEC', img: 'shoe_blanco',
    sizes: { 38: 2, 39: 3, 40: 5 },
    price: 459000, badge: 'nuevo'
  }]
}
```

---

## Workflow de parches

```
patch_vXrZ.py
  1. Leer HTML fuente → string
  2. html.replace(OLD, NEW) x N cambios
  3. Escribir HTML destino
  4. Verificar checks dict → todos True
  5. html.count('<div') === 0
```
