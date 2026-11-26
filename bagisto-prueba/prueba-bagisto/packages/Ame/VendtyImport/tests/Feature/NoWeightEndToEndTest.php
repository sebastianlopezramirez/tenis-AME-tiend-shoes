<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * RF-13 de punta a punta: un producto importado SIN peso se guarda desde el panel,
 * entra al carrito, se convierte en pedido y se despacha. Mismo recorrido que Filo y un cliente.
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Product\Models\Product;
use Webkul\Sales\Models\Order;
use Webkul\Shop\Tests\Concerns\ShopTestBench;

uses(AdminTestBench::class, ShopTestBench::class);

beforeEach(function () {
    $this->reports = sys_get_temp_dir().'/ame-reportes-'.uniqid();
    config(['ame-vendty.reports_path' => $this->reports]);
    AmeCatalog::seed();

    $this->artisan('ame:importar-vendty', ['archivo' => dirname(__DIR__).'/fixtures/vendty-mini.xlsx', '--fuente' => 'default'])
        ->assertExitCode(0);

    $this->sourceId = (int) DB::table('inventory_sources')->where('code', 'default')->value('id');
    $this->af1 = Product::where('sku', 'nike-af1-clasico-2026-blanco-completo-hombre')->with('variants')->firstOrFail();
    $this->size85 = $this->af1->variants->firstWhere('sku', '90001');
});

afterEach(fn () => File::deleteDirectory($this->reports));

/** What the admin edit form sends when Filo reviews the price and activates the product (no weight on the parent). */
function filoActivates($test, Product $product): void
{
    $variants = [];

    foreach ($product->variants as $variant) {
        $variants[$variant->id] = [
            'sku' => $variant->sku, 'name' => $variant->name, 'price' => 230000,
            'weight' => $variant->weight, 'status' => 1, 'size' => $variant->size,
            'inventories' => [$test->sourceId => $variant->inventories()->where('inventory_source_id', $test->sourceId)->value('qty')],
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
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.catalog.products.index'));
}

it('lets Filo save and activate an imported product without weight from the panel (RF-13)', function () {
    expect($this->af1->weight)->toBeNull();

    filoActivates($this, $this->af1);

    $af1 = $this->af1->fresh();
    expect((int) $af1->status)->toBe(1)
        ->and((float) $af1->variants->firstWhere('sku', '90001')->price)->toBe(230000.0);
});

it('sells and ships it: cart → order → shipment, with no weight anywhere (RF-13)', function () {
    filoActivates($this, $this->af1);

    // Customer buys US 8.5.
    $this->loginAsCustomer();

    $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $this->af1->id, 'selected_configurable_option' => $this->size85->id,
        'quantity' => 1, 'is_buy_now' => 0,
    ])->assertOk();

    $address = [
        'first_name' => 'Cliente', 'last_name' => 'AMÉ', 'email' => 'cliente@example.com',
        'address' => ['Calle 10 # 20-30'], 'city' => 'Envigado', 'country' => 'CO', 'state' => 'ANT',
        'postcode' => '055420', 'phone' => '3000000000', 'use_for_shipping' => true,
    ];

    $this->postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => $address])->assertOk();
    $this->postJson(route('shop.checkout.onepage.shipping_methods.store'), ['shipping_method' => 'free_free'])->assertOk();
    $this->postJson(route('shop.checkout.onepage.payment_methods.store'), ['payment' => ['method' => 'cashondelivery']])->assertOk();
    $this->postJson(route('shop.checkout.onepage.orders.store'))->assertOk();

    $order = Order::latest('id')->firstOrFail();
    expect((float) $order->grand_total)->toBe(230000.0)
        ->and((float) $order->items->first()->weight)->toBe(0.0);

    // Filo ships it from AME-SHOW-ROOM.
    $this->loginAsAdmin();

    $items = [];
    foreach ($order->items as $item) {
        $items[$item->id][$this->sourceId] = 1;
    }

    $this->postJson(route('admin.sales.shipments.store', $order->id), ['shipment' => [
        'source' => $this->sourceId, 'items' => $items, 'carrier_title' => 'Interrapidísimo', 'track_number' => 'PRUEBA-0002',
    ]])->assertRedirect(route('admin.sales.orders.view', $order->id));

    expect($order->fresh()->shipments)->toHaveCount(1)
        ->and((int) $this->size85->inventories()->where('inventory_source_id', $this->sourceId)->value('qty'))->toBe(1);
});

/*
 * Mutation check (T17): putting weight back as required does NOT break imported products,
 * because Bagisto skips "weight" on configurable parents (Configurable::$skipAttributes)
 * and variants are born with weight 0. D13 only matters for simple products.
 */
it('keeps working even with weight required: Bagisto never asks configurable parents for weight', function () {
    DB::table('attributes')->where('code', 'weight')->update(['is_required' => 1]);

    filoActivates($this, $this->af1);

    expect((int) $this->af1->fresh()->status)->toBe(1);
});
