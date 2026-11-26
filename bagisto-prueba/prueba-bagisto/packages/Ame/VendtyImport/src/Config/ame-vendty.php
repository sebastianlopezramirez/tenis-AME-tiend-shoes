<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Diccionario de correcciones (RF-06, D5).
 * Clave = como viene en Vendty (MAYÚSCULAS, sin tildes) · Valor = como debe quedar.
 * Para agregar una corrección: una línea nueva aquí. No hay que tocar código.
 */

return [

    'brands' => [
        'NKE' => 'NIKE',
        'REEBOOK' => 'REEBOK',
        'OFF' => 'OFF WHITE',
        'LV' => 'LOUIS VUITTON',
    ],

    // Colores: clave y valor en minúsculas, sin tildes.
    'colors' => [
        'plata' => 'plateado',
    ],

    // D14: carpeta de los reportes CSV (rechazos, marcas y colores nuevos).
    'reports_path' => storage_path('app/ame/reportes'),

];
