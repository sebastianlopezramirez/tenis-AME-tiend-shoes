<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

use Maatwebsite\Excel\Facades\Excel;
use stdClass;

/**
 * D3: reads the first sheet of a Vendty "Existencia de inventario" export.
 * Rows come keyed by the original header names and indexed by Excel row number.
 */
class VendtyExcelReader
{
    public const REQUIRED_COLUMNS = ['Categoria', 'Producto', 'Codigo', 'Precio Venta', 'Unidades'];

    /** @return array{header: string[], rows: array<int, array>} */
    public function read(string $path): array
    {
        $sheet = Excel::toArray(new stdClass, $path)[0] ?? [];
        $header = array_map(fn ($title) => trim((string) $title), array_shift($sheet) ?? []);
        $rows = [];

        foreach ($sheet as $i => $values) {
            $rows[$i + 2] = array_combine($header, array_pad(array_slice($values, 0, count($header)), count($header), null));
        }

        return ['header' => $header, 'rows' => $rows];
    }

    /** @return string[] required columns missing from the header */
    public function missingColumns(array $header): array
    {
        return array_values(array_diff(self::REQUIRED_COLUMNS, $header));
    }
}
