<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Lee de vuelta el CSV que genera CatalogCsvExporter y crea o actualiza productos
 * usando el propio ProductRepository de Bagisto (como el panel), para que eventos,
 * product_flat, índices de precio y caché queden igual que si Filo guardara a mano.
 *
 * Regla de seguridad (RF del usuario: "sin errores"): un producto que YA existe
 * nunca se toca con Configurable::update() completo, porque ese método borra toda
 * variante que no venga en el array 'variants' — se actualiza variante por variante,
 * igual que ya hace el importador de Vendty probado en producción.
 */
class CatalogCsvImporter
{
    private array $ids = [];

    /** id de fuente de inventario => código. */
    private array $sourceIds;

    public function __construct(
        private ProductRepository $products,
        private OptionCreator $options,
        private ProductAttributeValueRepository $values,
        private ProductInventoryRepository $inventories,
        private AttributeRepository $attributes,
    ) {
        $this->sourceIds = DB::table('inventory_sources')->pluck('code', 'id')->all();
    }

    /**
     * Revisa el archivo completo ANTES de escribir nada. Si devuelve algo, import()
     * no debe llamarse: ningún producto se toca a medias.
     *
     * @param  array<array<string,string>>  $rows
     * @return string[] problemas encontrados (vacío si todo está bien)
     */
    public function validate(array $rows): array
    {
        $errores = [];

        $categoriasUsadas = [];

        foreach ($rows as $i => $row) {
            $fila = $i + 2; // +2: la fila 1 del Excel es el encabezado

            if (empty($row['sku'])) {
                $errores[] = "Fila {$fila}: falta el SKU.";
            }

            if (($row['precio'] ?? '') !== '' && ! is_numeric($row['precio'])) {
                $errores[] = "Fila {$fila}: el precio '{$row['precio']}' no es un número.";
            }

            foreach (['estado', 'estado_padre'] as $campo) {
                if (($row[$campo] ?? '') !== '' && ! in_array($row[$campo], ['0', '1'], true)) {
                    $errores[] = "Fila {$fila}: {$campo} debe ser 0 o 1, llegó '{$row[$campo]}'.";
                }
            }

            foreach (array_filter(explode('|', $row['categorias'] ?? '')) as $slug) {
                $categoriasUsadas[trim($slug)] = true;
            }
        }

        $existentes = DB::table('category_translations')->whereIn('slug', array_keys($categoriasUsadas))->pluck('slug')->all();

        foreach (array_diff(array_keys($categoriasUsadas), $existentes) as $slug) {
            $errores[] = "Categoría desconocida: '{$slug}'. Créala en el panel (Catálogo → Categorías) antes de importar.";
        }

        return $errores;
    }

    /**
     * @param  array<array<string,string>>  $rows  ya validadas con validate()
     * @return array{creados: int, actualizados: int, variantesNuevas: int}
     */
    public function import(array $rows): array
    {
        $grupos = $this->agrupar($rows);

        $this->prepararIds($grupos);

        $creados = 0;
        $actualizados = 0;
        $variantesNuevas = 0;

        foreach ($grupos as $grupo) {
            $existente = Product::whereNull('parent_id')->where('sku', $grupo['sku_padre'])->first();

            if ($existente) {
                $variantesNuevas += $this->merge($existente, $grupo);
                $actualizados++;
            } else {
                $this->crear($grupo);
                $creados++;
            }
        }

        return ['creados' => $creados, 'actualizados' => $actualizados, 'variantesNuevas' => $variantesNuevas];
    }

    /** Agrupa filas por producto: sku_padre si viene; si no, la propia sku (producto simple suelto). */
    private function agrupar(array $rows): array
    {
        $grupos = [];

        foreach ($rows as $row) {
            $skuPadre = ($row['sku_padre'] ?? '') !== '' ? $row['sku_padre'] : $row['sku'];

            $grupos[$skuPadre]['sku_padre'] = $skuPadre;
            $grupos[$skuPadre]['es_simple'] = ($row['sku_padre'] ?? '') === '';
            $grupos[$skuPadre]['nombre'] = $row['nombre'] ?? '';
            $grupos[$skuPadre]['marca'] = trim($row['marca'] ?? '');
            $grupos[$skuPadre]['color'] = trim($row['color'] ?? '');
            $grupos[$skuPadre]['genero'] = trim($row['genero'] ?? '');
            $grupos[$skuPadre]['estado_padre'] = $row['estado_padre'] ?? '';
            $grupos[$skuPadre]['categorias'] = array_values(array_filter(array_map('trim', explode('|', $row['categorias'] ?? ''))));
            $grupos[$skuPadre]['variantes'][] = $row;
        }

        return $grupos;
    }

