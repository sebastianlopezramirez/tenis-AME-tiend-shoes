<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\View\Navigation;
use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Webkul\Category\Repositories\CategoryRepository;

beforeEach(function () {
    $this->hombre = AmeCatalog::category('hombre', 'Hombre');
    $this->mujer = AmeCatalog::category('mujer', 'Mujer');

    Route::get('/_ame-header-prueba', fn () => Blade::render(
        '<x-ame::layout title="Prueba"><h1>Hola</h1></x-ame::layout>'
    ))->middleware('web');
});

it('shows the AMÉ logo on the black band, linking home, without layout shift (RF-02, D5)', function () {
    $html = $this->get('/_ame-header-prueba')->assertOk()->getContent();

    expect($html)
        ->toContain('<header class="ame-header ame-band">')
        ->toMatch('#<a class="ame-header__logo" href="'.preg_quote(route('shop.home.index'), '#').'"#')
        ->toMatch('#<source type="image/webp" srcset="[^"]+/images/logo-ame-92\.webp\?v=[0-9a-f]{8}">#')
        ->toMatch('#<img src="[^"]+/images/logo-ame-92\.png\?v=[0-9a-f]{8}" alt="AMÉ SHOW ROOM Sneakers" width="149" height="92"#');
});

it('lists the store categories from Bagisto in the menu (RF-02)', function () {
    $this->get('/_ame-header-prueba')
        ->assertSee('<nav id="ame-menu" class="ame-header__nav" aria-label="Categorías">', false)
        ->assertSee('<a href="'.$this->hombre->url.'">Hombre</a>', false)
        ->assertSee('<a href="'.$this->mujer->url.'">Mujer</a>', false);
});

it('hides categories that Filo turned off in the admin', function () {
    $this->mujer->update(['status' => 0]);

    $this->get('/_ame-header-prueba')
        ->assertSee('>Hombre</a>', false)
        ->assertDontSee('>Mujer</a>', false);
});

it('has a labelled search box that uses the Bagisto search page (RF-02)', function () {
    $this->get('/_ame-header-prueba')
        ->assertSee('<form class="ame-header__search" role="search" action="'.route('shop.search.index').'" method="get">', false)
        ->assertSee('<label class="sr-only" for="ame-q">Buscar tenis</label>', false)
        ->assertSee('<input id="ame-q" class="ame-header__q" type="search" name="query"', false);
});

it('links the account and the cart with accessible names (RF-02)', function () {
    $this->get('/_ame-header-prueba')
        ->assertSee('href="'.route('shop.customers.account.index').'" aria-label="Mi cuenta"', false)
        ->assertSee('href="'.route('shop.checkout.cart.index').'" aria-label="Carrito"', false);
});

it('shows how many pairs are in the cart (RF-02)', function () {
    // Mocking the Bagisto Cart facade hangs the request (Bagisto calls other cart methods);
    // the real cart is covered end to end in T10 (add to cart → counter).
    $navigation = Mockery::mock(Navigation::class, [app(CategoryRepository::class)])->makePartial();
    $navigation->shouldReceive('cartQuantity')->andReturn(3);
    $this->instance(Navigation::class, $navigation);

    $this->get('/_ame-header-prueba')
        ->assertSee('<span class="ame-header__count" data-ame-cart-count>3</span>', false);
});

it('hides the counter when the cart is empty', function () {
    $this->get('/_ame-header-prueba')
        ->assertSee('<span class="ame-header__count" data-ame-cart-count hidden>0</span>', false);
});

it('does not publish the development preview outside APP_ENV=local', function () {
    expect(Route::has('ame.preview'))->toBeFalse();
});

it('has a phone menu button wired to the menu, loaded with a deferred vanilla script (D2)', function () {
    $html = $this->get('/_ame-header-prueba')->getContent();

    expect($html)
        ->toContain('<button class="ame-header__burger" type="button" aria-controls="ame-menu" aria-expanded="false" aria-label="Abrir menú" data-ame-menu-toggle>')
        ->toMatch('#<script src="[^"]+/js/ame\.js\?v=[0-9a-f]{8}" defer></script>#');
});
