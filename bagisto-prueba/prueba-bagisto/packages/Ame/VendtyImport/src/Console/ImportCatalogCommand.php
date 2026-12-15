<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Console;

use Ame\VendtyImport\Catalog\CatalogCsvImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * php artisan ame:importar-catalogo archivo.csv [--vista-previa]
 *
 * Lee el CSV generado por ame:exportar-catalogo (editado o no) y crea los
 * productos nuevos o actualiza los que ya existen. Todo o nada: si el archivo
 * tiene un problema (categoría desconocida, precio no numérico, etc.) no se
 * guarda absolutamente nada.
 */
class ImportCatalogCommand extends Command
{
    protected $signature = 'ame:importar-catalogo
        {archivo : Ruta del CSV (mismo formato que genera ame:exportar-catalogo)}
        {--vista-previa : Valida el archivo y muestra qué pasaría, sin guardar nada}';

    protected $description = 'Crea o actualiza productos desde un CSV de catálogo (marca, color, talla, categorías, precio, estado, inventario)';

    public function handle(CatalogCsvImporter $importer): int
    {
        $path = (string) $this->argument('archivo');

        if (! is_file($path)) {
            $this->error("No se encontró el archivo: {$path}");

            return self::FAILURE;
        }

        $rows = $this->leer($path);

        if (empty($rows)) {
            $this->error('El archivo está vacío o no tiene filas de datos.');

            return self::FAILURE;
        }

        $this->info(count($rows).' filas leídas. Validando...');

        $errores = $importer->validate($rows);

        if ($errores) {
            $this->error('No se importó nada. Se encontraron '.count($errores).' problema(s):');

            foreach ($errores as $error) {
                $this->line("  - {$error}");
            }

            return self::FAILURE;
        }

        $this->info('Archivo válido.');

        if ($this->option('vista-previa')) {
            $this->info('Vista previa: no se guardó nada en la base.');

            return self::SUCCESS;
        }

        try {
            // Todo en una transacción: si algo falla a mitad de camino, la base
            // queda exactamente como estaba antes de empezar.
            $resultado = DB::transaction(fn () => $importer->import($rows));
        } catch (Throwable $e) {
            $this->error('La importación falló: '.$e->getMessage());
            $this->error('No se guardó nada: la base quedó como estaba antes de importar.');

            return self::FAILURE;
        }

        $this->info("Productos nuevos: {$resultado['creados']}");
        $this->info("Productos actualizados: {$resultado['actualizados']}");
        $this->info("Tallas nuevas agregadas: {$resultado['variantesNuevas']}");

        return self::SUCCESS;
    }

    /** @return array<array<string,string>> una fila => encabezado => valor */
    private function leer(string $path): array
    {
        $handle = fopen($path, 'r');

        $primeraLinea = fgets($handle);
        // quita el BOM UTF-8 que Excel agrega al guardar, si está presente
        $primeraLinea = preg_replace('/^\xEF\xBB\xBF/', '', (string) $primeraLinea);
        $encabezados = str_getcsv($primeraLinea);

        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if ($data === [null]) {
                continue; // línea en blanco al final del archivo
            }

            $rows[] = array_combine($encabezados, array_pad($data, count($encabezados), ''));
        }

        fclose($handle);

        return $rows;
    }
}
