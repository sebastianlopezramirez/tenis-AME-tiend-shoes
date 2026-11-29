<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002 · T23, Fase 7, RF-11)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Social sign-in off (Facebook, X, Google, LinkedIn, GitHub). Bagisto's installer switches the five on
 * with no app keys, so the buttons on the login and sign-up pages only led to an error. Same as switching
 * them off in Configuración › Clientes › Ajustes › Inicio de sesión social. down() restores the installer value.
 */
return new class extends Migration
{
    private const FLAGS = ['enable_facebook', 'enable_twitter', 'enable_google', 'enable_linkedin', 'enable_github'];

    public function up(): void
    {
        $this->set('0');
    }

    public function down(): void
    {
        $this->set('1');
    }

    private function set(string $value): void
    {
        foreach (self::FLAGS as $flag) {
            DB::table('core_config')->updateOrInsert(
                ['code' => 'customer.settings.social_login.'.$flag, 'channel_code' => 'default'],
                ['value' => $value, 'locale_code' => null, 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }
};
