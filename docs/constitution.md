---
tipo: constitucion
proyecto: AMÉ SHOW ROOM Sneakers
perfil: 1 (adaptado a Bagisto 2.4)
estado: aprobado
aprobado: 2026-11-24
---
# Constitución — AMÉ SHOW ROOM Sneakers

Cada principio se verifica con un SÍ/NO antes de cerrar una tarea.

1. **Stack:** Laravel 12 + Bagisto 2.4 + MySQL 8. Las páginas públicas propias usan Blade, HTML5 semántico, CSS3 nativo y JS vanilla; sin Bootstrap, jQuery ni Tailwind en código propio. El carrito y el checkout reutilizan los componentes Vue de Bagisto, con estilos AMÉ (decidido 2026-11-24). Código y nombres en inglés; textos al cliente y docs en español.
2. **La spec manda:** no se escribe código sin una spec aprobada en `specs/NNN/`. Si cambia el alcance, primero se cambia la spec.
3. **Separación y licencia:** todo el código propio vive en `packages/Ame/`. Nunca se edita `vendor/` ni el núcleo de Bagisto. Se conservan el `LICENSE` y los avisos de copyright de Bagisto (MIT).
4. **Tests como puerta:** una tarea solo está hecha si `php artisan test` pasa y `./vendor/bin/pint --test` no reporta errores.
5. **Datos:** hay un solo inventario, en Bagisto, con 2 fuentes (`default`, `outlet_ame`). La talla US es el código y la CO es la etiqueta. Precios en COP sin decimales. Zona horaria America/Bogota.
6. **Rendimiento y SEO:** en móvil, cada página pública logra Lighthouse ≥ 90, LCP < 2,5 s, CLS < 0,1 e INP < 200 ms. Cada página tiene title, description y un solo H1.
7. **Seguridad:** producción corre con `APP_DEBUG=false` y HTTPS, con CSRF y validación en servidor. Filo entra con un rol limitado. Todo cambio pasa por staging antes de llegar a producción.
8. **Diagnóstico bajo demanda:** los errores se guardan en `storage/logs` (un archivo diario) y los pagos en `pagos.log`. Cualquier falla se puede reproducir en local leyendo el log, sin monitoreo activo.
