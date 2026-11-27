<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002 · T09, RF-08)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Colombian price format in the whole store: "$ 230.000" instead of "230.000,00 $".
 * Uses Bagisto's own currency settings (Webkul\Core\Concerns\CurrencyFormatter), so the
 * product page, cart, checkout, e-mails and invoices all agree. Same as editing the
 * currency in Admin › Settings › Currencies. Reversible.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('currencies')->where('code', 'COP')->update([
            'decimal' => 0,
            'group_separator' => '.',
            'decimal_separator' => ',',
            'currency_position' => 'left_with_space',
        ]);
    }

    public function down(): void
    {
        DB::table('currencies')->where('code', 'COP')->update([
            'decimal' => 2,
            'group_separator' => ',',
            'decimal_separator' => '.',
            'currency_position' => null,
        ]);
    }
};
