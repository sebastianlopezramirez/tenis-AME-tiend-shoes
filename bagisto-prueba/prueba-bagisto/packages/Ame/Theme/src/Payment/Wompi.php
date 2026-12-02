<?php

/*
 * AMÉ SHOW ROOM · Método de pago Wompi Colombia
 *
 * FLUJO (ver OnepageController::storeOrder):
 *   1. Bagisto llama Payment::getRedirectUrl($cart) ANTES de crear la orden.
 *   2. Si devuelve URL, el frontend Vue navega allí (cart sigue activo).
 *   3. WompiController::pay() crea la orden, desactiva el cart y muestra el widget.
 *   4. WompiController::returnFromWompi() verifica el pago con la API de Wompi.
 */

namespace Ame\Theme\Payment;

use Webkul\Payment\Payment\Payment as BasePayment;

class Wompi extends BasePayment
{
    /**
     * Código único del método — coincide con la clave en payment_methods config.
     */
    protected $code = 'wompi';

    /**
     * Override: lee el título de nuestro config (env) en vez de core_config (BD).
     * Esto evita tener que configurar el método desde el panel admin antes de probarlo.
     */
    public function getTitle(): string
    {
        return config('wompi.title', 'Wompi');
    }

    /**
     * Override: descripción desde config propio.
     */
    public function getDescription(): string
    {
        return config('wompi.description', 'Paga con tarjeta, PSE o Nequi');
    }

    /**
     * Override: disponibilidad desde .env (WOMPI_ACTIVE) y verificando que haya llave pública.
     * La clase base lee de core_config (tabla BD), que requiere panel admin.
     */
    public function isAvailable(): bool
    {
        return (bool) config('wompi.active', true)
            && ! empty(config('wompi.public_key'));
    }

    /**
     * URL a la que Bagisto redirige ANTES de crear la orden.
     * El cart sigue activo — WompiController::pay() se encarga de crear la orden.
     *
     * @return string
     */
    public function getRedirectUrl(): string
    {
        return route('ame.wompi.pay');
    }
}
