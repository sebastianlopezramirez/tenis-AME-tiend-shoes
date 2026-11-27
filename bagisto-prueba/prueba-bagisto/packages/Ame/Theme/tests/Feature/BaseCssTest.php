<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Support\ThemeAsset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

/** @return array<string, string> CSS custom properties declared in critical.css */
function ameCssVariables(): array
{
    $css = file_get_contents(ThemeAsset::sourceDir().'/css/critical.css');
    preg_match_all('/--([\w-]+)\s*:\s*(#[0-9A-Fa-f]{6})\b/', $css, $matches);

    return array_combine($matches[1], array_map('strtoupper', $matches[2]));
}

/** WCAG 2.1 contrast ratio between two #RRGGBB colors. */
function contrastRatio(string $a, string $b): float
{
    $luminance = function (string $hex): float {
        $channels = array_map(function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };

    [$light, $dark] = [max($luminance($a), $luminance($b)), min($luminance($a), $luminance($b))];

    return ($light + 0.05) / ($dark + 0.05);
}

beforeEach(function () {
    Route::get('/_ame-css-prueba', fn () => Blade::render(
        '<x-ame::layout title="Prueba"><h1>Hola</h1></x-ame::layout>'
    ))->middleware('web');
});

it('declares the prototype palette as CSS variables (RF-01)', function () {
    expect(ameCssVariables())->toMatchArray([
        'bg' => '#FDFAF5',
        'surface' => '#F0E9DC',
        'border' => '#D8CEBC',
        'text' => '#1A1611',
        'accent' => '#E8202A',
        'band' => '#000000',
    ]);
});

it('keeps every text color at WCAG AA contrast or better (RF-13)', function (string $text, string $background) {
    $vars = ameCssVariables();
    $color = fn (string $value) => str_starts_with($value, '#') ? $value : $vars[$value];

    expect(contrastRatio($color($text), $color($background)))->toBeGreaterThanOrEqual(4.5);
})->with([
    'text on bg' => ['text', 'bg'],
    'text on surface' => ['text', 'surface'],
    'secondary text on bg' => ['text-2', 'bg'],
    'secondary text on surface' => ['text-2', 'surface'],
    'red text on bg' => ['accent-text', 'bg'],
    'price on card' => ['price', 'card-bg'],
    'white on red button' => ['#FFFFFF', 'accent-text'],
    'white on black button' => ['#FFFFFF', 'btn-add'],
    'band text on band' => ['band-text', 'band'],
    'footer secondary text on band' => ['band-2', 'band'],
    'white ribbon text on red' => ['#FFFFFF', 'accent-text'],
]);

it('inlines the critical CSS and the fonts so the header paints at once (D3, D4)', function () {
    $html = $this->get('/_ame-css-prueba')->getContent();

    expect($html)
        ->toContain('<style>')
        ->toContain('--bg:#FDFAF5')
        ->toContain("font-family:'Bebas Neue'")
        ->toContain('font-display:swap')
        ->toMatch('#<link rel="preload" href="[^"]+/fonts/bebas-neue-latin\.woff2\?v=[0-9a-f]{8}" as="font" type="font/woff2" crossorigin>#');
});

it('uses 2 products per row on phones and 4 on desktop (RF-06)', function () {
    $css = file_get_contents(ThemeAsset::sourceDir().'/css/ame.css');

    expect($css)
        ->toContain('.ame-grid')
        ->toContain('repeat(2, minmax(0, 1fr))')
        ->toContain('repeat(4, minmax(0, 1fr))');
});
