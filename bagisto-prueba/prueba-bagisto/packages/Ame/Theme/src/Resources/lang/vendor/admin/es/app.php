<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003 · T06, D5)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Only the admin texts AMÉ changes. Laravel merges this file over Bagisto's admin::app (es), so every other
 * text stays as Bagisto has it, and a Bagisto update does not erase these. Registered by the
 * translation.loader path in ThemeServiceProvider (same mechanism as vendor/shop).
 *
 * The year is ASKED to Laravel's clock, never written: this file is read again in each request, so the
 * footer says 2027 in 2027 with no code change (RF-07). now() (not date()) lets the test move the clock.
 */

$footer = 'Desarrollado por Sebastian Lopez Ramirez · © '.now()->year.' AMÉ SHOW ROOM · Derechos reservados';

return [
    // RF-07: "Desarrollado por Bagisto, un proyecto de código abierto de Webkul" → Sebastian's footer.
    'components' => [
        'layouts' => [
            'powered-by' => [
                'description' => $footer,          // panel (every page)
            ],
        ],
    ],

    'users' => [
        'sessions' => [
            'powered-by-description' => $footer,  // sign-in page (also 2FA verification)
        ],

        'forget-password' => [
            'create' => [
                'powered-by-description' => $footer,
            ],
        ],

        'reset-password' => [
            'powered-by-description' => $footer,
        ],
    ],

    // RF-10: the product status is a state ("Inactivo"), not a verb ("Desactivar"). Used by the status
    // column, its filter and the "Actualizar estado" mass action, always next to "Activo".
    'catalog' => [
        'products' => [
            'index' => [
                'datagrid' => [
                    'disable' => 'Inactivo',
                ],
            ],

            // T10: Bagisto's Spanish file has ":qty Cantidad" here (the English is "Product Image").
            'edit' => [
                'types' => [
                    'configurable' => [
                        'image-placeholder' => 'Imagen del producto',
                    ],
                ],
            ],
        ],
    ],
];
