<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Reports;

use Ame\VendtyImport\Parsing\ImportPlan;
use Illuminate\Support\Facades\File;

/**
 * D14 · RF-07: CSV report for Sebastian / Filo. Separator ";" and UTF-8 BOM,
 * so Excel in Spanish (Colombia) opens it with a double click and shows the accents.
 */
class ImportReport
{
    public function write(ImportPlan $plan, string $sourceCode): string
    {
        $folder = config('ame-vendty.reports_path');
        File::ensureDirectoryExists($folder);

        $path = $folder.DIRECTORY_SEPARATOR.now()->format('Ymd-Hi')."-{$sourceCode}.csv";
        $handle = fopen($path, 'w');

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['Tipo', 'Fila', 'Código', 'Producto', 'Detalle'], ';');

        foreach ($plan->rejections as $rejection) {
            fputcsv($handle, ['Rechazada', $rejection->rowNumber, $rejection->code, $rejection->product, $rejection->reason], ';');
        }

        foreach ($plan->newBrands as $brand) {
            fputcsv($handle, ['Marca nueva', '', '', $brand, 'Se creará la opción en el atributo marca'], ';');
        }

        foreach ($plan->newColors as $color) {
            fputcsv($handle, ['Color nuevo', '', '', $color, 'Se creará la opción; asígnale su muestra de color'], ';');
        }

        fclose($handle);

        return $path;
    }
}