    /** Busca o crea (OptionCreator) cada marca/color/género/talla que el archivo necesita, una sola vez. */
    private function prepararIds(array $grupos): void
    {
        $grupos = collect($grupos);

        $tallas = $grupos->flatMap(fn ($g) => collect($g['variantes'])->pluck('talla'))->filter()->unique()->values()->all();

        $this->ids = [
            'family' => (int) DB::table('attribute_families')->where('code', 'default')->value('id'),
            'channel' => core()->getDefaultChannel(),
            'brands' => $this->options->ensure('brand', $grupos->pluck('marca')->filter()->unique()->values()->all()),
            'colors' => $this->options->ensure('color', $grupos->pluck('color')->filter()->unique()->values()->all()),
            'genders' => $this->options->ensure('genero', $grupos->pluck('genero')->filter()->unique()->values()->all()),
            'sizes' => $this->options->ensure('size', $tallas),
            'categories' => DB::table('category_translations')->pluck('category_id', 'slug')->all(),
        ];
    }

    /** Producto nuevo: mismo patrón de dos pasos (create + update) que ya usa el importador de Vendty. */
    private function crear(array $grupo): void
    {
        if ($grupo['es_simple']) {
            $this->crearSimple($grupo);

            return;
        }

        $sizeIds = collect($grupo['variantes'])->map(fn ($r) => $this->ids['sizes'][trim($r['talla'] ?? '')] ?? null)->all();

        Event::dispatch('catalog.product.create.before');

        $product = $this->products->create([
            'type' => 'configurable',
            'attribute_family_id' => $this->ids['family'],
            'sku' => $grupo['sku_padre'],
            'super_attributes' => ['size' => $sizeIds],
        ]);

        Event::dispatch('catalog.product.create.after', $product);

        // Bagisto crea una variante por talla, en el mismo orden que super_attributes (array_permutation).
        $variantIds = $product->variants()->orderBy('id')->pluck('id')->all();
        $variants = [];

        foreach ($grupo['variantes'] as $i => $row) {
            $talla = trim($row['talla'] ?? '');
            $nombreVariante = $grupo['nombre'].' · '.$talla;

            $variants[$variantIds[$i]] = [
                'sku' => $row['sku'],
                'name' => $nombreVariante,
                'price' => $this->numero($row['precio'] ?? ''),
                'weight' => 0,
                'status' => $this->entero($row['estado'] ?? '', 1),
                'size' => $sizeIds[$i],
                'inventories' => $this->inventariosDe($row),
            ];
        }

        Event::dispatch('catalog.product.update.before', $product->id);

        $product = $this->products->update([
            'channel' => $this->ids['channel']->code,
            'locale' => 'es',
            'channels' => [$this->ids['channel']->id],
            'sku' => $grupo['sku_padre'],
            'name' => $grupo['nombre'],
            'url_key' => $grupo['sku_padre'],
            'short_description' => $grupo['nombre'],
            'description' => $grupo['nombre'],
            // Igual que Vendty: queda INACTIVO por defecto si el CSV no dice lo contrario,
            // para que se revise el precio antes de publicarlo.
            'status' => $this->entero($grupo['estado_padre'], 0),
            'visible_individually' => 1,
            'guest_checkout' => 1,
            'new' => 0,
            'featured' => 0,
            'brand' => $this->ids['brands'][$grupo['marca']] ?? null,
            'genero' => $this->ids['genders'][$grupo['genero']] ?? null,
            'color' => $this->ids['colors'][$grupo['color']] ?? null,
            'categories' => $this->categoryIds($grupo['categorias']),
            'variants' => $variants,
        ], $product->id);

        Event::dispatch('catalog.product.update.after', $product);
    }

    private function crearSimple(array $grupo): void
    {
        $row = $grupo['variantes'][0];

        Event::dispatch('catalog.product.create.before');

        $product = $this->products->create([
            'type' => 'simple',
            'attribute_family_id' => $this->ids['family'],
            'sku' => $row['sku'],
        ]);

        Event::dispatch('catalog.product.create.after', $product);

        Event::dispatch('catalog.product.update.before', $product->id);

        $product = $this->products->update([
            'channel' => $this->ids['channel']->code,
            'locale' => 'es',
            'channels' => [$this->ids['channel']->id],
            'sku' => $row['sku'],
            'name' => $grupo['nombre'],
            'url_key' => $row['sku'],
            'short_description' => $grupo['nombre'],
            'description' => $grupo['nombre'],
            'price' => $this->numero($row['precio'] ?? ''),
            'weight' => 0,
            'status' => $this->entero($row['estado'] ?? '', 0),
            'visible_individually' => 1,
            'guest_checkout' => 1,
            'new' => 0,
            'featured' => 0,
            'brand' => $this->ids['brands'][$grupo['marca']] ?? null,
            'genero' => $this->ids['genders'][$grupo['genero']] ?? null,
            'color' => $this->ids['colors'][$grupo['color']] ?? null,
            'categories' => $this->categoryIds($grupo['categorias']),
            'inventories' => $this->inventariosDe($row),
        ], $product->id);

        Event::dispatch('catalog.product.update.after', $product);
    }

