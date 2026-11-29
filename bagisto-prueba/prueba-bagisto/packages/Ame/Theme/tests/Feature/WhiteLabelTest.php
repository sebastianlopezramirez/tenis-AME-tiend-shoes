<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T19 / RF-11: no page a customer sees on the way to a sale names Bagisto, Webkul or "guayos".
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Tests\Concerns\AdminTestBench;

uses(AdminTestBench::class);

/** Every place in the HTML where a forbidden word appears, with some context, for a readable failure. */
function forbiddenWords(string $html): array
{
    preg_match_all('/.{0,60}(bagisto|webkul|guayos?).{0,40}/iu', $html, $matches);

    return array_values(array_unique(array_map('trim', $matches[0])));
}

beforeEach(function () {
    StoreProducts::importMini();
    $this->af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000, ['new' => 1]);

    $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $this->af1->id, 'quantity' => 1, 'selected_configurable_option' => $this->af1->variants->first()->id,
    ])->assertOk();
});

it('never names Bagisto, Webkul or "guayos" on the pages that lead to a sale (RF-11)', function (string $page) {
    $url = match ($page) {
        'inicio' => '/',
        'Hombre' => '/hombre',
        'ficha' => '/'.StoreProducts::AF1,
        'carrito' => route('shop.checkout.cart.index', absolute: false),
        'checkout' => route('shop.checkout.onepage.index', absolute: false),
    };

    expect(forbiddenWords($this->get($url)->assertOk()->getContent()))->toBe([]);
})->with(['inicio', 'Hombre', 'ficha', 'carrito', 'checkout']);

it('sets the logo text to AMÉ and switches PayPal off, and can be reverted (RF-11)', function () {
    $migration = require dirname(__DIR__, 2).'/src/Database/Migrations/2026_11_28_100003_white_label_store_settings.php';
    $paypal = fn () => DB::table('core_config')->where('code', 'sales.payment_methods.paypal_smart_button.active')->value('value');

    expect(core()->getCurrentChannel()->fresh()->logo_alt)->toBe('AMÉ SHOW ROOM')
        ->and($paypal())->toBe('0');

    $migration->down();
    expect(core()->getCurrentChannel()->fresh()->logo_alt)->toBeNull()
        ->and($paypal())->toBeNull();

    $migration->up();
    expect($paypal())->toBe('0');
});

it('uses the AMÉ favicon and title on the cart and checkout too (RF-11)', function () {
    $html = $this->get(route('shop.checkout.cart.index'))->getContent();

    expect($html)
        ->toMatch('#<title>\s*Carrito\s*</title>#')
        ->toMatch('#<link rel="icon" href="[^"]+/themes/shop/ame/images/favicon\.ico\?v=[0-9a-f]{8}"#');

    expect($this->get(route('shop.checkout.onepage.index'))->getContent())
        ->toMatch('#<title>\s*Finalizar compra\s*</title>#');
});

it('keeps the page names short in the breadcrumb (T22: the title text is reused there)', function () {
    // routes/breadcrumbs.php builds "Inicio > Carrito > Finalizar compra" from the same translation keys.
    expect($this->get(route('shop.checkout.onepage.index'))->getContent())->not->toContain('| AMÉ SHOW ROOM');
});
