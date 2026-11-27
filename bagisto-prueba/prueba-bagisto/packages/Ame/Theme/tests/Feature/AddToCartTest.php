<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T10: the product page form sends exactly these fields to Bagisto's cart API with fetch (D8).
 * The browser part (click → counter → message) is checked in Chrome with playwright-core.
 */

use Ame\Theme\Support\ThemeAsset;
use Ame\Theme\Tests\Support\StoreProducts;
use Webkul\Admin\Tests\Concerns\AdminTestBench;

uses(AdminTestBench::class);

beforeEach(function () {
    StoreProducts::importMini();
    $this->af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);
    $this->size40 = $this->af1->variants->firstWhere('sku', '90002');
});

it('adds the chosen size to the cart with the fields of the product form (RF-08, D8)', function () {
    $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $this->af1->id,
        'quantity' => 1,
        'selected_configurable_option' => $this->size40->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.items_qty', 1)
        ->assertJsonStructure(['message']);
});

it('shows the new quantity in the header counter on the next page (RF-02)', function () {
    $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $this->af1->id, 'quantity' => 1, 'selected_configurable_option' => $this->size40->id,
    ])->assertOk();

    $this->get('/'.$this->af1->url_key)
        ->assertSee('<span class="ame-header__count" data-ame-cart-count>1</span>', false);
});

it('refuses a configurable product without a size, so the script can show the message (RF-08)', function () {
    $this->postJson(route('shop.api.checkout.cart.store'), ['product_id' => $this->af1->id, 'quantity' => 1])
        ->assertStatus(400)
        ->assertJsonStructure(['message']);
});

it('ships the vanilla add-to-cart script: CSRF header, JSON, size check and counter update (D8)', function () {
    $js = file_get_contents(ThemeAsset::sourceDir().'/js/ame.js');

    expect($js)
        ->toContain('[data-ame-add-to-cart]')
        ->toContain("'X-CSRF-TOKEN'")
        ->toContain("'Accept': 'application/json'")
        ->toContain('Elige tu talla')
        ->toContain('[data-ame-cart-count]');
});
