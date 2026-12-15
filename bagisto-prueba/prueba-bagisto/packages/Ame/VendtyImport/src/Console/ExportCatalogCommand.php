<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Console;

use Ame\VendtyImport\Catalog\CatalogCsvExporter;
use Illuminate\Console\Command;

/**
 * php artisan ame:exportar-catalogo [archivo.csv]
 *
 * Saca TODO el catálogo real (marca, color, talla, categorías, precio, estado e
 * inventario por bodega) a un CSV con etiquetas en español, no IDs. Este archivo
 * es la plantilla que luego se edita en Excel y se vuelve a subir con
 * ame:importar-catalogo cuando llegue mercancía o cambie algo.
 */
class ExportCatalogCommand extends Command
{
    protected $signature = 'ame:exportar-catalogo
        {archivo? : Ruta del CSV a generar (por defecto storage/app/catalogo-FECHA.csv)}';

    protected $description = 'Exporta el catálogo completo a un CSV reutilizable como plantilla de actualización';

    public function handle(CatalogCsvExporter $exporter): int
    {
        $path = (string) ($this->argument('archivo') ?: storage_path('app/catalogo-'.now()->format('Y-m-d-His').'.csv'));

        $this->info("Exportando catálogo a: {$path}");

        $filas = $exporter->export($path);

        $this->info("Listo: {$filas} filas (una por talla/variante) escritas.");
        $this->line('Columnas: '.implode(', ', $exporter->headers()));

        return self::SUCCESS;
    }
}
