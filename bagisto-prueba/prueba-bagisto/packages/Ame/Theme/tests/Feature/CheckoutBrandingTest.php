<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T18: cart and checkout keep Bagisto's Vue (the purchase logic is untouched) and get the AMÉ
 * identity through Bagisto's own view hooks (view_render_event), plus the freight notice (RF-10, D2).
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Webkul\Admin\Tests\Concerns\AdminTestBench;

uses(AdminTestBench::class);

const FREIGHT = 'El flete se paga al recibir (Interrapidísimo)';

beforeEach(function () {
    StoreProducts::importMini();
    $af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);

    $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $af1->id, 'quantity' => 1, 'selected_configurable_option' => $af1->variants->first()->id,
    ])->assertOk();
});

it('keeps Bagisto\'s Vue on the cart and adds the AMÉ stylesheet and fonts (D2)', function () {
    $html = $this->get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($html)
        ->toMatch('#themes/shop/default/build/assets/app-[^"]+\.js#')
        ->toMatch('#<link rel="stylesheet" href="[^"]+/themes/shop/ame/css/ame-checkout\.css\?v=[0-9a-f]{8}">#')
        ->toContain("font-family:'Bebas Neue'");
});

it('shows the AMÉ ribbon and black band with the AMÉ logo instead of Bagisto\'s (RF-10, RF-11)', function () {
    $html = $this->get(route('shop.checkout.cart.index'))->getContent();

    expect($html)
        ->toContain('<p class="ame-ribbon">Envíos a toda Colombia · El flete se paga al recibir</p>')
        ->toContain('<header class="ame-header ame-band ame-co-bar">')
        ->toMatch('#<a class="ame-header__logo" href="'.preg_quote(route('shop.home.index'), '#').'">\s*<picture>#')
        // Bagisto's own header stays (guest sign-in link), wrapped so its logo can be hidden.
        ->toMatch('#<div class="ame-co-base">\s*<!-- Page Header -->#');
});

it('tells the customer next to the total that the freight is paid on delivery (RF-10)', function () {
    expect($this->get(route('shop.checkout.cart.index'))->getContent())->toContain(FREIGHT);
});

it('brands the checkout the same way, with the freight notice in its summary (RF-10)', function () {
    $html = $this->get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('css/ame-checkout.css')
        ->toContain('<header class="ame-header ame-band ame-co-bar">')
        ->toContain('<div class="ame-co-base">')
        ->toContain(FREIGHT);
});

it('does not touch other Bagisto pages, and own pages still have no Vue (D2)', function () {
    // The account pages are branded since T23 (AccountBrandingTest); contact is still Bagisto's own.
    expect($this->get(route('shop.home.contact_us'))->getContent())->not->toContain('ame-checkout.css');

    expect($this->get('/'.StoreProducts::AF1)->getContent())
        ->not->toContain('ame-checkout.css')
        ->not->toContain('themes/shop/default/build');
});
