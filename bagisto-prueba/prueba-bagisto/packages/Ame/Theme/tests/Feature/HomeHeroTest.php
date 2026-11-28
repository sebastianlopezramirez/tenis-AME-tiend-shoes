<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T17: home cover (logo + phrase + Hombre/Mujer) and the exact SEO of the spec (RF-05, RF-12).
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;

beforeEach(function () {
    $this->hombre = AmeCatalog::category('hombre', 'Hombre');
    $this->mujer = AmeCatalog::category('mujer', 'Mujer');
    core()->getCurrentChannel()->unsetRelation('root_category');

    $this->html = $this->get('/')->assertOk()->getContent();
});

it('has the exact title and description of the spec (RF-12)', function () {
    expect($this->html)
        ->toContain('<title>AMÉ SHOW ROOM | Tenis en Envigado</title>')
        ->toContain('<meta name="description" content="Tenis Nike, Adidas, New Balance y On para hombre y mujer. 2 locales en Envigado y envíos a toda Colombia.">')
        ->toContain('<link rel="canonical" href="'.route('shop.home.index').'">');
});

it('opens with the logo as the only h1, readable by Google (RF-05, RF-12)', function () {
    expect(substr_count($this->html, '<h1'))->toBe(1)
        ->and($this->html)->toMatch('#<h1 class="ame-hero__title">\s*<picture>.*?<img src="[^"]+logo-ame-560\.png\?v=[0-9a-f]{8}" alt="AMÉ SHOW ROOM" width="560" height="347" fetchpriority="high"#s')
        ->toMatch('#<span class="sr-only">Tenis en Envigado</span>\s*</h1>#');
});

it('shows the phrase "Para que AMÉS cada par" in the cover (RF-05)', function () {
    expect($this->html)->toContain('<p class="ame-hero__phrase">Para que AMÉS cada par</p>');
});

it('links to Hombre and Mujer from the cover (RF-05)', function () {
    preg_match('#<section class="ame-hero ame-band"[^>]*>(.*?)</section>#s', $this->html, $hero);

    expect($hero[1] ?? '')
        ->toContain('<a class="ame-btn ame-btn--light" href="'.$this->hombre->url.'">Hombre</a>')
        ->toContain('<a class="ame-btn ame-btn--light" href="'.$this->mujer->url.'">Mujer</a>');
});

it('comes before the product sections', function () {
    expect(strpos($this->html, 'class="ame-hero'))->toBeLessThan(strpos($this->html, '</main>'))
        ->and(strpos($this->html, 'class="ame-hero'))->toBeGreaterThan(strpos($this->html, '<main id="contenido">'));
});
