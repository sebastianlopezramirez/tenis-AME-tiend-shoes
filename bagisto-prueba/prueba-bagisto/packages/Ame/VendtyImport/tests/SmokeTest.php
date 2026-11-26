<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Providers\VendtyImportServiceProvider;
use Illuminate\Support\Facades\DB;

it('runs against the isolated test database, never the development one', function () {
    expect(app()->environment())->toBe('testing')
        ->and(DB::connection()->getDatabaseName())->toBe('prueba_bagisto_test');
});

it('loads the Vendty importer service provider', function () {
    expect(app()->providerIsLoaded(VendtyImportServiceProvider::class))->toBeTrue();
});
