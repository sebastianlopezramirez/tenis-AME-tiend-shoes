<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Http\Controllers\CatalogExportController;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

/**
 * Misma protección que el resto del panel: 'web' (sesión, CSRF, $errors que el
 * layout del admin necesita internamente — faltaba esto en el primer intento y
 * daba error 500, detectado por la prueba de abajo) + sesión de admin + permiso
 * por rol (ver Config/acl.php) + sin caché. Ruta hermana de "Importaciones"
 * dentro de Configuraciones → Transferencia de datos.
 */
Route::group([
    'middleware' => ['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class],
    'prefix' => config('app.admin_url'),
], function () {
    Route::controller(CatalogExportController::class)
        ->prefix('settings/data-transfer/exportar-catalogo')
        ->group(function () {
            Route::get('', 'index')->name('admin.settings.data_transfer.exportar_catalogo.index');

            Route::get('descargar', 'download')->name('admin.settings.data_transfer.exportar_catalogo.download');
        });
});
