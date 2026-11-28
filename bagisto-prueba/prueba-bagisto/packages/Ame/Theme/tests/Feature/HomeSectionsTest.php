<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T16: home sections driven by Filo's admin switches "Nuevo" and "Destacado", plus real sales (RF-05, D6).
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Product\Models\Product;
use Webkul\Shop\Tests\Concerns\ShopTestBench;

uses(AdminTestBench::class, ShopTestBench::class);

const TN = 'nike-tn-2025-negro-completo-hombre';

/** @return array<int, int> product ids of the cards inside one home section */
function sectionIds(string $html, string $key): array
{
    if (! preg_match('#<section class="ame-wrap ame-section ame-home__'.$key.'"[^>]*>(.*?)</section>#s', $html, $section)) {
        return [];
    }

    preg_match_all('#data-product-id="(\d+)"#', $section[1], $ids);

    return array_map('intval', $ids[1]);
}

function productId(string $sku): int
{
    return (int) Product::where('sku', $sku)->value('id');
}

beforeEach(function () {
    StoreProducts::importMini();
});

it('shows "Lo nuevo" and "Tendencia" from the admin switches and hides empty sections (RF-05)', function () {
    StoreProducts::activate($this, StoreProducts::AF1, 230000, ['new' => 1]);
    StoreProducts::activate($this, TN, 230000, ['featured' => 1]);

    $html = $this->get('/')->assertOk()->getContent();

    expect(sectionIds($html, 'new'))->toBe([productId(StoreProducts::AF1)])
        ->and(sectionIds($html, 'featured'))->toBe([productId(TN)])
        ->and($html)->toContain('>Lo nuevo</h2>')
        ->toContain('>Tendencia</h2>')
        ->not->toContain('>Más comprados</h2>'); // no sales yet
});

it('moves a product between sections when Filo flips the switches (RF-05)', function () {
    StoreProducts::activate($this, StoreProducts::AF1, 230000, ['new' => 1]);
    expect(sectionIds($this->get('/')->getContent(), 'new'))->toBe([productId(StoreProducts::AF1)]);

    StoreProducts::activate($this, StoreProducts::AF1, 230000, ['featured' => 1]); // "Nuevo" off, "Destacado" on
    $html = $this->get('/')->getContent();

    expect($html)->not->toContain('>Lo nuevo</h2>')
        ->and(sectionIds($html, 'featured'))->toBe([productId(StoreProducts::AF1)]);
});

it('shows at most 4 per section, the same first 4 the Bagisto API gives', function () {
    Product::where('type', 'configurable')->pluck('sku')
        ->each(fn ($sku) => StoreProducts::activate($this, $sku, 230000, ['new' => 1]));

    $api = array_map('intval', $this->getJson('/api/products?new=1')->json('data.*.id'));
    $home = sectionIds($this->get('/')->getContent(), 'new');

    expect(count($api))->toBeGreaterThan(4)
        ->and($home)->toBe(array_slice($api, 0, 4));
});

it('ranks "Más comprados" by pairs actually sold, skipping inactive products (RF-05)', function () {
    $af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);
    $tn = StoreProducts::activate($this, TN, 230000);

    StoreProducts::placeOrder($this, $tn, '90004', 1);
    StoreProducts::placeOrder($this, $af1, '90001', 2);

    expect(sectionIds($this->get('/')->getContent(), 'best'))->toBe([$af1->id, $tn->id]);

    // Filo turns the TN off in the admin → it leaves the section even though it sold
    // (the admin save also makes Bagisto forget the cached home page).
    StoreProducts::activate($this, TN, 230000, ['status' => 0]);

    expect(sectionIds($this->get('/')->getContent(), 'best'))->toBe([$af1->id]);
});

it('uses its own page: AMÉ layout without Bagisto Vue', function () {
    StoreProducts::activate($this, StoreProducts::AF1, 230000, ['new' => 1]);

    expect($this->get('/')->getContent())
        ->toContain('<header class="ame-header ame-band">')
        ->not->toContain('themes/shop/default/build');
});
