<?php

/*
 * AMÉ SHOW ROOM — Spec 002 · T19 (RF-11).
 * La vista del checkout de Bagisto pide 'shop::checkout.onepage.index.bagisto' (le falta "app.")
 * y mostraba la clave cruda en el aria-label. Esta línea le da un texto real.
 */

return [
    'onepage' => [
        'index' => [
            'bagisto' => 'AMÉ SHOW ROOM',
        ],
    ],
];
