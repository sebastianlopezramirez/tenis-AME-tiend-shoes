<?php

/*
 * AMÉ SHOW ROOM — Textos de Bagisto reemplazados (Spec 002 · T19, RF-11).
 * Laravel los mezcla encima de packages/Webkul/Shop/src/Resources/lang/es/app.php: solo cambian
 * las claves de aquí; el resto sigue siendo la traducción de Bagisto.
 */

return [
    'checkout' => [
        'cart' => [
            'index' => [
                'cart' => 'Carrito | AMÉ SHOW ROOM',   // título, descripción y palabras clave del carrito
                'bagisto' => 'AMÉ SHOW ROOM',           // nombre accesible del enlace del logo
            ],
        ],
        'onepage' => [
            'index' => [
                'checkout' => 'Finalizar compra | AMÉ SHOW ROOM',
                'bagisto' => 'AMÉ SHOW ROOM',
            ],
        ],
    ],

    // T23 (Fase 7): login, registro, olvido y restablecer contraseña.
    'customers' => [
        'login-form' => [
            'bagisto' => 'AMÉ SHOW ROOM',
            'footer' => '© :current_year AMÉ SHOW ROOM · Envigado, Colombia',
        ],
        'signup-form' => [
            'bagisto' => 'AMÉ SHOW ROOM',
            'footer' => '© :current_year AMÉ SHOW ROOM · Envigado, Colombia',
        ],
        'forgot-password' => [
            'bagisto' => 'AMÉ SHOW ROOM',
            'footer' => '© :current_year AMÉ SHOW ROOM · Envigado, Colombia',
        ],
        'reset-password' => [
            'bagisto' => 'AMÉ SHOW ROOM',
            'footer' => '© :current_year AMÉ SHOW ROOM · Envigado, Colombia',
            'page-title' => 'Restablecer contraseña', // Bagisto no la trae en español: mostraba la clave cruda
        ],
    ],
];
