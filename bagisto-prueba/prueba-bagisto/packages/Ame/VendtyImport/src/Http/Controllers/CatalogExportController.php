<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Http\Controllers;

use Ame\VendtyImport\Catalog\CatalogCsvExporter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\Http\Controllers\Controller;

/**
 * Botón "Exportar catálogo" en el panel: lo mismo que ame:exportar-catalogo por
 * consola, pero con un clic y descarga directa, sin necesitar SSH.
 */
class CatalogExportController extends Controller
{
    /** Pantalla con el botón de descarga. */
    public function index()
    {
        return view('ame-vendty::admin.catalog.export');
    }

    /** Genera el CSV en el momento y lo entrega como descarga; se borra del servidor justo después. */
    public function download(CatalogCsvExporter $exporter): BinaryFileResponse
    {
        $path = storage_path('app/catalogo-ame-showroom-'.now()->format('Y-m-d-His').'.csv');

        $exporter->export($path);

        return response()->download($path, 'catalogo-ame-showroom.csv')->deleteFileAfterSend(true);
    }
}
