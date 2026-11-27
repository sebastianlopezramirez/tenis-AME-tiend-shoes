<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T15: real pagination links (Google can follow them) and the SEO tags of each listing page (RF-12).
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Category\Models\Category;
use Webkul\Core\Core;
use Webkul\Product\Models\Product;

uses(AdminTestBench::class);

/** @return array<int, int> */
function listingIds(string $html): array
{
    preg_match_all('#<article class="ame-card" data-product-id="(\d+)">#', $html, $ids);

    return array_map('intval', $ids[1]);
}

beforeEach(function () {
    StoreProducts::importMini();
    $this->hombre = Category::whereHas('translations', fn ($q) => $q->where('slug', 'hombre'))->firstOrFail();

    Product::where('type', 'configurable')
        ->whereHas('categories', fn ($q) => $q->where('categories.id', $this->hombre->id))
        ->pluck('sku')
        ->each(fn ($sku) => StoreProducts::activate($this, $sku, 230000));

    // 5 Hombre products, 2 per page → 3 pages. Same setting Filo has in the admin panel.
    DB::table('core_config')->insert(['code' => 'catalog.products.storefront.products_per_page', 'value' => '2', 'channel_code' => 'default', 'locale_code' => null]);
    DB::table('core_config')->insert(['code' => 'catalog.products.storefront.products_per_page', 'value' => '2', 'channel_code' => null, 'locale_code' => null]);
    app()->forgetInstance(Core::class);

    $this->base = route('shop.product_or_category.index', 'hombre');
});

it('paginates with real links that open the next and previous pages (RF-12)', function () {
    $page1 = $this->get('/hombre')->assertOk()->getContent();

    expect(listingIds($page1))->toHaveCount(2)
        ->and($page1)->toContain('<nav class="ame-pager" aria-label="Páginas">')
        ->toContain('Página 1 de 3')
        ->toContain('<a class="ame-btn ame-btn--ghost" href="'.$this->base.'?page=2" rel="next">Siguiente</a>')
        ->not->toContain('rel="prev"');

    $page2 = $this->get('/hombre?page=2')->assertOk()->getContent();

    expect(listingIds($page2))->toHaveCount(2)
        ->and(array_intersect(listingIds($page1), listingIds($page2)))->toBe([])
        ->and($page2)->toContain('Página 2 de 3')
        // page 1 is the plain URL: never ?page=1 (it would be a duplicate for Google)
        ->toContain('<a class="ame-btn ame-btn--ghost" href="'.$this->base.'" rel="prev">Anterior</a>')
        ->toContain('href="'.$this->base.'?page=3" rel="next"');
});

it('keeps the filters when moving between pages', function () {
    $nike = (int) DB::table('attribute_options')->where('admin_name', 'NIKE')->value('id');

    $html = $this->get('/hombre?brand[]='.$nike)->getContent();

    expect($html)->toContain('href="'.$this->base.'?brand%5B0%5D='.$nike.'&amp;page=2" rel="next"');
});

it('hides the pager when everything fits in one page', function () {
    expect($this->get('/hombre?price_min=999999')->getContent())->not->toContain('ame-pager');
});

it('gives every page its own title, one h1, a description and a canonical (RF-12)', function () {
    $page1 = $this->get('/hombre')->getContent();
    $page2 = $this->get('/hombre?page=2')->getContent();

    expect($page1)
        ->toContain('<title>Hombre | AMÉ SHOW ROOM</title>')
        ->toContain('<link rel="canonical" href="'.$this->base.'">')
        ->toMatch('#<meta name="description" content="Tenis para hombre[^"]{20,140}">#')
        ->and(substr_count($page1, '<h1'))->toBe(1);

    expect($page2)
        ->toContain('<title>Hombre · Página 2 | AMÉ SHOW ROOM</title>')
        ->toContain('<link rel="canonical" href="'.$this->base.'?page=2">')
        ->and(substr_count($page2, '<h1'))->toBe(1);
});

it('uses the meta title and description Filo writes in the admin when there are any', function () {
    DB::table('category_translations')->where('category_id', $this->hombre->id)->update([
        'meta_title' => 'Tenis de hombre en Envigado', 'meta_description' => 'Los mejores tenis de hombre en Envigado.',
    ]);

    $this->get('/hombre')
        ->assertSee('<title>Tenis de hombre en Envigado | AMÉ SHOW ROOM</title>', false)
        ->assertSee('<meta name="description" content="Los mejores tenis de hombre en Envigado.">', false);
});

it('does not repeat the brand when Filo already wrote it in the meta title (found in development)', function () {
    DB::table('category_translations')->where('category_id', $this->hombre->id)->update(['meta_title' => 'Tenis para Hombre | AMÉ SHOW ROOM']);

    $this->get('/hombre')->assertSee('<title>Tenis para Hombre | AMÉ SHOW ROOM</title>', false);
    $this->get('/hombre?page=2')->assertSee('<title>Tenis para Hombre · Página 2 | AMÉ SHOW ROOM</title>', false);
});

it('keeps filtered and sorted combinations out of Google, pointing to the plain category', function () {
    $html = $this->get('/hombre?price_min=100000')->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="noindex, follow">')
        ->toContain('<link rel="canonical" href="'.$this->base.'">');

    expect($this->get('/hombre?page=2')->getContent())->not->toContain('noindex');
});
