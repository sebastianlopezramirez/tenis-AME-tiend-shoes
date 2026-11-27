<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Webkul\Admin\Tests\Concerns\AdminTestBench;

uses(AdminTestBench::class);

/** @return array<string, mixed> the Product JSON-LD of the page */
function productJsonLd(string $html): array
{
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);

    return json_decode($match[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR) ?? [];
}

beforeEach(function () {
    StoreProducts::importMini();
    $this->af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);
    $this->url = route('shop.product_or_category.index', $this->af1->url_key);
    $this->html = $this->get($this->url)->assertOk()->getContent();
});

it('has its own title, a description of at most 160 characters and a canonical URL (RF-12)', function () {
    expect($this->html)
        ->toContain('<title>'.e($this->af1->name).' | AMÉ SHOW ROOM</title>')
        ->toContain('<link rel="canonical" href="'.$this->url.'">');

    preg_match('#<meta name="description" content="([^"]+)">#', $this->html, $description);
    expect(mb_strlen(html_entity_decode($description[1])))->toBeGreaterThan(20)->toBeLessThanOrEqual(160);
});

it('describes the product for Google with valid Product JSON-LD (RF-12)', function () {
    $ld = productJsonLd($this->html);

    expect($ld)->toMatchArray([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $this->af1->name,
        'sku' => $this->af1->sku,
        'url' => $this->url,
    ])->and($ld['brand'])->toBe(['@type' => 'Brand', 'name' => 'Nike']);
});

it('gives Google the price in COP and the availability (RF-12)', function () {
    $offer = productJsonLd($this->html)['offers'];

    expect($offer)->toMatchArray([
        '@type' => 'Offer',
        'price' => '230000',
        'priceCurrency' => 'COP',
        'availability' => 'https://schema.org/InStock',
        'itemCondition' => 'https://schema.org/NewCondition',
        'url' => $this->url,
    ])->and($offer['seller'])->toBe(['@type' => 'Organization', 'name' => 'AMÉ SHOW ROOM']);
});

it('does not send the "no photo" image to Google as if it were the product', function () {
    expect(productJsonLd($this->html))->not->toHaveKey('image');
});

it('cannot be broken out of the script tag by a product name', function () {
    expect($this->html)->not->toMatch('#<script type="application/ld\+json">[^<]*</(?!script)#');
});
