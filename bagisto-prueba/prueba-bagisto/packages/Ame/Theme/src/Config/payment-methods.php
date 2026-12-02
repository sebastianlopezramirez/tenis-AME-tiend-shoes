<?php

/*
 * AMÉ SHOW ROOM · Registro de métodos de pago propios
 *
 * Se mergea en el config 'payment_methods' (clave con underscore) que usa
 * Webkul\Payment\Payment::getPaymentMethods() para descubrir métodos activos.
 *
 * La estructura sigue el mismo formato de
 *   packages/Webkul/Payment/src/Config/payment-methods.php
 */

use Ame\Theme\Payment\Wompi;

return [
    'wompi' => [
        'class'            => Wompi::class,
        'code'             => 'wompi',
        'title'            => 'Wompi',
        'description'      => 'Paga con tarjeta, PSE o Nequi',
        'active'           => true,
        'generate_invoice' => false,
        'sort'             => 1,
    ],
];
