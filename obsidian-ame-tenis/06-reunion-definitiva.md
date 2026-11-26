# 📋 AME SHOW ROOM — Reunión Definitiva

> Fecha: 2026-09-20 · Estado: **PROYECTO APROBADO ✅**

---

## 💰 Negocio cerrado

| Ítem | Valor |
|------|-------|
| Desarrollo inicial | **$2.000.000 COP** (pago único) |
| Hosting y dominio | **Cliente lo paga directamente** |
| Mantenimiento mensual | **$120.000 COP** (solo que funcione) |
| Actualizaciones / nuevas funciones | Se cotizan aparte cuando se pidan |

---

## 🎨 Referencia de diseño

**URL aprobada:** https://www.brokenchains.com.co

**Lo que le gustó al cliente:**
- Letra sencilla, sin adornos (sans-serif limpia)
- Diseño limpio y despejado, sin ruido visual
- **Modo blanco/luz como default** (dark mode opcional, no prioritario)
- Espacios en blanco generosos entre secciones

**Para nosotros esto significa:**
- Paleta: blanco `#FFFFFF` o crema `#FAFAFA` como fondo
- Tipografía: Inter, Montserrat o similar → sin serifas
- Grid: máximo 3-4 columnas en desktop, 2 en tablet, 1 en móvil
- Imágenes de producto grandes y centradas

---

## 🗂️ Funcionalidades confirmadas en reunión

### 1. Nav → Sección "Nuestros Locales"
- El cliente **aportará las fotos** de cada local
- Propósito: generar confianza y credibilidad
- Implementación: página o modal con galería de fotos de los puntos físicos
- Sin costo extra: se incluye en el desarrollo inicial

### 2. Sección: Lo más vendido / Tendencia
- Grid de productos con badge "🔥 Tendencia" o "⭐ Más vendido"
- Los productos se marcan desde el panel admin
- Aparece destacado en el inicio (above the fold si es posible)

### 3. Sección: Lo nuevo que llegó / Está por llegar
- Badge "NUEVO" en productos recientes (< 30 días desde que se agregaron)
- Badge "PRÓXIMAMENTE" para productos pre-cargados sin stock
- Permite generar expectativa antes de que llegue mercancía nueva

### 4. Registro de usuarios — la opción más económica
**Decisión: Google OAuth (Sign in with Google)**
- El cliente quiere que sea gratis o casi gratis de mantener
- Google OAuth = gratuito hasta ciertos límites
- Al registrarse: los datos caen a una **base de datos → exportable a Excel**
- Datos a capturar: nombre, email, teléfono (opcional), fecha de registro
- Herramienta: Laravel Socialite (Google) + exportación CSV/Excel desde admin

**Por qué mejora el negocio:**
- Lista de clientes para remarketing por WhatsApp / email
- No necesita gestionar contraseñas → menor fricción de registro
- Export a Excel = el cliente puede manejar su CRM sin software externo

### 5. Sistema de cupones
- Panel admin: crear cupón con código, descuento (% o valor fijo), vencimiento, límite de usos
- El cliente ingresa el código en el checkout → se aplica el descuento
- Ejemplos: `TENIS10` = 10% off, `PROMO50MIL` = $50.000 off
- Implementación: tabla `coupons` en BD + validación en checkout

---

## 📦 Información pendiente del cliente

> ⚠️ **El cliente debe enviar esto antes de continuar la fase de filtros y tallas**

- [ ] Lista completa de **tallas** que maneja (¿US? ¿EU? ¿ambas?)
- [ ] **Filtros** que quiere disponibles (marca, color, género, precio, etc.)
- [ ] Fotos de los **locales físicos** para la sección "Nuestros Locales"
- [ ] Número de **WhatsApp real** del negocio
- [ ] Logo real en PNG sin fondo
- [ ] Cuentas reales de redes sociales (Instagram, Facebook, TikTok)

---

## 🤖 Propuesta de Agente IA (evaluación de costo — DESACTIVADO por ahora)

> Idea: integrar un agente que ayude a los clientes a buscar opciones de tenis según sus preferencias.
> **Status: DESACTIVADO** — se cotiza como funcionalidad adicional cuando el cliente lo pida.

### Repo 1: laravel-codebase-mcp
**GitHub:** https://github.com/capevace/laravel-codebase-mcp

**Qué hace:**
- Servidor MCP (Model Context Protocol) que permite a Claude leer y entender el codebase de Laravel
- Le sirve a TI (desarrollador) para que Claude pueda navegar el proyecto sin tener que pegar código manualmente
- Es una herramienta de DESARROLLO, no de producción

**Costo para Sebastian:**
- Instalación: gratuita (npm/composer package)
- Operación: $0 — solo usa Claude Desktop que ya tienes
- Sin costo de API adicional
- **Conclusión: úsalo como herramienta de desarrollo. No hay costo.**

---

### Repo 2: LarAgent
**GitHub:** https://github.com/MaestroError/LarAgent

**Qué hace:**
- Paquete de Laravel para construir agentes de IA dentro de la aplicación
- El agente se integra en el sitio del cliente → el visitante le hace preguntas → el agente responde
- Ejemplo: "¿Tienen tenis Nike blancos talla 42?" → el agente busca en el catálogo y responde

**Costo de implementación (Sebastian):**
- Desarrollo: 4-8 horas de trabajo tuyo
- Cotización sugerida al cliente: **$500.000 – $800.000 COP** como add-on

**Costo de operación (mensual, estimado):**

| Proveedor LLM | Costo por 1M tokens | ~100 conversaciones/mes | ~500 conversaciones/mes |
|--------------|---------------------|------------------------|------------------------|
| Groq (gratis) | $0 (tier gratuito) | $0 | $0 (hasta límite) |
| Claude Haiku | $0.80/1M input | ~$0.05 – $0.15 | ~$0.25 – $0.75 |
| GPT-4o mini | $0.15/1M input | ~$0.03 – $0.08 | ~$0.15 – $0.40 |
| Gemini Flash | ~$0.075/1M input | ~$0.02 – $0.05 | ~$0.10 – $0.25 |

> **Estimado realista para una tienda pequeña en Medellín:**
> - Máximo 100-200 conversaciones/mes al inicio
> - Costo de LLM: **menos de $5.000 COP/mes**
> - Quien lo paga: el cliente (se incluye en el mantenimiento extendido)

**Estrategia recomendada:**
1. Desarrollar el agente pero dejarlo en rama `feature/ai-agent` (desactivado en producción)
2. Mostrarle el demo al cliente cuando pida más funcionalidades
3. Cotizar la activación: $500.000 – $800.000 COP (desarrollo) + $30.000/mes extra en mantenimiento
4. Usar **Groq** como proveedor inicial (gratuito para bajo volumen) para reducir costo al cliente

---

## 🗺️ Próximos pasos (orden sugerido)

1. **Ahora:** Esperar que el cliente envíe tallas, filtros y fotos de locales
2. **Fase 1:** Diseño visual inspirado en brokenchains.com.co (modo luz como default)
3. **Fase 2:** Sección "Nuestros Locales" + sección tendencias + sección nuevos
4. **Fase 3:** Backend Laravel — inventario, auth Google, sistema de cupones
5. **Fase 4 (opcional/cotizar):** Agente IA con LarAgent
