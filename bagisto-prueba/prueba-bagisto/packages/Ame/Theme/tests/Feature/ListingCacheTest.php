<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Bagisto's page-cache key ignores the query string (Webkul\FPC\Hasher\DefaultHasher), which was
 * fine while its category page loaded products with Vue. Our pages render filters and pages in the
 * HTML, so /hombre?size[]=… must never be answered with the cached /hombre.
 */

use Ame\Theme\Support\AmeCacheProfile;
use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Http\Request;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\FPC\CacheProfiles\FullPageCacheProfile;
use Webkul\FPC\Tests\Concerns\FPCTestBench;
use Webkul\Product\Models\Product;

uses(AdminTestBench::class, FPCTestBench::class);

it('is the page-cache profile of the store, built on Bagisto\'s', function () {
    expect(config('responsecache.cache_profile'))->toBe(AmeCacheProfile::class)
        ->and(new AmeCacheProfile)->toBeInstanceOf(FullPageCacheProfile::class);
});

it('keeps caching the plain category page and skips filtered, sorted or paginated ones', function (string $query, bool $cached) {
    config(['responsecache.enabled' => true]);

    expect((new AmeCacheProfile)->enabled(Request::create('/hombre'.$query)))->toBe($cached);
})->with([
    'plain' => ['', true],
    'size filter' => ['?size[]=11', false],
    'brand filter' => ['?brand=5', false],
    'price' => ['?price_min=100000', false],
    'page 2' => ['?page=2', false],
    'sort' => ['?sort=price-asc', false],
    'campaign tag only' => ['?utm_source=instagram', true],
]);

it('never answers a filtered visit with the cached unfiltered page (RF-06)', function () {
    StoreProducts::importMini();
    StoreProducts::activate($this, StoreProducts::AF1, 150000);
    StoreProducts::activate($this, 'nike-tn-2025-negro-completo-hombre', 230000);

    $this->useIsolatedPageCache();
    config(['responsecache.add_cache_time_header' => true]);

    // Visitor A opens /hombre → cached with both products.
    $this->get('/hombre')->assertSee('data-product-id="'.Product::where('sku', StoreProducts::AF1)->value('id').'"', false);

    // Visitor B filters by price: must get a fresh page with only the AF1.
    $response = $this->get('/hombre?price_min=100000&price_max=200000');

    $response->assertHeaderMissing(config('responsecache.cache_time_header_name'))
        ->assertDontSee('data-product-id="'.Product::where('sku', 'nike-tn-2025-negro-completo-hombre')->value('id').'"', false)
        ->assertSee('<span class="ame-filters__badge">1</span>', false);
});
