<?php

/*
 * AMÉ SHOW ROOM · Configuración de métodos de envío
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Solo se usa el carrier propio de AMÉ (FleteTransportadora).
 * Los carriers nativos de Bagisto (free_shipping, flatrate) se desactivan
 * en ThemeServiceProvider para que no aparezcan en el checkout.
 */

return [
    /*
     * Flete Transportadora — método único de envío de AMÉ SHOW ROOM.
     * El cliente paga el flete directamente a la transportadora al recibir.
     * El sistema registra $0 y la selección es automática (único método).
     */
    'transportadora' => [
        'code'        => 'transportadora',
        'title'       => 'Envío con transportadora',
        'description' => 'El valor del flete se paga directamente a la transportadora al momento de recibir tu pedido.',
        'active'      => true,
        'class'       => \Ame\Theme\Carriers\FleteTransportadora::class,
    ],
];
