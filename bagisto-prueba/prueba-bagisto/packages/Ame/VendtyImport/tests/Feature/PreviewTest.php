<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->reports = sys_get_temp_dir().'/ame-reportes-'.uniqid();
    config(['ame-vendty.reports_path' => $this->reports]);
    AmeCatalog::seed();
});

afterEach(fn () => File::deleteDirectory($this->reports));

function previewMini($test)
{
    return $test->artisan('ame:importar-vendty', [
        'archivo' => dirname(__DIR__).'/fixtures/vendty-mini.xlsx',
        '--fuente' => 'default',
        '--vista-previa' => true,
    ]);
}

/** Row counts of every table the import could touch. */
function writableTablesSnapshot(): array
{
    return collect(['products', 'product_flat', 'product_inventories', 'product_attribute_values',
        'attribute_options', 'category_translations', 'ame_vendty_imports'])
        ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
}

it('shows what would be imported (RF-05)', function () {
    previewMini($this)
        ->expectsOutputToContain('Productos: 8')
        ->expectsOutputToContain('Variantes: 9')
        ->expectsOutputToContain('Unidades: 13')
        ->expectsOutputToContain('Filas ignoradas: 3')
        ->expectsOutputToContain('Filas rechazadas: 5')
        ->expectsOutputToContain('Marcas nuevas: REEBOK')
        ->expectsOutputToContain('Colores nuevos: iris')
        ->expectsOutputToContain('Vista previa: no se guardó nada')
        ->assertExitCode(0);
});

it('writes nothing in the database (RF-05, D15)', function () {
    $before = writableTablesSnapshot();

    previewMini($this)->assertExitCode(0);

    expect(writableTablesSnapshot())->toBe($before);
});

it('writes a CSV report Excel can open: rejections, new brands and new colors (RF-07, D14)', function () {
    previewMini($this)->assertExitCode(0);

    $files = File::files($this->reports);
    expect($files)->toHaveCount(1)
        ->and($files[0]->getFilename())->toMatch('/^\d{8}-\d{4}-default\.csv$/');

    $content = File::get($files[0]->getPathname());
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();

    $lines = array_map(fn ($l) => str_getcsv($l, ';'), array_filter(explode("\n", trim(substr($content, 3)))));

    expect($lines[0])->toBe(['Tipo', 'Fila', 'Código', 'Producto', 'Detalle'])
        ->and(array_slice($lines, 1))->toBe([
            ['Rechazada', '7', '90006', 'ADIDAS SAMBA 2026//MUJER/7 MUJER/negro blanco', 'Sin marca'],
            ['Rechazada', '8', '90007', 'NIKE TN 2025/NIKE/HOMBRE/11 HOMBRE/negro completo', 'Código repetido en el archivo'],
            ['Rechazada', '9', '90007', 'NIKE TN 2025/NIKE/HOMBRE/9,5 HOMBRE/negro completo', 'Código repetido en el archivo'],
            ['Rechazada', '14', '90012', 'NIKE AF1 CLASICO 2026/NIKE/HOMBRE/12 HOMBRE/blanco completo', 'Talla fuera de escala (12)'],
            ['Rechazada', '15', '90013', 'LOTE OUTLET/VARIOS/HOMBRE//varios', 'Sin talla'],
            ['Marca nueva', '', '', 'REEBOK', 'Se creará la opción en el atributo marca'],
            ['Color nuevo', '', '', 'iris', 'Se creará la opción; asígnale su muestra de color'],
        ]);
});
