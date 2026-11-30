<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003 · T03, D2, RF-02)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Support\FiloAccount;
use Illuminate\Database\Migrations\Migration;

/**
 * Filo's admin user, when AME_FILO_EMAIL is set at deploy time. If the e-mail arrives later, the same
 * rules run with `php artisan ame:usuario-filo`. Rules and safety: Ame\Theme\Support\FiloAccount.
 */
return new class extends Migration
{
    public function up(): void
    {
        FiloAccount::ensure();
    }

    public function down(): void
    {
        FiloAccount::remove();
    }
};
