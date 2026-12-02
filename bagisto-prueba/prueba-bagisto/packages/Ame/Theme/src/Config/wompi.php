<?php

/*
 * AMÉ SHOW ROOM · Pasarela Wompi Colombia
 * Nunca exponer prv_* ni eventos_* al frontend.
 * Las keys vienen del .env — nunca en VCS.
 */

return [

    // ── Identidad del método en Bagisto ──────────────────────────────────────
    'code'        => 'wompi',
    'title'       => 'Wompi',
    'description' => 'Paga con tarjeta de crédito, débito, PSE o Nequi',
    'active'      => env('WOMPI_ACTIVE', true),
    'sort'        => 1,

    // ── Credenciales (nunca comprometer al VCS) ───────────────────────────────
    'public_key'    => env('WOMPI_PUBLIC_KEY'),
    'private_key'   => env('WOMPI_PRIVATE_KEY'),
    'integrity_key' => env('WOMPI_INTEGRITY_KEY'),
    'events_key'    => env('WOMPI_EVENTS_KEY'),

    // ── Ambiente ──────────────────────────────────────────────────────────────
    'sandbox' => env('WOMPI_SANDBOX', true),

    // ── URLs según ambiente ───────────────────────────────────────────────────
    'widget_url' => 'https://checkout.wompi.co/widget.es.js',   // igual en sandbox y producción

    'api_url' => [
        'sandbox'    => 'https://sandbox.wompi.co/v1',
        'production' => 'https://production.wompi.co/v1',
    ],
];
