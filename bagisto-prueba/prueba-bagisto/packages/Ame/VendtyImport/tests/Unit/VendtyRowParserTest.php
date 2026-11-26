<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Parsing\VendtyRow;
use Ame\VendtyImport\Parsing\VendtyRowParser;

/** Builds a row keyed by the Vendty header names, like the reader will deliver it. */
function vendtyRow(string $category, string $product, int $code, int $price, int $units): array
{
    return [
        'Almacen' => 'SHOW ROOM ', 'Categoria' => $category, 'Producto' => $product, 'Codigo' => $code,
        'Unidad' => 'unidad', 'Precio Compra' => 55000, 'Precio Venta' => $price, 'Unidades' => $units,
    ];
}

it('splits the Vendty product text into its five pieces', function () {
    $row = (new VendtyRowParser)->parse(
        vendtyRow('TENIS', ' NIKE AF1 CLASICO 2026/NIKE/HOMBRE/8,5 HOMBRE/blanco completo', 90001, 135000, 2), 2
    );

    expect($row)->toBeInstanceOf(VendtyRow::class)
        ->and($row->rowNumber)->toBe(2)
        ->and($row->code)->toBe('90001')
        ->and($row->model)->toBe('NIKE AF1 CLASICO 2026')
        ->and($row->brand)->toBe('NIKE')
        ->and($row->gender)->toBe('HOMBRE')
        ->and($row->size)->toBe('8.5')
        ->and($row->color)->toBe('blanco completo')
        ->and($row->price)->toBe(135000)
        ->and($row->units)->toBe(2);
});

it('turns the size text into the US code used by the size attribute', function (string $text, ?string $expected) {
    $row = (new VendtyRowParser)->parse(vendtyRow('TENIS', "X/NIKE/HOMBRE/{$text}/negro", 1, 1, 1), 2);

    expect($row->size)->toBe($expected);
})->with([
    'decimal comma' => ['8,5 HOMBRE', '8.5'],
    'whole number' => ['10 HOMBRE', '10'],
    'decimal point' => ['6.5 MUJER', '6.5'],
    'out of scale stays parsed' => ['12 HOMBRE', '12'],
    'no size' => ['', null],
    'not a number' => ['ÚNICA', null],
]);

it('trims extra spaces around and inside every piece', function () {
    $row = (new VendtyRowParser)->parse(
        vendtyRow('TENIS', '  ON CLOUD 5 / ON / HOMBRE / 9,5 HOMBRE / negro  blanco ', 90016, 145000, 1), 18
    );

    expect([$row->model, $row->brand, $row->gender, $row->size, $row->color])
        ->toBe(['ON CLOUD 5', 'ON', 'HOMBRE', '9.5', 'negro blanco']);
});

it('leaves missing pieces as null so the rejection step can explain why', function () {
    $parser = new VendtyRowParser;

    expect($parser->parse(vendtyRow('TENIS', ' ADIDAS SAMBA 2026//MUJER/7 MUJER/negro blanco', 1, 1, 1), 7)->brand)->toBeNull()
        ->and($parser->parse(vendtyRow('TENIS', ' LOTE OUTLET/VARIOS/HOMBRE//varios', 1, 1, 1), 15)->size)->toBeNull()
        ->and($parser->parse(vendtyRow('TENIS', 'SOLO MODELO', 1, 1, 1), 2)->gender)->toBeNull();
});

it('never keeps the purchase price', function () {
    $row = (new VendtyRowParser)->parse(vendtyRow('TENIS', 'X/NIKE/HOMBRE/8 HOMBRE/negro', 1, 135000, 1), 2);

    expect(property_exists($row, 'purchasePrice'))->toBeFalse()
        ->and(array_values((array) $row))->not->toContain(55000);
});

it('only lets TENIS rows with stock through (RF-01)', function () {
    $parser = new VendtyRowParser;
    $rows = require __DIR__.'/../fixtures/vendty-mini-rows.php';

    $importable = collect($rows)->filter(fn ($r) => $parser->isImportable(vendtyRow(...$r['data'])));

    expect($importable)->toHaveCount(14)
        ->and($importable->pluck('expect')->unique()->values()->all())->not->toContain('ignore');
});
