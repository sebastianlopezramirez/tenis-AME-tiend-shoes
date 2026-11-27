<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

/** A throw-away page built with the AMÉ layout, like home/category/product will be. */
beforeEach(function () {
    Route::get('/_ame-layout-prueba', fn () => Blade::render(
        '<x-ame::layout title="Página de prueba | AMÉ" description="Descripción de prueba para Google.">'
        .'<h1>Hola AMÉ</h1>'
        .'</x-ame::layout>'
    ))->middleware('web');
});

it('renders an own page with its title, description and language (D2, RF-12)', function () {
    $this->get('/_ame-layout-prueba')
        ->assertOk()
        ->assertSee('<html lang="es-CO">', false)
        ->assertSee('<title>Página de prueba | AMÉ</title>', false)
        ->assertSee('<meta name="description" content="Descripción de prueba para Google.">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1">', false)
        ->assertSee('<h1>Hola AMÉ</h1>', false);
});

it('links ame.css with a content hash so browsers can cache it long (D3)', function () {
    $html = $this->get('/_ame-layout-prueba')->getContent();

    expect($html)->toMatch('#<link rel="stylesheet" href="[^"]*/themes/shop/ame/css/ame\.css\?v=[0-9a-f]{8}">#');
});

it('does not load the Bagisto Vue bundle on own pages (D2, RF-13)', function () {
    $html = $this->get('/_ame-layout-prueba')->getContent();

    expect($html)
        ->not->toContain('themes/shop/default/build')
        ->not->toContain('type="module"')
        ->not->toContain('<v-');
});

it('exposes the CSRF token for the vanilla add-to-cart (D8)', function () {
    expect($this->get('/_ame-layout-prueba')->getContent())
        ->toMatch('#<meta name="csrf-token" content="[^"]+">#');
});
