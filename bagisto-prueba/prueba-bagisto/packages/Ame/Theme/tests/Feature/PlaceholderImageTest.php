<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Support\ThemeAsset;
use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Tests\Concerns\AdminTestBench;

uses(AdminTestBench::class);

beforeEach(function () {
    StoreProducts::importMini();
    $this->af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000); // imported products have no photo
});

it('ships a light AMÉ placeholder with the product photo proportions (RF-09, D9)', function () {
    $svg = file_get_contents(ThemeAsset::sourceDir().'/images/producto-sin-foto.svg');

    expect($svg)
        ->toContain('viewBox="0 0 560 610"')
        ->toContain('AMÉ');
    expect(strlen($svg))->toBeLessThan(3 * 1024);
});

it('gives products without a photo the AMÉ image everywhere Bagisto asks for one (RF-09)', function () {
    // The last request was the admin save (activate). The admin panel keeps Bagisto images on
    // purpose (TemplateRegistry::currentTheme() is null there), so ask from a store request.
    $this->get('/')->assertOk();

    $images = product_image()->getGalleryImages($this->af1);

    expect($images[0]['large_image_url'])->toContain('/themes/shop/ame/images/producto-sin-foto.svg?v=')
        ->and($images[0]['small_image_url'])->toContain('producto-sin-foto.svg');
});

it('never shows the Bagisto placeholder on the product page (RF-09, RF-11)', function () {
    $this->get('/'.$this->af1->url_key)
        ->assertOk()
        ->assertSee('producto-sin-foto.svg')
        ->assertDontSee('product-placeholder');
});

it('uses the AMÉ image in the Bagisto cart too (RF-09, RF-10)', function () {
    $response = $this->postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $this->af1->id, 'quantity' => 1,
        'selected_configurable_option' => $this->af1->variants->first()->id,
    ])->assertOk();

    expect($response->getContent())
        ->toContain('producto-sin-foto.svg')
        ->not->toContain('product-placeholder');
});

it('goes back to the Bagisto image when the store returns to the default theme', function () {
    DB::table('channels')->where('code', 'default')->update(['theme' => 'default']);
    core()->getCurrentChannel()->refresh();

    expect(product_image()->getPlaceholderUrl('large'))->toContain('large-product-placeholder');
});
