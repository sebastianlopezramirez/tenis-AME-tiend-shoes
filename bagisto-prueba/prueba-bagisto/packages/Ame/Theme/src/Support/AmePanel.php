<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Support;

/**
 * The single source of truth for Filo's admin role (Spec 003 · D1).
 *
 * The role migration writes these keys and the tests check them, so the role in production is
 * exactly the one decided on 2026-11-29: products, orders (view) and shipments (view, create).
 * Everything structural (configuration, appearance, categories, attributes…) stays with Sebastian.
 */
final class AmePanel
{
    public const ROLE_NAME = 'Operación AMÉ';

    public const ROLE_DESCRIPTION = 'Operación diaria de AMÉ: productos, pedidos y envíos.';

    /** Keys of Bagisto's ACL tree (packages/Webkul/Admin/src/Config/acl.php, Bagisto 2.4.14). */
    public const PERMISOS = [
        // Panel de inicio: ventas del día.
        'dashboard',

        // Productos: agregar, editar (precio, descripción, fotos, stock por local, Nuevo/Destacado, estado), copiar y eliminar.
        'catalog',
        'catalog.products',
        'catalog.products.create',
        'catalog.products.edit',
        'catalog.products.delete',
        'catalog.products.copy',

        // Pedidos web: solo verlos.
        'sales',
        'sales.orders',
        'sales.orders.view',

        // Envíos (Interrapidísimo): verlos y despachar.
        'sales.shipments',
        'sales.shipments.view',
        'sales.shipments.create',
    ];
}
