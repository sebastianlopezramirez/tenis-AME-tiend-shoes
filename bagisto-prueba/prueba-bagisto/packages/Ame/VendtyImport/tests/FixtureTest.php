<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Maatwebsite\Excel\Facades\Excel;

/*
 * vendty-mini.xlsx — expected totals (detail per row in fixtures/vendty-mini-rows.php):
 *   17 rows · 9 import · 3 ignore (ROPA, 0 units, PLAN SEPARE) · 5 reject (no brand, 2× repeated code, size 12, no size)
 *   9 imported variants → 8 products:
 *     AF1 blanco completo Hombre (2 sizes) · AF1 blanco completo Mujer · TN negro completo Hombre (NKE→NIKE)
 *     Reebok Club C blanco verde Hombre (new brand) · DN gris morado Unisex · NB 530 iris Mujer (new color)
 *     Asics Gel Kayano café beige Mujer · ON Cloud 5 negro blanco Hombre (145.000)
 */

function vendtyMiniPath(): string
{
    return __DIR__.'/fixtures/vendty-mini.xlsx';
}

it('opens vendty-mini.xlsx with the same columns as the Vendty export', function () {
    $sheet = Excel::toArray(new stdClass, vendtyMiniPath())[0];

    expect($sheet[0])->toBe(['Almacen', 'Categoria', 'Producto', 'Codigo', 'Unidad', 'Precio Compra',
        'Precio Venta', 'Unidades', 'Valor inventario', 'Ubicación', 'Fecha Vencimiento', 'Descripcion', 'Proveedor']);
});

it('has one row per documented case', function () {
    $sheet = Excel::toArray(new stdClass, vendtyMiniPath())[0];
    $rows = require __DIR__.'/fixtures/vendty-mini-rows.php';

    expect(count($sheet) - 1)->toBe(count($rows))->toBe(17);

    $byExpect = collect($rows)->countBy('expect');

    expect($byExpect['import'])->toBe(9)
        ->and($byExpect['ignore'])->toBe(3)
        ->and($byExpect['reject'])->toBe(5);
});
