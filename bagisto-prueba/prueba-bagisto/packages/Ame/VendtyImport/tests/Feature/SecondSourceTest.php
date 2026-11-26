<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Ame\VendtyImport\Tests\Support\VendtyExcel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductRepository;

const AF1_MEN = 'nike-af1-clasico-2026-blanco-completo-hombre';

beforeEach(function () {
    $this->reports = sys_get_temp_dir().'/ame-reportes-'.uniqid();
    config(['ame-vendty.reports_path' => $this->reports]);
    AmeCatalog::seed();

    $this->default = (int) DB::table('inventory_sources')->where('code', 'default')->value('id');
    $this->outlet = (int) DB::table('inventory_sources')->where('code', 'outlet_ame')->value('id');

    // 1 · SHOW ROOM first (fixture), as in T22.
    $this->artisan('ame:importar-vendty', ['archivo' => dirname(__DIR__).'/fixtures/vendty-mini.xlsx', '--fuente' => 'default'])
        ->assertExitCode(0);

    // 2 · Filo edits the AF1 in the panel before the outlet import: activates it and renames it.
    $af1 = Product::where('sku', AF1_MEN)->firstOrFail();
    app(ProductRepository::class)->update(['channel' => 'default', 'locale' => 'es', 'status' => 1, 'name' => 'AF1 editado por Filo'], $af1->id, ['status', 'name']);
    $this->af1CategoriesBefore = $af1->categories()->pluck('id')->all();

    // 3 · OUTLET Excel: same code, new size of an existing product, brand-new product.
    $this->outletExcel = VendtyExcel::write([
        [' NIKE AF1 CLASICO 2026/NIKE/HOMBRE/8,5 HOMBRE/blanco completo', 90001, 140000, 4],
        [' NIKE AF1 CLASICO 2026/NIKE/HOMBRE/10 HOMBRE/blanco completo', 90020, 140000, 1],
        [' PUMA SUEDE/PUMA/HOMBRE/9,5 HOMBRE/negro', 90021, 120000, 2],
    ]);

    $this->artisan('ame:importar-vendty', ['archivo' => $this->outletExcel, '--fuente' => 'outlet_ame'])->assertExitCode(0);
});

afterEach(function () {
    File::deleteDirectory($this->reports);
    @unlink($this->outletExcel);
});

function variantBySku(string $sku): Product
{
    return Product::where('sku', $sku)->with('inventories')->firstOrFail();
}

it('adds the outlet units to the existing variant and takes the new price (RF-04b)', function () {
    $variant = variantBySku('90001');

    expect($variant->inventories->pluck('qty', 'inventory_source_id')->sortKeys()->all())
        ->toBe([$this->default => 2, $this->outlet => 4])
        ->and((float) $variant->price)->toBe(140000.0);
});

it('never changes what Filo edited: name, status and categories (RF-04b)', function () {
    $af1 = Product::where('sku', AF1_MEN)->firstOrFail();

    expect($af1->name)->toBe('AF1 editado por Filo')
        ->and((int) $af1->status)->toBe(1)
        ->and($af1->categories()->pluck('id')->all())->toBe($this->af1CategoriesBefore);
});

it('adds a new size of an existing product as a new variant (RF-04b)', function () {
    $af1 = Product::where('sku', AF1_MEN)->with('variants')->firstOrFail();
    $new = variantBySku('90020');
    $size10 = (int) DB::table('attribute_options')->where('admin_name', '10')->value('id');

    expect($af1->variants->pluck('sku')->sort()->values()->all())->toBe(['90001', '90002', '90020'])
        ->and((int) $new->parent_id)->toBe($af1->id)
        ->and((int) $new->size)->toBe($size10)
        ->and((float) $new->price)->toBe(140000.0)
        ->and((int) $new->status)->toBe(1)
        ->and($new->inventories->pluck('qty', 'inventory_source_id')->all())->toBe([$this->outlet => 1]);
});

it('creates a model that only the outlet has, inactive, without duplicating anything', function () {
    $puma = Product::where('sku', 'puma-suede-negro-hombre')->with('variants.inventories')->firstOrFail();

    expect((int) $puma->status)->toBe(0)
        ->and($puma->variants->first()->inventories->pluck('qty', 'inventory_source_id')->all())->toBe([$this->outlet => 2])
        ->and(DB::table('products')->select('sku')->groupBy('sku')->havingRaw('count(*) > 1')->count())->toBe(0)
        ->and(DB::table('ame_vendty_imports')->count())->toBe(2);
});
