<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->reports = sys_get_temp_dir().'/ame-reportes-'.uniqid();
    config(['ame-vendty.reports_path' => $this->reports]);
    AmeCatalog::seed();
    $this->mini = dirname(__DIR__).'/fixtures/vendty-mini.xlsx';
});

afterEach(fn () => File::deleteDirectory($this->reports));

function importMini($test, string $source = 'default')
{
    return $test->artisan('ame:importar-vendty', ['archivo' => $test->mini, '--fuente' => $source]);
}

function catalogSnapshot(): array
{
    return [
        'products' => DB::table('products')->count(),
        'options' => DB::table('attribute_options')->count(),
        'inventories' => DB::table('product_inventories')->count(),
        'imports' => DB::table('ame_vendty_imports')->count(),
    ];
}

it('imports the file and records it (RF-04, D9)', function () {
    $sourceId = DB::table('inventory_sources')->where('code', 'default')->value('id');

    importMini($this)
        ->expectsOutputToContain('Importación completa: 8 productos, 9 variantes, 13 unidades')
        ->assertExitCode(0);

    $record = DB::table('ame_vendty_imports')->where('inventory_source_id', $sourceId)->first();

    expect($record)->not->toBeNull()
        ->and($record->file_name)->toBe('vendty-mini.xlsx')
        ->and($record->file_hash)->toBe(hash_file('sha256', $this->mini))
        ->and([(int) $record->products, (int) $record->variants, (int) $record->units, (int) $record->rejected])->toBe([8, 9, 13, 5]);
});

it('refuses a second import to the same source and changes nothing (RF-04)', function () {
    importMini($this)->assertExitCode(0);
    $after = catalogSnapshot();

    importMini($this)
        ->expectsOutputToContain('Ya se importó un Excel para la fuente default')
        ->expectsOutputToContain('No se modificó nada')
        ->assertExitCode(1);

    expect(catalogSnapshot())->toBe($after);
});

it('rolls everything back when something fails halfway, new options included (D8)', function () {
    $before = catalogSnapshot();
    $updates = 0;

    Event::listen('catalog.product.update.after', function () use (&$updates) {
        if (++$updates === 3) {
            throw new RuntimeException('falla forzada en el tercer producto');
        }
    });

    importMini($this)
        ->expectsOutputToContain('La importación falló: falla forzada en el tercer producto')
        ->expectsOutputToContain('No se guardó nada')
        ->assertExitCode(1);

    expect(catalogSnapshot())->toBe($before)
        ->and(DB::table('attribute_options')->where('admin_name', 'REEBOK')->exists())->toBeFalse();
});

it('still allows the preview after the source was imported, with a warning', function () {
    importMini($this)->assertExitCode(0);

    $this->artisan('ame:importar-vendty', ['archivo' => $this->mini, '--fuente' => 'default', '--vista-previa' => true])
        ->expectsOutputToContain('Atención: esta fuente ya fue importada')
        ->assertExitCode(0);
});
