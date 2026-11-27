<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T14: the category filters are a plain GET form (works without JS). For every filter the
 * page must show exactly what Bagisto's /api/products returns for the same filter (D7).
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Category\Models\Category;
use Webkul\Product\Models\Product;

uses(AdminTestBench::class);

function filterOptionId(string $attribute, string $adminName): int
{
    return (int) DB::table('attribute_options')
        ->where('attribute_id', DB::table('attributes')->where('code', $attribute)->value('id'))
        ->where('admin_name', $adminName)
        ->value('id');
}

/** @return array<int, int> */
function filterPageIds(string $html): array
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
        ->each(fn ($sku) => StoreProducts::activate($this, $sku, $sku === StoreProducts::AF1 ? 150000 : 230000));
});

/** The page (form style: arrays) and the API (Bagisto style: commas) must list the same ids. */
function assertSameAsApi($test, array $formQuery, array $apiQuery): array
{
    $page = filterPageIds($test->get('/hombre?'.http_build_query($formQuery))->assertOk()->getContent());
    $api = array_map('intval', $test->getJson('/api/products?'.http_build_query(['category_id' => $test->hombre->id] + $apiQuery))->json('data.*.id'));

    expect($page)->toBe($api);

    return $page;
}

it('filters by size (CO) exactly like the API (RF-06)', function () {
    $size40 = filterOptionId('size', '9.5');

    $ids = assertSameAsApi($this, ['size' => [$size40]], ['size' => $size40]);

    expect($ids)->not->toBeEmpty();
});

it('filters by brand exactly like the API (RF-06)', function () {
    $nike = filterOptionId('brand', 'NIKE');

    expect(assertSameAsApi($this, ['brand' => [$nike]], ['brand' => $nike]))->not->toBeEmpty();
});

it('filters by color exactly like the API (RF-06)', function () {
    $negro = filterOptionId('color', 'negro');

    expect(assertSameAsApi($this, ['color' => [$negro]], ['color' => $negro]))->not->toBeEmpty();
});

it('filters by price range exactly like the API (RF-06)', function () {
    $ids = assertSameAsApi($this, ['price_min' => 100000, 'price_max' => 200000], ['price' => '100000,200000']);

    expect($ids)->toBe([Product::where('sku', StoreProducts::AF1)->value('id')]);
});

it('combines several values and several filters exactly like the API', function () {
    $sizes = [filterOptionId('size', '9.5'), filterOptionId('size', '10')];
    $nike = filterOptionId('brand', 'NIKE');

    assertSameAsApi($this, ['size' => $sizes, 'brand' => [$nike]], ['size' => implode(',', $sizes), 'brand' => $nike]);
});

it('also understands links in Bagisto style (commas), e.g. shared by someone', function () {
    $size40 = filterOptionId('size', '9.5');

    assertSameAsApi($this, ['size' => (string) $size40], ['size' => $size40]);
});

it('shows a GET form in the order size (CO) → brand → color → price, remembering the choice (RF-06)', function () {
    $size40 = filterOptionId('size', '9.5');
    $html = $this->get('/hombre?size[]='.$size40)->getContent();

    expect($html)->toContain('<form class="ame-filters__form" action="'.route('shop.product_or_category.index', 'hombre').'" method="get">');

    $order = array_map(fn ($legend) => strpos($html, $legend), ['>Talla (CO)<', '>Marca<', '>Color<', '>Precio<']);
    expect($order)->each->toBeInt()
        ->and($order)->toBe(collect($order)->sort()->values()->all());

    expect($html)
        ->toMatch('#<input type="checkbox" name="size\[\]" value="'.$size40.'" checked>\s*<span>40</span>#')
        ->toContain('name="price_min"')
        ->toContain('name="price_max"')
        ->toContain('Ver resultados');
});
