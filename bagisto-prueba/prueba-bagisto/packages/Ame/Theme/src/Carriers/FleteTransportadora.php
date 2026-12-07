<?php

/*
 * AMÉ SHOW ROOM · Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Método de envío personalizado para AMÉ SHOW ROOM.
 * El flete NO lo cobra la tienda — lo cobra la transportadora al momento de la entrega.
 * El sistema registra $0 de envío y el cliente paga el flete directamente al recibir.
 */

namespace Ame\Theme\Carriers;

use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Shipping\Carriers\AbstractShipping;

/**
 * Transportadora · Flete pago al recibir
 *
 * Este carrier siempre está disponible y cobra $0 en el sistema.
 * Se muestra como único método de envío en el checkout, eliminando
 * la selección de tarjetas (Tarifa Plana / Envío Gratis) que confunde al cliente.
 */
class FleteTransportadora extends AbstractShipping
{
    /**
     * Código del carrier. Debe coincidir con la clave en Config/carriers.php.
     * No cambiar una vez haya pedidos guardados en la base de datos.
     *
     * @var string
     */
    protected $code = 'transportadora';

    /**
     * Calcula la tarifa de envío para el carrito actual.
     *
     * Retorna un CartShippingRate con precio $0 porque el flete lo cobra
     * la transportadora al momento de la entrega — no la tienda.
     * Bagisto muestra method_title como el aviso al cliente en el checkout.
     *
     * @return \Webkul\Checkout\Models\CartShippingRate|false
     */
    public function calculate(): CartShippingRate|false
    {
        // Construimos la tarifa: price=0 porque el cobro va por fuera del sistema.
        $rate = new CartShippingRate();

        $rate->carrier       = 'transportadora';
        $rate->carrier_title = 'Envío con transportadora';
        $rate->method        = 'transportadora_estandar';

        // Este texto es el que ve el cliente en el resumen del checkout.
        $rate->method_title  = 'El valor del flete se paga directamente a la transportadora al momento de recibir tu pedido';

        $rate->price      = 0;
        $rate->base_price = 0;

        // Retornamos el objeto CartShippingRate (no $this).
        // Bagisto en Shipping.php::collectRates() espera el CartShippingRate.
        return $rate;
    }

    /**
     * Siempre disponible — no depende de configuración en BD ni de monto mínimo.
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return true;
    }
}
