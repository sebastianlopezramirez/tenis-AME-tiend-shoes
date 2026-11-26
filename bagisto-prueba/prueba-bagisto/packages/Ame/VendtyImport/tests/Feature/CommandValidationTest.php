<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\DB;

function miniXlsx(): string
{
    return dirname(__DIR__).'/fixtures/vendty-mini.xlsx';
}

it('stops when the file does not exist', function () {
    $this->artisan('ame:importar-vendty', ['archivo' => 'no-existe.xlsx', '--fuente' => 'default'])
        ->expectsOutputToContain('No se encontró el archivo')
        ->assertExitCode(1);
});

it('stops when the file is not a Vendty export', function () {
    $csv = tempnam(sys_get_temp_dir(), 'ame').'.csv';
    file_put_contents($csv, "Nombre,Precio\nCamisa,10\n");

    $this->artisan('ame:importar-vendty', ['archivo' => $csv, '--fuente' => 'default'])
        ->expectsOutputToContain('Faltan columnas: Categoria, Producto, Codigo, Precio Venta, Unidades')
        ->assertExitCode(1);

    unlink($csv);
});

it('stops when the inventory source does not exist (RF-02)', function () {
    $this->artisan('ame:importar-vendty', ['archivo' => miniXlsx(), '--fuente' => 'bodega_x'])
        ->expectsOutputToContain("La fuente 'bodega_x' no existe")
        ->assertExitCode(1);
});

it('asks for the source when --fuente is missing (RF-02)', function () {
    $this->artisan('ame:importar-vendty', ['archivo' => miniXlsx()])
        ->expectsOutputToContain('Indica la fuente con --fuente=')
        ->assertExitCode(1);
});

it('stops when the Hombre / Mujer categories are missing (D12)', function () {
    AmeCatalog::category('hombre', 'Hombre');

    $this->artisan('ame:importar-vendty', ['archivo' => miniXlsx(), '--fuente' => 'default'])
        ->expectsOutputToContain('Faltan las categorías: mujer')
        ->assertExitCode(1);
});

it('passes the checks and writes nothing in preview', function () {
    config(['ame-vendty.reports_path' => sys_get_temp_dir().'/ame-reportes-test']);
    AmeCatalog::category('hombre', 'Hombre');
    AmeCatalog::category('mujer', 'Mujer');
    $productsBefore = DB::table('products')->count();

    $this->artisan('ame:importar-vendty', ['archivo' => miniXlsx(), '--fuente' => 'default', '--vista-previa' => true])
        ->expectsOutputToContain('Validación correcta')
        ->assertExitCode(0);

    expect(DB::table('products')->count())->toBe($productsBefore);
});
