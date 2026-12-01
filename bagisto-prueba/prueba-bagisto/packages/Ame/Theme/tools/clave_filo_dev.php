<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003 · T07/T10)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * DEVELOPMENT ONLY: gives Filo's test user a known password so a browser can sign in as Filo (screenshots,
 * the T10/T11 walk-through). In production Filo's user never has a known password (RF-02).
 *
 *   php packages/Ame/Theme/tools/clave_filo_dev.php <clave>    pone esa clave
 *   php packages/Ame/Theme/tools/clave_filo_dev.php quitar     vuelve a una clave que nadie conoce
 *
 * Refuses outside APP_ENV=local, and only touches the user of AME_FILO_EMAIL with the "Operación AMÉ" role.
 */

use Ame\Theme\Support\AmePanel;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

$base = dirname(__DIR__, 4);
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('local')) {
    fwrite(STDERR, "Solo corre en desarrollo (APP_ENV=local).\n");
    exit(1);
}

$arg = $argv[1] ?? '';
if ($arg === '') {
    fwrite(STDERR, "Uso: php clave_filo_dev.php <clave> | quitar\n");
    exit(1);
}

$email = Str::lower(trim((string) config('ame-theme.panel.filo_email')));
$roleId = DB::table('roles')->where('name', AmePanel::ROLE_NAME)->value('id');
$user = DB::table('admins')->where('email', $email)->where('role_id', $roleId)->first();

if ($email === '' || ! $user) {
    fwrite(STDERR, 'No hay usuario de Filo con el rol "'.AmePanel::ROLE_NAME."\" (AME_FILO_EMAIL).\n");
    exit(1);
}

$password = $arg === 'quitar' ? Str::random(64) : $arg;
DB::table('admins')->where('id', $user->id)->update(['password' => Hash::make($password), 'updated_at' => now()]);

echo $arg === 'quitar'
    ? "Clave de $email reemplazada por una que nadie conoce.\n"
    : "Clave de prueba puesta a $email (solo desarrollo).\n";
