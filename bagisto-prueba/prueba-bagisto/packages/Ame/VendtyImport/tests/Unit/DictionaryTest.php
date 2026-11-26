<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Parsing\Dictionary;

it('corrects the known misspelled brands (RF-06)', function (string $raw, string $expected) {
    expect(app(Dictionary::class)->brand($raw))->toBe($expected);
})->with([
    'NKE' => ['NKE', 'NIKE'],
    'REEBOOK' => ['REEBOOK', 'REEBOK'],
    'OFF' => ['OFF', 'OFF WHITE'],
    'LV' => ['LV', 'LOUIS VUITTON'],
    'already right' => ['NEW BALANCE', 'NEW BALANCE'],
    'lower case and spaces' => ['  new   balance ', 'NEW BALANCE'],
    'accents removed' => ['ASÍCS', 'ASICS'],
]);

it('normalizes color words: lower case, no accents, single spaces (RF-06)', function (string $raw, string $expected) {
    expect(app(Dictionary::class)->color($raw))->toBe($expected);
})->with([
    'accent' => ['Café beige', 'cafe beige'],
    'capitals' => ['CAFE', 'cafe'],
    'spaces' => ['  negro   blanco ', 'negro blanco'],
]);

it('reads the corrections from config, so a new one needs no code change (D5)', function () {
    config(['ame-vendty.brands.ADIDDAS' => 'ADIDAS']);

    expect(app(Dictionary::class)->brand('adiddas'))->toBe('ADIDAS');
});
