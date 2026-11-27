<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Category\Models\Category;
use Webkul\Product\Models\Product;

uses(AdminTestBench::class);

/** @return array<int, int> product ids of the cards, in page order */
function cardIds(string $html): array
{
    preg_match_all('#<article class="ame-card" data-product-id="(\d+)">#', $html, $ids);

    return array_map('intval', $ids[1]);
}

beforeEach(function () {
    StoreProducts::importMini();

    $this->hombre = Category::whereHas('translations', fn ($q) => $q->where('slug', 'hombre'))->firstOrFail();

    // Activate every Hombre product of the mini Excel (UNISEX included) like Filo does; the rest stay inactive.
    $this->active = Product::where('type', 'configurable')
        ->whereHas('categories', fn ($q) => $q->where('categories.id', $this->hombre->id))
        ->pluck('sku')
        ->map(fn ($sku) => StoreProducts::activate($this, $sku, 230000))
        ->all();

    $this->html = $this->get('/hombre')->assertOk()->getContent();
});

it('is an own page with the category name as the only h1 (RF-06, RF-12)', function () {
    expect($this->html)
        ->toContain('<header class="ame-header ame-band">')
        ->not->toContain('themes/shop/default/build')
        ->toContain('<h1 class="ame-category__title">Hombre</h1>');

    expect(substr_count($this->html, '<h1'))->toBe(1);
});

it('lists exactly the products the Bagisto API gives for the category, in the same order (D7)', function () {
    $api = $this->getJson('/api/products?category_id='.$this->hombre->id)->assertOk()->json('data.*.id');

    expect(count($this->active))->toBeGreaterThanOrEqual(3)
        ->and(cardIds($this->html))->toBe(array_map('intval', $api));
});

it('shows each card with photo, name and price, linking to the product (RF-07)', function () {
    $af1 = collect($this->active)->firstWhere('sku', StoreProducts::AF1);

    expect($this->html)
        ->toMatch('#<article class="ame-card" data-product-id="'.$af1->id.'">\s*<a class="ame-card__link" href="'.preg_quote(route('shop.product_or_category.index', $af1->url_key), '#').'">#')
        ->toMatch('#<img class="ame-card__photo" src="[^"]+" alt="'.preg_quote(e($af1->name), '#').'" width="350" height="360"#')
        ->toContain('<h2 class="ame-card__name">'.e($af1->name).'</h2>')
        ->toContain('$ 230.000');
});

it('loads the first photos at once and the rest lazily (RF-13)', function () {
    preg_match_all('#<img class="ame-card__photo"[^>]*>#', $this->html, $photos);

    expect($photos[0][0])->toContain('fetchpriority="high"')->not->toContain('loading="lazy"')
        ->and(end($photos[0]))->toContain('loading="lazy"');
});

it('says so kindly when a category has nothing to show', function () {
    AmeCatalog::category('ninos', 'Niños'); // new category, no products yet
    // In a test, core() keeps the channel root category (and its nested-set bounds) from earlier
    // requests; in production every visit loads it again. Reload it like a new visit would.
    core()->getCurrentChannel()->unsetRelation('root_category');

    $this->get('/ninos')
        ->assertOk()
        ->assertSee('Pronto llegan más pares a esta sección.')
        ->assertDontSee('class="ame-card"', false);
});
