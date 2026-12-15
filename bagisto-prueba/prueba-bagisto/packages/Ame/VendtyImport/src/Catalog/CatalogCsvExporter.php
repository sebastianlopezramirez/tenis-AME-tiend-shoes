<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Catalog;

use Illuminate\Support\Facades\DB;
use Webkul\Product\Models\Product;

/**
 * Exporta TODO el catálogo real (no solo lo que trae el grid de Productos del panel,
 * que no tiene marca/color/talla/inventario por fuente) a un CSV con etiquetas legibles
 * en español, no IDs. Una fila por variante (o una fila por producto simple suelto).
 *
 * Este archivo es la plantilla que CatalogCsvImporter lee de vuelta: lo que aquí se
 * escribe debe alcanzar para reconstruir el producto exactamente igual al subirlo.
 */
class CatalogCsvExporter
{
    /** id de fuente de inventario => código (default, outlet_ame, ...), en el orden de sus columnas. */
    private array $sources;

    public function __construct()
    {
        $this->sources = DB::table('inventory_sources')->orderBy('id')->pluck('code', 'id')->all();
    }

    /** @return string[] encabezados del CSV, en el mismo orden que escribe export() */
    public function headers(): array
    {
        return array_merge([
            'sku', 'sku_padre', 'nombre', 'marca', 'color', 'genero', 'talla',
            'precio', 'estado', 'estado_padre', 'categorias',
        ], array_map(fn ($code) => "inventario_{$code}", array_values($this->sources)));
    }

    /**
     * Escribe el CSV completo en $path.
     *
     * @return int cantidad de filas de datos escritas (sin contar el encabezado)
     */
    public function export(string $path): int
    {
        $handle = fopen($path, 'w');

        // BOM UTF-8: así Excel en Windows abre tildes y Ñ bien, sin preguntar el formato.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $this->headers());

        $rows = 0;

        // chunk(): recorre los ~900 productos en tandas de 100 para no cargar todo en memoria.
        Product::with([
            'attribute_values',
            'categories.translations',
            'variants.attribute_values',
            'variants.inventories',
            'inventories',
        ])
            ->whereNull('parent_id')
            ->orderBy('id')
            ->chunk(100, function ($products) use ($handle, &$rows) {
                foreach ($products as $product) {
                    foreach ($this->rowsFor($product) as $row) {
                        fputcsv($handle, $row);
                        $rows++;
                    }
                }
            });

        fclose($handle);

        return $rows;
    }

    /**
     * Una fila por variante si el producto es configurable; si es un producto simple
     * suelto (sin padre y sin variantes), la fila es el producto mismo con sku_padre vacío.
     *
     * @return array<array<int, string|int>>
     */
    private function rowsFor(Product $product): array
    {
        $categorias = $product->categories
            ->map(fn ($categoria) => $categoria->translations->firstWhere('locale', 'es')?->slug)
            ->filter()
            ->implode('|');

        $comun = [
            'nombre' => (string) $product->name,
            'marca' => $this->label('brand', $product->brand),
            'color' => $this->label('color', $product->color),
            'genero' => $this->label('genero', $product->genero),
            'categorias' => $categorias,
            // Solo tiene sentido en un producto configurable: el estado del padre
            // (visible o no en la tienda) es independiente del estado de cada talla.
            'estado_padre' => $product->variants->isEmpty() ? '' : (int) (bool) $product->status,
        ];

        if ($product->variants->isEmpty()) {
            return [$this->row($product->sku, '', $comun, $product)];
        }

        return $product->variants
            ->map(fn ($variante) => $this->row($variante->sku, $product->sku, $comun, $variante))
            ->all();
    }

    private function row(string $sku, string $skuPadre, array $comun, Product $hoja): array
    {
        $fila = [
            $sku,
            $skuPadre,
            $comun['nombre'],
            $comun['marca'],
            $comun['color'],
            $comun['genero'],
            $this->label('size', $hoja->size),
            $hoja->price !== null ? number_format((float) $hoja->price, 2, '.', '') : '',
            (int) (bool) $hoja->status,
            $comun['estado_padre'],
            $comun['categorias'],
        ];

        foreach (array_keys($this->sources) as $sourceId) {
            $inventario = $hoja->inventories->firstWhere('inventory_source_id', $sourceId);
            $fila[] = (int) ($inventario->qty ?? 0);
        }

        return $fila;
    }

    /** ID de opción (lo que guarda product_attribute_values) → etiqueta en español. Vacío si no hay valor. */
    private function label(string $code, $optionId): string
    {
        if (empty($optionId)) {
            return '';
        }

        static $cache = [];

        $llave = "{$code}:{$optionId}";

        if (! array_key_exists($llave, $cache)) {
            $cache[$llave] = (string) (
                DB::table('attribute_option_translations')
                    ->where('attribute_option_id', $optionId)
                    ->where('locale', 'es')
                    ->value('label')
                ?? DB::table('attribute_options')->where('id', $optionId)->value('admin_name')
                ?? ''
            );
        }

        return $cache[$llave];
    }
}
