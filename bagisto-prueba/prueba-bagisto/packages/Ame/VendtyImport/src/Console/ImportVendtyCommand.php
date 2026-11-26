<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Console;

use Ame\VendtyImport\Catalog\AttributeOptions;
use Ame\VendtyImport\Import\CatalogImporter;
use Ame\VendtyImport\Parsing\ImportAnalyzer;
use Ame\VendtyImport\Parsing\ImportPlan;
use Ame\VendtyImport\Parsing\VendtyExcelReader;
use Ame\VendtyImport\Reports\ImportReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * D2: php artisan ame:importar-vendty archivo.xlsx --fuente=default [--vista-previa]
 * Every check runs before anything is written; on failure the exit code is 1.
 */
class ImportVendtyCommand extends Command
{
    protected $signature = 'ame:importar-vendty
        {archivo : Ruta del Excel "Existencia de inventario" exportado de Vendty}
        {--fuente= : Código de la fuente de inventario destino (default, outlet_ame)}
        {--vista-previa : Muestra lo que se importaría, sin guardar nada}';

    protected $description = 'Importa una sola vez el inventario de tenis de un almacén de Vendty (Spec 001)';

    private const CATEGORIES = ['hombre', 'mujer'];

    public function handle(
        VendtyExcelReader $reader,
        ImportAnalyzer $analyzer,
        AttributeOptions $options,
        ImportReport $report,
        CatalogImporter $importer,
    ): int {
        $path = (string) $this->argument('archivo');

        if (! is_file($path)) {
            return $this->stop("No se encontró el archivo: {$path}");
        }

        $excel = $reader->read($path);

        if ($missing = $reader->missingColumns($excel['header'])) {
            return $this->stop('El archivo no parece un Excel de Vendty. Faltan columnas: '.implode(', ', $missing));
        }

        if (! $source = $this->source()) {
            return self::FAILURE;
        }

        if ($missing = $this->missingCategories()) {
            return $this->stop('Faltan las categorías: '.implode(', ', $missing).'. Créalas bajo Raíz antes de importar.');
        }

        // RF-04: one import per source. Checked before reading anything else; the unique index backs it up.
        $previous = DB::table('ame_vendty_imports')->where('inventory_source_id', $source->id)->first();
        $preview = (bool) $this->option('vista-previa');

        if ($previous && ! $preview) {
            $this->error("Ya se importó un Excel para la fuente {$source->code} el {$previous->created_at} ({$previous->file_name}).");

            return $this->stop('No se modificó nada.');
        }

        $this->info("Validación correcta: {$path} → fuente {$source->code} (".count($excel['rows']).' filas).');

        $this->log()->info('Inicio importación', [
            'archivo' => basename($path), 'fuente' => $source->code,
            'hash' => hash_file('sha256', $path), 'vista_previa' => $preview,
        ]);

        // D15: the same plan is shown in the preview and written by the import.
        $plan = $analyzer->analyze($excel['rows'], $options->sizes(), $options->colors(), $options->brands());

        $this->log()->info(sprintf('Plan: %d productos, %d variantes, %d unidades, %d rechazadas',
            count($plan->groups), $plan->variantCount(), $plan->unitCount(), count($plan->rejections)));

        $this->summary($plan, $report->write($plan, $source->code));

        if ($preview) {
            if ($previous) {
                $this->warn("Atención: esta fuente ya fue importada el {$previous->created_at}; la importación real será rechazada.");
            }

            $this->log()->info('Vista previa terminada: no se guardó nada');
            $this->info('Vista previa: no se guardó nada en la base.');

            return self::SUCCESS;
        }

        return $this->import($importer, $plan, $source, $path);
    }

    /** D8: everything in one transaction — products, new options and the import record, or nothing. */
    private function import(CatalogImporter $importer, ImportPlan $plan, object $source, string $path): int
    {
        $started = microtime(true);
        $progress = fn (int $done, int $total) => $this->line("  {$done}/{$total} productos · ".$this->seconds($started).' s');

        try {
            $result = DB::transaction(function () use ($importer, $plan, $source, $path, $progress) {
                $result = $importer->import($plan, $source, $progress);

                DB::table('ame_vendty_imports')->insert([
                    'inventory_source_id' => $source->id,
                    'file_name' => basename($path),
                    'file_hash' => hash_file('sha256', $path),
                    'products' => $result['products'],
                    'variants' => $result['variants'],
                    'units' => $result['units'],
                    'rejected' => count($plan->rejections),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return $result;
            });
        } catch (Throwable $e) {
            $this->log()->error('Importación revertida: '.$e->getMessage(), ['exception' => $e]);
            $this->error('La importación falló: '.$e->getMessage());
            $this->error('No se guardó nada: la base quedó como estaba antes de importar.');

            return self::FAILURE;
        }

        $this->log()->info(sprintf('Fin importación: %d productos, %d variantes, %d unidades en %s s',
            $result['products'], $result['variants'], $result['units'], $this->seconds($started)));

        $this->line('Duración total: '.$this->seconds($started).' s');
        $this->info("Importación completa: {$result['products']} productos, {$result['variants']} variantes, {$result['units']} unidades en {$source->name}.");
        $this->line('Los productos quedaron INACTIVOS: revisa los precios en el panel y actívalos (RF-03).');

        return self::SUCCESS;
    }

    /** RF-05: what will be imported, in the words of the spec. */
    private function summary(ImportPlan $plan, string $reportPath): void
    {
        $none = '(ninguna)';

        $this->newLine();
        $this->line('Productos: '.count($plan->groups));
        $this->line('Variantes: '.$plan->variantCount());
        $this->line('Unidades: '.$plan->unitCount());
        $this->line('Filas ignoradas: '.$plan->ignoredCount.' (otras categorías o sin stock)');
        $this->line('Filas rechazadas: '.count($plan->rejections));
        $this->line('Marcas nuevas: '.($plan->newBrands ? implode(', ', $plan->newBrands) : $none));
        $this->line('Colores nuevos: '.($plan->newColors ? implode(', ', $plan->newColors) : $none));
        $this->line("Reporte: {$reportPath}");
        $this->newLine();
    }

    /** RF-02: the destination source must be chosen explicitly and must exist. */
    private function source(): ?object
    {
        $available = DB::table('inventory_sources')->pluck('code')->implode(', ');
        $code = $this->option('fuente');

        if (! $code) {
            $this->stop("Indica la fuente con --fuente=. Disponibles: {$available}");

            return null;
        }

        $source = DB::table('inventory_sources')->where('code', $code)->first();

        if (! $source) {
            $this->stop("La fuente '{$code}' no existe. Disponibles: {$available}");
        }

        return $source;
    }

    /** D12: products go to Hombre / Mujer; both must exist before importing. */
    private function missingCategories(): array
    {
        $existing = DB::table('category_translations')->whereIn('slug', self::CATEGORIES)->pluck('slug')->all();

        return array_values(array_diff(self::CATEGORIES, $existing));
    }

    private function stop(string $message): int
    {
        $this->log()->warning('Importación detenida: '.$message);
        $this->error($message);

        return self::FAILURE;
    }

    /** D14: storage/logs/importador-vendty.log */
    private function log(): LoggerInterface
    {
        return Log::channel('ame-vendty');
    }

    /** "12,3" — Colombian decimal comma. */
    private function seconds(float $started): string
    {
        return number_format(microtime(true) - $started, 1, ',', '.');
    }
}
