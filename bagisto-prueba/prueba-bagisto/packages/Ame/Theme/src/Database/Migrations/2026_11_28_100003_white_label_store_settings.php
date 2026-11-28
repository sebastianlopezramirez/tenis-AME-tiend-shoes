<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002 · T19, RF-11)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two store settings Filo can also change in the admin panel:
 * - Channel logo text (Configuración › Canales › logo alt): Bagisto fell back to APP_NAME = "Bagisto".
 * - PayPal Smart Button off: AMÉ charges with Wompi; the button loaded PayPal's script on the checkout
 *   with partner id "Bagisto_Cart". Same as switching it off in Configuración › Ventas › Métodos de pago.
 * Reversible.
 */
return new class extends Migration
{
    private const PAYPAL = 'sales.payment_methods.paypal_smart_button.active';

    public function up(): void
    {
        DB::table('channel_translations')
            ->where('channel_id', DB::table('channels')->where('code', 'default')->value('id'))
            ->where(fn ($query) => $query->whereNull('logo_alt')->orWhere('logo_alt', ''))
            ->update(['logo_alt' => 'AMÉ SHOW ROOM']);

        DB::table('core_config')->where('code', self::PAYPAL)->delete();
        DB::table('core_config')->insert([
            'code' => self::PAYPAL, 'value' => '0', 'channel_code' => 'default', 'locale_code' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('channel_translations')->where('logo_alt', 'AMÉ SHOW ROOM')->update(['logo_alt' => null]);
        DB::table('core_config')->where('code', self::PAYPAL)->delete();
    }
};
