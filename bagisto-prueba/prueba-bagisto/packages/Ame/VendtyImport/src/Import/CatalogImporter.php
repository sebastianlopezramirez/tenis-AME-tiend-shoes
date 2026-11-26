<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Import;

use Ame\VendtyImport\Catalog\OptionCreator;
use Ame\VendtyImport\Parsing\ImportPlan;
use Ame\VendtyImport\Parsing\ProductGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * D7: writes the ImportPlan through Bagisto's ProductRepository and fires the same
 * events as the admin panel (catalog.product.create/update.*), so product_flat,
 * price indexes and cache are updated exactly as when Filo saves a product.
 */
class CatalogImporter
{
    private array $ids = [];

    public function __construct(
        private ProductRepository $products,
        private OptionCreator $options,
        private ProductAttributeValueRepository $values,
        private ProductInventoryRepository $inventories,
        private AttributeRepository $attributes,
    ) {}

    /**
     * @param  null|callable(int $done, int $total): void  $progress  called every 50 products and at the end
     * @return array{products: int, variants: int, units: int}
     */
    public function import(ImportPlan $plan, object $source, ?callable $progress = null): array
    {
        $this->prepare($plan);
        $total = count($plan->groups);

        foreach ($plan->groups as $i => $group) {
            $this->write($group, (int) $source->id);

            if ($progress && (($i + 1) % 50 === 0 || $i + 1 === $total)) {
                $progress($i + 1, $total);
            }
        }

        return ['products' => count($plan->groups), 'variants' => $plan->variantCount(), 'units' => $plan->unitCount()];
    }

    /** Loads every id the products need; creates missing colors, brands and genders (RF-08, RF-10, RF-11). */
    private function prepare(ImportPlan $plan): void
    {
        $groups = collect($plan->groups);

        $this->ids = [
            'family' => (int) DB::table('attribute_families')->where('code', 'default')->value('id'),
            'channel' => core()->getDefaultChannel(),
            'sizes' => $this->sizeIds(),
            'colors' => $this->options->ensure('color', $groups->pluck('filterColor')->unique()->values()->all()),
            'brands' => $this->options->ensure('brand', $groups->pluck('brand')->unique()->values()->all()),
            'genders' => $this->options->ensure('genero', $groups->pluck('gender')->unique()->values()->all()),
            'categories' => DB::table('category_translations')->whereIn('slug', ['hombre', 'mujer'])->pluck('category_id', 'slug')->all(),
        ];
    }

    /** Same two steps as the admin panel: create with the sizes, then update with every value. */
    private function write(ProductGroup $group, int $sourceId): void
    {
        $existing = Product::whereNull('parent_id')->where('sku', $group->urlKey)->first();

        if ($existing) {
            $this->merge($existing, $group, $sourceId);

            return;
        }

        $sizeIds = array_map(fn ($row) => $this->ids['sizes'][$row->size], $group->variants);

        Event::dispatch('catalog.product.create.before');

        $product = $this->products->create([
            'type' => 'configurable',
            'attribute_family_id' => $this->ids['family'],
            'sku' => $group->urlKey,
            'super_attributes' => ['size' => $sizeIds],
        ]);

        Event::dispatch('catalog.product.create.after', $product);

        // Bagisto creates one variant per size, in the order given (array_permutation).
        $variantIds = $product->variants()->orderBy('id')->pluck('id')->all();
        $variants = [];

        foreach ($group->variants as $i => $row) {
            $variants[$variantIds[$i]] = [
                'sku' => $row->code,
                'name' => "{$group->name} · US {$row->size}",
                'price' => $row->price,
                'weight' => 0,
                'status' => 1,
                'size' => $sizeIds[$i],
                'inventories' => [$sourceId => $row->units],
            ];
        }

        Event::dispatch('catalog.product.update.before', $product->id);

        $product = $this->products->update([
            'channel' => $this->ids['channel']->code,
            'locale' => 'es',
            'channels' => [$this->ids['channel']->id],
            'sku' => $group->urlKey,
            'name' => $group->name,
            'url_key' => $group->urlKey,
            'short_description' => $group->name,
            'description' => $group->name,
            'status' => 0,
            'visible_individually' => 1,
            'guest_checkout' => 1, // RF-03: buy without creating an account

            'new' => 0,
            'featured' => 0,
            'brand' => $this->ids['brands'][$group->brand],
            'genero' => $this->ids['genders'][$group->gender],
            'color' => $this->ids['colors'][$group->filterColor],
            'categories' => $this->categoriesFor($group->gender),
            'variants' => $variants,
        ], $product->id);

        Event::dispatch('catalog.product.update.after', $product);
    }

    /**
     * RF-04b · D10: the product came from the other source. Only the variants are touched —
     * never the parent's update(), which would rewrite status, categories and related products.
     */
    private function merge(Product $parent, ProductGroup $group, int $sourceId): void
    {
        Event::dispatch('catalog.product.update.before', $parent->id);

        foreach ($group->variants as $row) {
            $variant = Product::where('sku', $row->code)->first();

            $variant ? $this->restock($variant, $row, $sourceId) : $this->addVariant($parent, $group, $row, $sourceId);
        }

        Event::dispatch('catalog.product.update.after', $parent->fresh());
    }

    /** Same code in both Excels: units in this source, the latest price wins. */
    private function restock(Product $variant, $row, int $sourceId): void
    {
        $this->values->saveValues($this->scoped(['price' => $row->price]), $variant, $this->attributes->findWhereIn('code', ['price']));
        $this->inventories->saveInventories(['inventories' => [$sourceId => $row->units]], $variant);
    }

    /** New size of an existing product: the same pieces as Configurable::createVariant, parent untouched. */
    private function addVariant(Product $parent, ProductGroup $group, $row, int $sourceId): void
    {
        $variant = $this->products->getModel()->create([
            'type' => 'simple',
            'sku' => $row->code,
            'attribute_family_id' => $parent->attribute_family_id,
            'parent_id' => $parent->id,
        ]);

        $name = "{$group->name} · US {$row->size}";

        $this->values->saveValues($this->scoped([
            'sku' => $row->code, 'name' => $name, 'url_key' => $row->code,
            'short_description' => $name, 'description' => $name,
            'price' => $row->price, 'weight' => 0, 'status' => 1,
            'size' => $this->ids['sizes'][$row->size],
        ]), $variant, $this->attributes->findWhereIn('code', ['sku', 'name', 'url_key', 'short_description', 'description', 'price', 'weight', 'status', 'size']));

        $this->inventories->saveInventories(['inventories' => [$sourceId => $row->units]], $variant);
        $variant->channels()->sync($parent->channels()->pluck('id')->all());
    }

    private function scoped(array $data): array
    {
        return $data + ['channel' => $this->ids['channel']->code, 'locale' => 'es'];
    }

    /** RF-10: Hombre, Mujer, or both for UNISEX. */
    private function categoriesFor(string $gender): array
    {
        $slugs = $gender === 'UNISEX' ? ['hombre', 'mujer'] : [strtolower($gender)];

        return array_values(array_map(fn ($slug) => $this->ids['categories'][$slug], $slugs));
    }

    /** @return array<string, int> US size => option id */
    private function sizeIds(): array
    {
        return DB::table('attribute_options as o')->join('attributes as a', 'a.id', '=', 'o.attribute_id')
            ->where('a.code', 'size')->pluck('o.id', 'o.admin_name')->map(fn ($id) => (int) $id)->all();
    }
}
