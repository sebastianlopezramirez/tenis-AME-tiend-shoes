<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Bagisto caches whole pages for guests (Webkul\FPC + spatie/laravel-responsecache).
 * The header cart counter is personal, so it must never be served from another visitor's page.
 */

use Ame\Theme\Support\CartCountReplacer;
use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Http\Response;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Checkout\Facades\Cart;
use Webkul\FPC\Tests\Concerns\FPCTestBench;

uses(AdminTestBench::class, FPCTestBench::class);

it('is registered next to Bagisto replacers (CSRF, flash messages, mini cart)', function () {
    expect(config('responsecache.replacers'))->toContain(CartCountReplacer::class);
});

it('never shows a visitor the cart count of the visitor who filled the cache (RF-02)', function () {
    StoreProducts::importMini();
    $af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);

    $this->useIsolatedPageCache(); // Bagisto's own helper: page cache on, in memory
    config(['responsecache.add_cache_time_header' => true]); // cached responses carry "Bagisto-FPC"
    $cachedHeader = config('responsecache.cache_time_header_name');
    $url = url('/'.$af1->url_key);

    // Visitor A: one pair in the cart, then opens the product page first → the page is cached.
    $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $af1->id, 'quantity' => 1, 'selected_configurable_option' => $af1->variants->first()->id,
    ])->assertOk();

    $this->get($url)->assertSee('<span class="ame-header__count" data-ame-cart-count>1</span>', false);

    // Visitor B: new session, empty cart, gets the cached page. In production every visit is a new
    // PHP process; in a test the Bagisto Cart object keeps A's cart in memory, so reset it too.
    $this->app['session']->flush();
    Cart::resetCart();

    $this->get($url)
        ->assertHeader($cachedHeader)
        ->assertSee('<span class="ame-header__count" data-ame-cart-count hidden>0</span>', false)
        ->assertDontSee('data-ame-cart-count>1</span>', false);
});

it('stores the page with a placeholder instead of anyone\'s count', function () {
    $response = new Response('<b><span class="ame-header__count" data-ame-cart-count>3</span></b>');

    (new CartCountReplacer)->prepareResponseToCache($response);

    expect($response->getContent())->toBe('<b>'.CartCountReplacer::PLACEHOLDER.'</b>');
});
