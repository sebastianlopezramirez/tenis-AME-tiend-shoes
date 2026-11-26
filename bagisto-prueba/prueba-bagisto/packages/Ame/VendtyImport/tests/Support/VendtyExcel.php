<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Tests\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Writes a temporary Excel with the Vendty columns, for tests that need their own rows. */
class VendtyExcel
{
    public const HEADER = ['Almacen', 'Categoria', 'Producto', 'Codigo', 'Unidad', 'Precio Compra', 'Precio Venta',
        'Unidades', 'Valor inventario', 'Ubicación', 'Fecha Vencimiento', 'Descripcion', 'Proveedor'];

    /** @param  array<array{0: string, 1: int, 2: int, 3: int}>  $rows  [Producto, Codigo, Precio Venta, Unidades] */
    public static function write(array $rows, string $almacen = 'OUTLET'): string
    {
        $sheet = (new Spreadsheet)->getActiveSheet();
        $sheet->fromArray(self::HEADER, null, 'A1');

        foreach ($rows as $i => [$product, $code, $price, $units]) {
            $sheet->fromArray([$almacen, 'TENIS', $product, $code, 'unidad', 55000, $price, $units, 0, null, null, null, null], null, 'A'.($i + 2));
        }

        $path = sys_get_temp_dir().'/vendty-'.uniqid().'.xlsx';
        (new Xlsx($sheet->getParent()))->save($path);

        return $path;
    }
}
