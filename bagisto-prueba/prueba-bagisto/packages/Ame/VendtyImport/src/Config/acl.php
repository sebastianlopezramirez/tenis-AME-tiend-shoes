<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

/**
 * Permiso por rol para ver/usar el botón de exportar catálogo. Se controla igual
 * que cualquier otra pantalla del panel, desde Configuraciones → Usuarios → Roles.
 */
return [
    [
        'key' => 'settings.data_transfer.exportar_catalogo',
        'name' => 'Exportar catálogo',
        'route' => [
            'admin.settings.data_transfer.exportar_catalogo.index',
            'admin.settings.data_transfer.exportar_catalogo.download',
        ],
        'sort' => 2,
    ],
];
