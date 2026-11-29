<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T26 (Fase 7): the search results page (/search, reached from the AMÉ header) is ours, in Blade, and
 * lists exactly what Bagisto's /api/products returns for the same words and filters (RF-06, RF-07, RF-11).
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\FPC\Tests\Concerns\FPCTestBench;
use Webkul\Product\Models\Product;

uses(AdminTestBench::class, FPCTestBench::class);

const TN_SEARCH = 'nike-tn-2025-negro-completo-hombre';

/** @return array<int, int> product ids of the cards, in page order */
function searchCardIds(string $html): array
{
    preg_match_all('#<article class="ame-card" data-product-id="(\d+)">#', $html, $ids);

    return array_map('intval', $ids[1]);
}

/** @return array<int, int> product ids Bagisto's API returns for the same query */
function searchApiIds($test, array $query): array
{
    return array_map('intval', $test->getJson('/api/products?'.http_build_query($query))->json('data.*.id'));
}

beforeEach(function () {
    StoreProducts::importMini();
    StoreProducts::activate($this, StoreProducts::AF1, 150000);
    StoreProducts::activate($this, TN_SEARCH, 230000);
});

it('lists the same products as Bagisto\'s search API, with AMÉ cards (RF-07)', function () {
    $ids = searchCardIds($this->get('/search?query=nike')->assertOk()->getContent());

    expect($ids)->not->toBeEmpty()
        ->toBe(searchApiIds($this, ['query' => 'nike']))
        ->toContain((int) Product::where('sku', StoreProducts::AF1)->value('id'));
});

it('keeps the words when filtering, and still matches the API (RF-06)', function () {
    $size = (int) DB::table('attribute_options')
        ->where('attribute_id', DB::table('attributes')->where('code', 'size')->value('id'))
        ->where('admin_name', '9.5')->value('id');

    $html = $this->get('/search?'.http_build_query(['query' => 'nike', 'size' => [$size]]))->assertOk()->getContent();

    expect(searchCardIds($html))->toBe(searchApiIds($this, ['query' => 'nike', 'size' => $size]))
        ->and($html)->toContain('<input type="hidden" name="query" value="nike">');
});

it('uses the AMÉ layout without Vue, one h1, and keeps search pages out of Google (RF-11, RF-12)', function () {
    $html = $this->get('/search?query=nike')->getContent();

    expect($html)
        ->toContain('/themes/shop/ame/css/ame.css')
        ->not->toContain('themes/shop/default/build')
        ->not->toMatch('/bagisto|webkul|velocity/i')
        ->toMatch('#<title>\s*Resultados para “nike” \| AMÉ SHOW ROOM\s*</title>#u')
        ->toContain('<meta name="robots" content="noindex, follow">')
        ->and(substr_count($html, '<h1'))->toBe(1);
});

it('says so kindly when nothing matches, and offers the categories', function () {
    $html = $this->get('/search?query=zapatoinexistente')->assertOk()->getContent();

    expect(searchCardIds($html))->toBe([])
        ->and($html)->toContain('No encontramos tenis para “zapatoinexistente”')
        ->toContain('href="'.url('/hombre').'"')
        ->toContain('href="'.url('/mujer').'"');
});

it('asks what to look for when the box was sent empty', function () {
    expect($this->get('/search')->assertOk()->getContent())->toContain('Escribe la marca, el modelo o el color');
});

it('never serves search results from the page cache, so a switched-off pair disappears at once', function () {
    $this->useIsolatedPageCache();
    $tn = (int) Product::where('sku', TN_SEARCH)->value('id');

    expect(searchCardIds($this->get('/search?query=nike')->getContent()))->toContain($tn);

    StoreProducts::activate($this, TN_SEARCH, 230000, ['status' => 0]);

    expect(searchCardIds($this->get('/search?query=nike')->getContent()))->not->toContain($tn);
});

it('records the search term for the admin report, like Bagisto\'s search does', function () {
    $this->get('/search?query=nike');

    expect(DB::table('search_terms')->where('term', 'nike')->value('results'))->toBeGreaterThan(0);
});

it('keeps the words in the header search box', function () {
    expect($this->get('/search?query=nike')->getContent())->toMatch('#<input[^>]*name="query"[^>]*value="nike"#');
});
