<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Tests\Support;

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Webkul\Product\Models\Product;

/**
 * Real products for the store pages: imports vendty-mini.xlsx with the Spec 001 importer and
 * activates a product the way Filo does it in the admin panel. Runs inside the test transaction.
 * The test file must use Webkul\Admin\Tests\Concerns\AdminTestBench (loginAsAdmin).
 */
class StoreProducts
{
    /** NIKE AF1 CLASICO 2026 blanco completo, HOMBRE: sizes US 8.5 (CO 39) and US 9.5 (CO 40). */
    public const AF1 = 'nike-af1-clasico-2026-blanco-completo-hombre';

    public static function importMini(): void
    {
        config([
            'ame-vendty.reports_path' => sys_get_temp_dir().'/ame-tests-reportes',
            'logging.channels.ame-vendty.path' => sys_get_temp_dir().'/ame-tests-importador-vendty.log',
        ]);
        Log::forgetChannel('ame-vendty');

        AmeCatalog::seed();

        $fixture = base_path('packages/Ame/VendtyImport/tests/fixtures/vendty-mini.xlsx');
        test()->artisan('ame:importar-vendty', ['archivo' => $fixture, '--fuente' => 'default'])->assertExitCode(0);
    }

    /** Saves the product from the admin edit form with the given price and status = active. */
    public static function activate(TestCase $test, string $sku, int $price): Product
    {
        $product = Product::where('sku', $sku)->with('variants')->firstOrFail();
        $sourceId = (int) DB::table('inventory_sources')->where('code', 'default')->value('id');
        $variants = [];

        foreach ($product->variants as $variant) {
            $variants[$variant->id] = [
                'sku' => $variant->sku, 'name' => $variant->name, 'price' => $price,
                'weight' => $variant->weight, 'status' => 1, 'size' => $variant->size,
                'inventories' => [$sourceId => $variant->inventories()->where('inventory_source_id', $sourceId)->value('qty')],
            ];
        }

        $test->loginAsAdmin();

        $test->putJson(route('admin.catalog.products.update', $product->id), [
            'sku' => $product->sku, 'url_key' => $product->url_key, 'channel' => 'default', 'locale' => 'es',
            'name' => $product->name, 'short_description' => $product->name, 'description' => $product->name,
            'status' => 1, 'visible_individually' => 1, 'guest_checkout' => 1,
            'brand' => $product->brand, 'genero' => $product->genero, 'color' => $product->color,
            'categories' => $product->categories()->pluck('id')->all(), 'channels' => [1],
            'variants' => $variants, 'rma_rule_id' => 1,
        ])->assertSessionHasNoErrors();

        auth('admin')->logout();

        return $product->fresh(['variants']);
    }
}
