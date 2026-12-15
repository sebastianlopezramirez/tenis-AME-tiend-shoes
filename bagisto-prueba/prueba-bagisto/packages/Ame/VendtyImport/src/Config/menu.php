<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

/**
 * Se agrega como hermano de "Importaciones" dentro de Configuraciones → Transferencia
 * de datos (mismo 'key' con un segmento más, mismo patrón que usa Bagisto en su propio
 * packages/Webkul/Admin/src/Config/menu.php).
 */
return [
    [
        'key' => 'settings.data_transfer.exportar_catalogo',
        'name' => 'Exportar catálogo',
        'route' => 'admin.settings.data_transfer.exportar_catalogo.index',
        'sort' => 2,
        'icon' => '',
    ],
];
