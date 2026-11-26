<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Builds vendty-mini.xlsx: a tiny copy of the Vendty "Existencia de inventario"
 * export with one row per case the importer must handle.
 * Run from the Bagisto root: php packages/Ame/VendtyImport/tests/fixtures/build-vendty-mini.php
 */

require __DIR__.'/../../../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$header = ['Almacen', 'Categoria', 'Producto', 'Codigo', 'Unidad', 'Precio Compra', 'Precio Venta',
    'Unidades', 'Valor inventario', 'Ubicación', 'Fecha Vencimiento', 'Descripcion', 'Proveedor'];

// [Categoria, Producto, Codigo, Precio Venta, Unidades]  — Precio Compra is always 55000.
$rows = require __DIR__.'/vendty-mini-rows.php';

$sheet = (new Spreadsheet)->getActiveSheet();
$sheet->setTitle('Existencia de inventario');
$sheet->fromArray($header, null, 'A1');

foreach ($rows as $i => $row) {
    [$category, $product, $code, $price, $units] = $row['data'];

    $sheet->fromArray([
        'SHOW ROOM ', $category, $product, $code, 'unidad', 55000, $price,
        $units, $units * 55000, null, null, null, null,
    ], null, 'A'.($i + 2));
}

(new Xlsx($sheet->getParent()))->save(__DIR__.'/vendty-mini.xlsx');

echo 'vendty-mini.xlsx: '.count($rows).' filas'.PHP_EOL;
