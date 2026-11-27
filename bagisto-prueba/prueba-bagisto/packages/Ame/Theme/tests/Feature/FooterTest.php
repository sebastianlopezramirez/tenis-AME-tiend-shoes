<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->hombre = AmeCatalog::category('hombre', 'Hombre');

    Route::get('/_ame-pie-prueba', fn () => Blade::render(
        '<x-ame::layout title="Prueba"><h1>Hola</h1></x-ame::layout>'
    ))->middleware('web');
});

it('reads the store contact data from config/ame-theme.php, WhatsApp from AME_WHATSAPP (D10)', function () {
    expect(config('ame-theme.whatsapp'))->toBe('573137921336')
        ->and(config('ame-theme.instagram'))->toBe(['ame_show.room', 'ame_outlet.showroom'])
        ->and(file_get_contents(dirname(__DIR__, 2).'/src/Config/ame-theme.php'))->toContain("env('AME_WHATSAPP'");
});

it('shows the shipping ribbon above the header (RF-03)', function () {
    $html = $this->get('/_ame-pie-prueba')->getContent();

    expect($html)->toContain('<p class="ame-ribbon">Envíos a toda Colombia · El flete se paga al recibir</p>');
    expect(strpos($html, 'class="ame-ribbon"'))->toBeLessThan(strpos($html, '<header class="ame-header'));
});

it('shows the black footer with logo, categories, Instagram, WhatsApp, phrase and © (RF-04)', function () {
    $year = date('Y');

    $this->get('/_ame-pie-prueba')
        ->assertSee('<footer class="ame-footer ame-band">', false)
        ->assertSee('alt="AMÉ SHOW ROOM Sneakers"', false)
        ->assertSee('loading="lazy"', false)
        ->assertSee('<a href="'.$this->hombre->url.'">Hombre</a>', false)
        ->assertSee('href="https://www.instagram.com/ame_show.room/" rel="noopener" target="_blank">@ame_show.room</a>', false)
        ->assertSee('href="https://www.instagram.com/ame_outlet.showroom/" rel="noopener" target="_blank">@ame_outlet.showroom</a>', false)
        ->assertSee('href="https://wa.me/573137921336" rel="noopener" target="_blank">WhatsApp 313 792 1336</a>', false)
        ->assertSee('Para que AMÉS cada par')
        ->assertSee("© {$year} AMÉ SHOW ROOM", false);
});

it('changes the WhatsApp number everywhere without touching code (D10)', function () {
    config(['ame-theme.whatsapp' => '573001112233']);

    $this->get('/_ame-pie-prueba')
        ->assertSee('href="https://wa.me/573001112233"', false)
        ->assertSee('WhatsApp 300 111 2233')
        ->assertDontSee('3137921336');
});

it('never mentions Bagisto or Webkul in the frame of the page (RF-11)', function () {
    $html = $this->get('/_ame-pie-prueba')->getContent();

    expect(strtolower($html))->not->toContain('bagisto')->not->toContain('webkul');
});
