<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Parsing\ImportAnalyzer;
use Ame\VendtyImport\Parsing\ImportPlan;
use Maatwebsite\Excel\Facades\Excel;

/** Reads vendty-mini.xlsx as rows keyed by header, indexed by Excel row number. */
function miniRows(): array
{
    $sheet = Excel::toArray(new stdClass, __DIR__.'/../fixtures/vendty-mini.xlsx')[0];
    $header = array_shift($sheet);
    $rows = [];

    foreach ($sheet as $i => $values) {
        $rows[$i + 2] = array_combine($header, $values);
    }

    return $rows;
}

function analyzeMini(): ImportPlan
{
    return app(ImportAnalyzer::class)->analyze(
        miniRows(),
        sizes: ['5.5', '6.5', '7', '8', '8.5', '9.5', '10', '11'],
        colors: ['rojo', 'negro', 'gris', 'verde', 'blanco', 'beige', 'azul', 'cafe', 'amarillo', 'rosado', 'plateado'],
        brands: ['NIKE', 'ADIDAS', 'NEW BALANCE', 'ON', 'ASICS', 'PUMA'],
    );
}

it('groups by model + color + gender: 8 products, 9 variants (RF-09)', function () {
    $plan = analyzeMini();

    expect($plan->groups)->toHaveCount(8)
        ->and($plan->variantCount())->toBe(9)
        ->and($plan->unitCount())->toBe(13);

    $af1Men = $plan->group('Nike AF1 Clasico 2026 Blanco Completo – Hombre');

    expect($af1Men->variants)->toHaveCount(2)
        ->and(array_map(fn ($v) => $v->size, $af1Men->variants))->toBe(['8.5', '9.5'])
        ->and($plan->group('Nike AF1 Clasico 2026 Blanco Completo – Mujer')->variants)->toHaveCount(1);
});

it('applies the dictionary and resolves the filter color for each product (RF-06, RF-08)', function () {
    $plan = analyzeMini();

    expect($plan->group('Nike TN 2025 Negro Completo – Hombre')->brand)->toBe('NIKE')
        ->and($plan->group('Reebok Club C Blanco Verde – Hombre')->brand)->toBe('REEBOK')
        ->and($plan->group('Asics Gel Kayano Café Beige – Mujer')->filterColor)->toBe('cafe')
        ->and($plan->group('Nike DN 2025 Gris Morado – Unisex')->filterColor)->toBe('gris')
        ->and($plan->group('ON Cloud 5 Negro Blanco – Hombre')->variants[0]->price)->toBe(145000);
});

it('lists new brands and colors for the report (RF-08, RF-11)', function () {
    $plan = analyzeMini();

    expect($plan->newBrands)->toBe(['REEBOK'])
        ->and($plan->newColors)->toBe(['iris']);
});

it('rejects with row, code and reason; ignores the rest silently (RF-01, RF-07)', function () {
    $plan = analyzeMini();

    expect($plan->ignoredCount)->toBe(3)
        ->and(collect($plan->rejections)->map(fn ($r) => [$r->rowNumber, $r->code, $r->reason])->all())->toBe([
            [7, '90006', 'Sin marca'],
            [8, '90007', 'Código repetido en el archivo'],
            [9, '90007', 'Código repetido en el archivo'],
            [14, '90012', 'Talla fuera de escala (12)'],
            [15, '90013', 'Sin talla'],
        ]);
});

it('rejects a row without gender or color', function () {
    $base = ['Categoria' => 'TENIS', 'Codigo' => 1, 'Precio Venta' => 1, 'Unidades' => 1];
    $plan = app(ImportAnalyzer::class)->analyze([
        2 => $base + ['Producto' => 'X/NIKE//8 HOMBRE/negro'],
        3 => ['Codigo' => 2] + $base + ['Producto' => 'X/NIKE/NIÑO/8 NIÑO/negro'],
        4 => ['Codigo' => 3] + $base + ['Producto' => 'X/NIKE/HOMBRE/8 HOMBRE/'],
    ], sizes: ['8'], colors: ['negro'], brands: ['NIKE']);

    expect(collect($plan->rejections)->pluck('reason')->all())
        ->toBe(['Sin género', 'Género no reconocido (NIÑO)', 'Sin color'])
        ->and($plan->groups)->toBeEmpty();
});
