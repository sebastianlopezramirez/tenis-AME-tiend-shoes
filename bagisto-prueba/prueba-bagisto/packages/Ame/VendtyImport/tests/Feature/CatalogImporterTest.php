<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Catalog\AttributeOptions;
use Ame\VendtyImport\Import\CatalogImporter;
use Ame\VendtyImport\Parsing\ImportAnalyzer;
use Ame\VendtyImport\Parsing\VendtyExcelReader;
use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\DB;
use Webkul\Product\Models\Product;

beforeEach(function () {
    AmeCatalog::seed();

    $options = app(AttributeOptions::class);
    $rows = app(VendtyExcelReader::class)->read(dirname(__DIR__).'/fixtures/vendty-mini.xlsx')['rows'];
    $plan = app(ImportAnalyzer::class)->analyze($rows, $options->sizes(), $options->colors(), $options->brands());

    $this->source = DB::table('inventory_sources')->where('code', 'default')->first();
    $this->productsBefore = DB::table('products')->count();
    $this->result = app(CatalogImporter::class)->import($plan, $this->source);
});

function importedProduct(string $urlKey): Product
{
    return Product::where('sku', $urlKey)->with(['variants.inventories', 'categories'])->firstOrFail();
}

function optionId(string $code, string $adminName): int
{
    return (int) DB::table('attribute_options as o')->join('attributes as a', 'a.id', '=', 'o.attribute_id')
        ->where('a.code', $code)->where('o.admin_name', $adminName)->value('o.id');
}

function categoryId(string $slug): int
{
    return (int) DB::table('category_translations')->where('slug', $slug)->value('category_id');
}

it('creates 8 configurable products with 9 variants (RF-09)', function () {
    expect($this->result)->toBe(['products' => 8, 'variants' => 9, 'units' => 13])
        ->and(DB::table('products')->count() - $this->productsBefore)->toBe(17)
        ->and(Product::whereNull('parent_id')->where('type', 'configurable')->count())->toBe(8);
});

it('builds the product as the admin panel would (RF-03, RF-09, RF-12, D7)', function () {
    $af1 = importedProduct('nike-af1-clasico-2026-blanco-completo-hombre');

    expect($af1->type)->toBe('configurable')
        ->and($af1->name)->toBe('Nike AF1 Clasico 2026 Blanco Completo – Hombre')
        ->and($af1->url_key)->toBe('nike-af1-clasico-2026-blanco-completo-hombre')
        ->and((int) $af1->status)->toBe(0)
        ->and((int) $af1->visible_individually)->toBe(1)
        ->and((int) $af1->guest_checkout)->toBe(1)
        ->and((int) $af1->brand)->toBe(optionId('brand', 'NIKE'))
        ->and((int) $af1->genero)->toBe(optionId('genero', 'HOMBRE'))
        ->and((int) $af1->color)->toBe(optionId('color', 'blanco'))
        ->and($af1->categories->pluck('id')->all())->toBe([categoryId('hombre')]);
});

it('gives each size its Vendty code, price and stock in the chosen source (RF-02, RF-03, RF-09)', function () {
    $variants = importedProduct('nike-af1-clasico-2026-blanco-completo-hombre')->variants->sortBy('id')->values();

    expect($variants->pluck('sku')->all())->toBe(['90001', '90002'])
        ->and($variants->map(fn ($v) => (int) $v->size)->all())->toBe([optionId('size', '8.5'), optionId('size', '9.5')])
        ->and($variants->map(fn ($v) => (float) $v->price)->all())->toBe([135000.0, 135000.0])
        ->and($variants->map(fn ($v) => $v->inventories->pluck('qty', 'inventory_source_id')->all())->all())
        ->toBe([[$this->source->id => 2], [$this->source->id => 1]]);
});

it('keeps the price of each row and leaves the weight unused (RF-03, RF-13)', function () {
    $on = importedProduct('on-cloud-5-negro-blanco-hombre');

    expect((float) $on->variants->first()->price)->toBe(145000.0)
        ->and((float) $on->variants->first()->weight)->toBe(0.0)
        ->and($on->weight)->toBeNull();
});

it('puts UNISEX in both categories with the new UNISEX gender (RF-10)', function () {
    $dn = importedProduct('nike-dn-2025-gris-morado-unisex');

    expect($dn->categories->pluck('id')->sort()->values()->all())->toBe(collect([categoryId('hombre'), categoryId('mujer')])->sort()->values()->all())
        ->and((int) $dn->genero)->toBe(optionId('genero', 'UNISEX'))
        ->and(optionId('genero', 'UNISEX'))->toBeGreaterThan(0);
});

it('creates and assigns the new brand and color (RF-08, RF-11)', function () {
    expect((int) importedProduct('reebok-club-c-blanco-verde-hombre')->brand)->toBe(optionId('brand', 'REEBOK'))
        ->and((int) importedProduct('new-balance-530-iris-mujer')->color)->toBe(optionId('color', 'iris'));
});

it('indexes the products so the store can find them (product_flat), all inactive', function () {
    $flat = DB::table('product_flat')->where('sku', 'nike-af1-clasico-2026-blanco-completo-hombre')->first();

    expect($flat)->not->toBeNull()
        ->and($flat->name)->toBe('Nike AF1 Clasico 2026 Blanco Completo – Hombre')
        ->and((int) $flat->status)->toBe(0);
});

it('never stores the purchase price (55.000)', function () {
    expect(DB::table('product_attribute_values')->where('float_value', 55000)->orWhere('text_value', '55000')->count())->toBe(0)
        ->and(DB::table('product_price_indices')->where('min_price', 55000)->count())->toBe(0);
});
