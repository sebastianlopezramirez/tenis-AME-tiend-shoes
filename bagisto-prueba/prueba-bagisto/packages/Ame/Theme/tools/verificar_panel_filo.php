<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Webkul\User\Models\Admin;

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003 · T04)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Real check of what Filo and Sebastian get in the admin panel: one fresh application per request, like
 * production (php-fpm), on the DEVELOPMENT database. Read-only GETs, nothing is saved, no password used.
 *
 *   php packages/Ame/Theme/tools/verificar_panel_filo.php
 *
 * Needs Filo's user (AME_FILO_EMAIL in .env + migrations or `php artisan ame:usuario-filo`).
 * Refuses to run outside APP_ENV=local.
 */

$base = dirname(__DIR__, 4);
require $base.'/vendor/autoload.php';

/** Boots a fresh application with the given admin signed in, and returns [app, kernel]. */
function freshApp(string $base, ?Closure $user): array
{
    $app = require $base.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);

    if ($user) {
        $app->booted(fn () => $app['auth']->guard('admin')->setUser($user()));
    }

    return [$app, $kernel];
}

[$app] = freshApp($base, null);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! $app->environment('local')) {
    fwrite(STDERR, "Solo corre en desarrollo (APP_ENV=local).\n");
    exit(1);
}

$filoEmail = Str::lower(trim((string) config('ame-theme.panel.filo_email')));
$productId = DB::table('products')->whereNull('parent_id')->value('id');
$orderId = DB::table('orders')->value('id');

$users = [
    'filo' => fn () => Admin::where('email', $filoEmail)->firstOrFail(),
    'all' => fn () => Admin::whereHas('role', fn ($q) => $q->where('permission_type', 'all'))->firstOrFail(),
];

$uris = array_filter([
    '/admin/dashboard', '/admin/catalog/products', $productId ? '/admin/catalog/products/edit/'.$productId : null,
    '/admin/catalog/categories/tree?channel=default', '/admin/sales/orders',
    $orderId ? '/admin/sales/orders/view/'.$orderId : null, '/admin/sales/shipments',
    '/admin/configuration', '/admin/settings/users', '/admin/catalog/categories', '/admin/help',
]);

$problems = 0;

foreach ($users as $who => $user) {
    foreach ($uris as $uri) {
        [, $kernel] = freshApp($base, $user);
        $request = Request::create('http://localhost'.$uri, 'GET', [], [], [],
            ['HTTP_ACCEPT' => str_contains($uri, '/tree') ? 'application/json' : 'text/html']);
        $response = $kernel->handle($request);
        $status = $response->getStatusCode();
        $vite = str_contains((string) $response->getContent(), 'Unable to locate file in Vite manifest');
        $problems += ($status >= 500 || $vite) ? 1 : 0;
        echo str_pad($who, 5).' '.str_pad($uri, 50).' → '.$status.($vite ? ' · ERROR VITE' : '').PHP_EOL;
        $kernel->terminate($request, $response);
    }
}

echo PHP_EOL.($problems ? "$problems con error (500 o Vite)" : 'sin errores 500 ni de Vite').PHP_EOL;
exit($problems ? 1 : 0);
