<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * D13 · RF-13: the freight is paid on delivery, so the weight is not used.
 * Configuration change (data only) made from packages/Ame — no Bagisto file is edited.
 *
 * Note: Bagisto still requires variants.*.weight in the configurable product form
 * (Webkul\Product\Type\Configurable::getTypeValidationRules) and creates variants with weight 0,
 * which satisfies that rule. Verified end to end in T17.
 *
 * If a Bagisto update marks weight as required again: php artisan migrate:refresh --path=<this file>
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('attributes')->where('code', 'weight')->update(['is_required' => 0]);
    }

    public function down(): void
    {
        DB::table('attributes')->where('code', 'weight')->update(['is_required' => 1]);
    }
};
