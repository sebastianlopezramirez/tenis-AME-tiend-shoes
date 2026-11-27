<?php

/*
 * AMÉ SHOW ROOM — Datos de contacto y textos del tema (Spec 002 · D10).
 * Lo que cambia entre pruebas y producción va en el .env; el resto se edita aquí.
 */

return [
    // Número de WhatsApp con indicativo, solo dígitos. Pruebas: el de Sebastian; producción: el de AMÉ.
    'whatsapp' => env('AME_WHATSAPP', '573137921336'),

    // Cuentas de Instagram, sin @ (RF-04).
    'instagram' => ['ame_show.room', 'ame_outlet.showroom'],

    // Cinta sobre el encabezado (RF-03).
    'ribbon' => 'Envíos a toda Colombia · El flete se paga al recibir',

    // Frase de marca: inicio y pie (RF-04, RF-05).
    'phrase' => 'Para que AMÉS cada par',
];
