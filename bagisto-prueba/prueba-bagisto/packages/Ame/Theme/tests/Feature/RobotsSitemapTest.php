<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T20 / RF-12 (D12): robots.txt that Google and Lighthouse accept, a sitemap with the store's
 * real pages, and links a crawler can follow.
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Tests\Concerns\AdminTestBench;

uses(AdminTestBench::class);

const TN_INACTIVE = 'nike-tn-2025-negro-completo-hombre';

/** @return array<int, string> the <loc> values of the sitemap */
function sitemapLocs(string $xml): array
{
    $doc = simplexml_load_string($xml);
    expect($doc)->not->toBeFalse();

    $locs = [];

    foreach ($doc->url as $url) {
        $locs[] = (string) $url->loc;
    }

    return $locs;
}

beforeEach(function () {
    StoreProducts::importMini();
    $this->af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);
});

it('serves a robots.txt with only directives Lighthouse knows and the sitemap address (RF-12)', function () {
    $response = $this->get('/robots.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/plain');

    $lines = array_filter(array_map('trim', explode("\n", $response->getContent())));

    foreach ($lines as $line) {
        expect($line)->toMatch('/^(User-agent|Allow|Disallow|Sitemap):\s?\S*/i');
    }

    expect($lines)
        ->toContain('User-agent: *')
        ->toContain('Sitemap: '.url('/sitemap.xml'))
        ->toContain('Disallow: /checkout/')
        ->toContain('Disallow: /customer/')
        ->toContain('Disallow: /search')
        ->toContain('Disallow: /api/')
        ->not->toContain('Disallow: /');
});

it('lists the home, the categories and the active products in the sitemap, and nothing else (RF-12)', function () {
    $response = $this->get('/sitemap.xml')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('xml');

    $locs = sitemapLocs($response->getContent());

    expect($locs)
        ->toContain(url('/'))
        ->toContain(url('/hombre'))
        ->toContain(url('/'.StoreProducts::AF1))
        ->not->toContain(url('/'.TN_INACTIVE));

    foreach ($locs as $loc) {
        expect($loc)
            ->toStartWith(url('/'))
            ->not->toContain('?')
            ->not->toContain('/page/');
    }

    expect($locs)->toBe(array_values(array_unique($locs)));
});

it('leaves the size variants out of the sitemap, only the product they belong to (RF-12)', function () {
    $variantKeys = DB::table('product_flat')
        ->whereIn('product_id', $this->af1->variants->pluck('id'))
        ->whereNotNull('url_key')
        ->pluck('url_key');

    expect($variantKeys)->not->toBeEmpty();

    $locs = sitemapLocs($this->get('/sitemap.xml')->getContent());

    foreach ($variantKeys as $key) {
        expect($locs)->not->toContain(url('/'.$key));
    }
});

it('takes a product out of the sitemap when Filo switches it off (RF-12)', function () {
    expect(sitemapLocs($this->get('/sitemap.xml')->getContent()))->toContain(url('/'.StoreProducts::AF1));

    StoreProducts::activate($this, StoreProducts::AF1, 230000, ['status' => 0]);

    expect(sitemapLocs($this->get('/sitemap.xml')->getContent()))->not->toContain(url('/'.StoreProducts::AF1));
});

it('only has links a crawler can follow on the home, category and product pages (RF-12)', function (string $url) {
    preg_match_all('/<a\b[^>]*>/i', $this->get($url)->assertOk()->getContent(), $anchors);

    expect($anchors[0])->not->toBeEmpty();

    foreach ($anchors[0] as $anchor) {
        expect($anchor)
            ->toMatch('/\shref="[^"#][^"]*"|\shref="#[\w-]+"/')
            ->not->toMatch('/href="\s*javascript:/i');
    }
})->with(['/', '/hombre', '/'.StoreProducts::AF1]);
