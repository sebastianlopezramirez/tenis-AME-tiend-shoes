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

    /**
     * Saves the product from the admin edit form with the given price and status = active.
     * $extra adds or replaces form fields, e.g. ['new' => 1, 'featured' => 1] (the admin switches) or
     * ['status' => 0] (Filo turns it off). Switches left out are saved as off, like the admin form.
     */
    public static function activate(TestCase $test, string $sku, int $price, array $extra = []): Product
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

        $test->putJson(route('admin.catalog.products.update', $product->id), array_merge([
            'sku' => $product->sku, 'url_key' => $product->url_key, 'channel' => 'default', 'locale' => 'es',
            'name' => $product->name, 'short_description' => $product->name, 'description' => $product->name,
            'status' => 1, 'visible_individually' => 1, 'guest_checkout' => 1,
            'brand' => $product->brand, 'genero' => $product->genero, 'color' => $product->color,
            'categories' => $product->categories()->pluck('id')->all(), 'channels' => [1],
            'variants' => $variants, 'rma_rule_id' => 1,
        ], $extra))->assertSessionHasNoErrors();

        auth('admin')->logout();

        return $product->fresh(['variants']);
    }

    /**
     * A real customer order through Bagisto's checkout APIs (cash on delivery, free shipping).
     * The test file must also use Webkul\Shop\Tests\Concerns\ShopTestBench (loginAsCustomer).
     */
    public static function placeOrder(TestCase $test, Product $product, string $variantSku, int $quantity): void
    {
        $test->loginAsCustomer();

        $test->postJson(route('shop.api.checkout.cart.store'), [
            'product_id' => $product->id,
            'selected_configurable_option' => $product->variants->firstWhere('sku', $variantSku)->id,
            'quantity' => $quantity,
        ])->assertOk();

        $address = [
            'first_name' => 'Cliente', 'last_name' => 'AMÉ', 'email' => 'cliente@example.com',
            'address' => ['Calle 10 # 20-30'], 'city' => 'Envigado', 'country' => 'CO', 'state' => 'ANT',
            'postcode' => '055420', 'phone' => '3000000000', 'use_for_shipping' => true,
        ];

        $test->postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => $address])->assertOk();
        $test->postJson(route('shop.checkout.onepage.shipping_methods.store'), ['shipping_method' => 'free_free'])->assertOk();
        $test->postJson(route('shop.checkout.onepage.payment_methods.store'), ['payment' => ['method' => 'cashondelivery']])->assertOk();
        $test->postJson(route('shop.checkout.onepage.orders.store'))->assertOk();

        auth('customer')->logout();
    }
}
