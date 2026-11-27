<?php

/*
 * AMÉ SHOW ROOM · Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * D1: the default channel uses the "ame" theme. Data only — reverting puts Bagisto's
 * theme back: php artisan migrate:rollback --path=<this file>
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('channels')->where('code', 'default')->update(['theme' => 'ame']);
    }

    public function down(): void
    {
        DB::table('channels')->where('code', 'default')->update(['theme' => 'default']);
    }
};