    /**
     * Producto que ya existe: solo se tocan sus atributos propios (marca/color/género/
     * categorías/estado del padre) y cada variante una por una. Nunca Configurable::update()
     * completo, porque borraría cualquier talla que el CSV no traiga.
     *
     * @return int cantidad de tallas nuevas agregadas
     */
    private function merge(Product $parent, array $grupo): int
    {
        Event::dispatch('catalog.product.update.before', $parent->id);

        $datosPadre = array_filter([
            'brand' => $this->ids['brands'][$grupo['marca']] ?? null,
            'genero' => $this->ids['genders'][$grupo['genero']] ?? null,
            'color' => $this->ids['colors'][$grupo['color']] ?? null,
        ], fn ($v) => $v !== null);

        if ($datosPadre) {
            $this->values->saveValues($this->scoped($datosPadre), $parent, $this->attributes->findWhereIn('code', array_keys($datosPadre)));
        }

        if ($grupo['estado_padre'] !== '') {
            $this->values->saveValues($this->scoped(['status' => (int) $grupo['estado_padre']]), $parent, $this->attributes->findWhereIn('code', ['status']));
        }

        if ($grupo['categorias']) {
            $parent->categories()->sync($this->categoryIds($grupo['categorias']));
        }

        $variantesNuevas = 0;

        foreach ($grupo['variantes'] as $row) {
            if ($grupo['es_simple']) {
                $this->restock($parent, $row);

                continue;
            }

            $variante = Product::where('sku', $row['sku'])->first();

            if ($variante) {
                $this->restock($variante, $row);
            } else {
                $this->addVariant($parent, $grupo, $row);
                $variantesNuevas++;
            }
        }

        Event::dispatch('catalog.product.update.after', $parent->fresh());

        return $variantesNuevas;
    }

    /** Misma talla/sku ya existe: solo precio, estado e inventario pueden haber cambiado. */
    private function restock(Product $hoja, array $row): void
    {
        $datos = array_filter([
            'price' => $row['precio'] !== '' ? $this->numero($row['precio']) : null,
            'status' => $row['estado'] !== '' ? (int) $row['estado'] : null,
        ], fn ($v) => $v !== null);

        if ($datos) {
            $this->values->saveValues($this->scoped($datos), $hoja, $this->attributes->findWhereIn('code', array_keys($datos)));
        }

        $this->inventories->saveInventories(['inventories' => $this->inventariosDe($row)], $hoja);
    }

    /** Talla nueva en un producto que ya existía: mismas piezas que Configurable::createVariant. */
    private function addVariant(Product $parent, array $grupo, array $row): void
    {
        $talla = trim($row['talla'] ?? '');
        $sizeId = $this->ids['sizes'][$talla] ?? null;

        $variante = $this->products->getModel()->create([
            'type' => 'simple',
            'sku' => $row['sku'],
            'attribute_family_id' => $parent->attribute_family_id,
            'parent_id' => $parent->id,
        ]);

        $nombre = $grupo['nombre'].' · '.$talla;

        $this->values->saveValues($this->scoped([
            'sku' => $row['sku'],
            'name' => $nombre,
            'url_key' => $row['sku'],
            'short_description' => $nombre,
            'description' => $nombre,
            'price' => $this->numero($row['precio'] ?? ''),
            'weight' => 0,
            'status' => $this->entero($row['estado'] ?? '', 1),
            'size' => $sizeId,
        ]), $variante, $this->attributes->findWhereIn('code', [
            'sku', 'name', 'url_key', 'short_description', 'description', 'price', 'weight', 'status', 'size',
        ]));

        $this->inventories->saveInventories(['inventories' => $this->inventariosDe($row)], $variante);
        $variante->channels()->sync($parent->channels()->pluck('id')->all());

        // Si la talla es un eje configurable nuevo para este padre, se registra como tal.
        $sizeAttrId = (int) DB::table('attributes')->where('code', 'size')->value('id');

        if (! $parent->super_attributes()->where('attributes.id', $sizeAttrId)->exists()) {
            $parent->super_attributes()->attach($sizeAttrId);
        }
    }

    /** @return array<int, int> id de fuente => cantidad (0 si la columna vino vacía) */
    private function inventariosDe(array $row): array
    {
        $inventarios = [];

        foreach ($this->sourceIds as $sourceId => $code) {
            $qty = $row["inventario_{$code}"] ?? '';
            $inventarios[$sourceId] = $qty !== '' ? (int) $qty : 0;
        }

        return $inventarios;
    }

    /** @return int[] */
    private function categoryIds(array $slugs): array
    {
        return array_values(array_filter(array_map(fn ($slug) => $this->ids['categories'][$slug] ?? null, $slugs)));
    }

    private function scoped(array $data): array
    {
        return $data + ['channel' => $this->ids['channel']->code, 'locale' => 'es'];
    }

    private function numero($valor): float
    {
        return $valor !== '' && $valor !== null ? (float) $valor : 0.0;
    }

    private function entero($valor, int $porDefecto): int
    {
        return $valor !== '' && $valor !== null ? (int) $valor : $porDefecto;
    }
}
