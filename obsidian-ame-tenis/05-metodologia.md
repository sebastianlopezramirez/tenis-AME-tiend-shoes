# 🧠 AME SHOW ROOM — Metodología de Trabajo

> Esta es la metodología que usamos en cada sesión con Claude.
> Cada cambio nuevo sigue los 4 pasos en orden. Sin saltarse ninguno.

---

## Los 4 Pasos

```
1. ENTENDER   ¿Qué vamos a crear y para qué sirve?
2. PENSAR     ¿Qué necesita ese archivo? ¿Qué problema resuelve?
3. ESCRIBIR   Línea por línea con explicación
4. VERIFICAR  ¿Funciona? ¿Tiene errores?
```

---

## Paso 1 — ENTENDER

Antes de tocar código, entender el problema real:
- ¿Qué ve el usuario ahora que está mal?
- ¿Qué debería ver después del cambio?
- ¿Tiene impacto en móvil o solo escritorio?
- ¿Afecta modo oscuro y modo luz?

Ejemplo: "El modo luz no funciona en iPhone"
→ No es CSS — es un bug de JavaScript que rompe todo el script.
→ iOS Safari lanza SecurityError en localStorage (modo privado).

---

## Paso 2 — PENSAR

Diseñar la solución antes de escribirla:
- ¿Qué archivo hay que modificar?
- ¿En qué línea exactamente?
- ¿Qué efectos secundarios puede tener?
- ¿Hay una forma más elegante?

Ejemplo: comillas JS rotas en innerHTML
→ Causa: \' en Python triple-quoted = ' sin backslash → SyntaxError
→ Solución elegante: template literals JS (backticks) — sin conflicto

---

## Paso 3 — ESCRIBIR

Estructura de cada patch script:

```python
SRC = 'ame-showroom-vXrY.html'
OUT = 'ame-showroom-vXrZ.html'

html = open(SRC).read()

# FIX 1 — descripción del fix
html = html.replace(OLD_CODE, NEW_CODE)

# FIX 2 — siguiente fix
html = html.replace(OLD_CODE_2, NEW_CODE_2)

open(OUT,'w').write(html)
```

Principios:
- 0 div tags — HTML semántico siempre
- Un token CSS = dos modos (no duplicar reglas)
- JavaScript sin dependencias externas
- Cada función tiene una sola responsabilidad

---

## Paso 4 — VERIFICAR

Cada patch incluye un diccionario de checks:

```python
checks = {
    '0 divs':      html.count('<div') == 0,
    'fix aplicado': 'texto_clave' in html,
}
# Todos deben ser True antes de continuar
```

También verificar:
- Tamaño del archivo (KB) — no crece sin razón
- Cargar en navegador y probar manualmente
- Probar en móvil iOS Safari específicamente
- Consola del navegador — 0 errores JS

---

## Workflow completo por sesión

```
INICIO → Leer resumen sesión anterior → Revisar archivo actual

Para cada fix:
  ENTENDER → PENSAR → ESCRIBIR → VERIFICAR
  Escribir patch_vXrZ.py → Ejecutar → Verificar checks
  Si falla → diagnosticar → corregir

DESPLIEGUE:
  1. cp al directorio de outputs
  2. SendUserFile (entrega al usuario)
  3. Artifact publish (URL persistente)
  4. device_commit_files (guardar en PC)

DOCUMENTAR:
  1. Actualizar 03-versiones.md
  2. Actualizar 04-pendientes.md
  3. Guardar lecciones aprendidas
```

---

## Lecciones acumuladas

| # | Lección | Versión |
|---|---------|---------|
| 1 | span necesita display:block para hacer de overlay | v3r3 |
| 2 | Verificar DOM dentro del bloque HTML correcto | v3r3 |
| 3 | iOS Safari private mode → localStorage = SecurityError | v3r5 |
| 4 | color-scheme CSS necesario para iOS | v3r5 |
| 5 | \' en Python triple-quoted → ' (no backslash) → bug JS | v3r5 |
| 6 | Template literals JS para onclick con parámetros string | v3r5 |
| 7 | Un SyntaxError JS rompe TODO el script | v3r5 |

---

> "Un bug que no detectamos en VERIFICAR, lo detecta el cliente en producción."
