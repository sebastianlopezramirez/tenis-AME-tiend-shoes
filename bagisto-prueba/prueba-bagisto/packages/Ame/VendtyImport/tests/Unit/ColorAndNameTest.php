<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Parsing\ColorResolver;
use Ame\VendtyImport\Parsing\ProductNamer;

/** Color options that exist today in the "color" attribute (admin names). */
function currentColorOptions(): array
{
    return ['rojo', 'negro', 'gris', 'verde', 'blanco', 'beige', 'azul', 'cafe', 'amarillo', 'rosado', 'plateado'];
}

it('picks the first word that matches an existing color option (RF-08)', function (string $vendtyColor, string $expected) {
    $result = app(ColorResolver::class)->resolve($vendtyColor, currentColorOptions());

    expect($result->color)->toBe($expected)->and($result->isNew)->toBeFalse();
})->with([
    'first word' => ['beige gris negro', 'beige'],
    'skips unknown words (real row 2523)' => ['cage beige plata', 'beige'],
    'accent and capitals' => ['Café beige', 'cafe'],
    'dictionary plata → plateado' => ['plata negro', 'plateado'],
]);

it('marks a new color with the first word when nothing matches (RF-08)', function () {
    $result = app(ColorResolver::class)->resolve('iris', currentColorOptions());

    expect($result->color)->toBe('iris')->and($result->isNew)->toBeTrue();
});

it('names the product "Modelo Color – Género" in title case (RF-12)', function (array $parts, string $name, string $urlKey) {
    $namer = new ProductNamer;

    expect($namer->name(...$parts))->toBe($name)
        ->and($namer->urlKey(...$parts))->toBe($urlKey);
})->with([
    'spec example' => [['NIKE AF1 CLASICO 2026', 'blanco completo', 'HOMBRE'],
        'Nike AF1 Clasico 2026 Blanco Completo – Hombre', 'nike-af1-clasico-2026-blanco-completo-hombre'],
    'keeps the accent Vendty sends' => [['ASICS GEL KAYANO', 'Café beige', 'MUJER'],
        'Asics Gel Kayano Café Beige – Mujer', 'asics-gel-kayano-cafe-beige-mujer'],
    'numbers stay upper case' => [['NEW BALANCE 530', 'iris', 'MUJER'],
        'New Balance 530 Iris – Mujer', 'new-balance-530-iris-mujer'],
    'unisex + 2-letter code' => [['NIKE DN 2025', 'gris morado', 'UNISEX'],
        'Nike DN 2025 Gris Morado – Unisex', 'nike-dn-2025-gris-morado-unisex'],
    'brand ON, longer words in title case' => [['ON CLOUD 5', 'negro blanco', 'HOMBRE'],
        'ON Cloud 5 Negro Blanco – Hombre', 'on-cloud-5-negro-blanco-hombre'],
    'AIR is a word, not a code' => [['NIKE AIR MAX 90 2026', 'negro blanco', 'HOMBRE'],
        'Nike Air Max 90 2026 Negro Blanco – Hombre', 'nike-air-max-90-2026-negro-blanco-hombre'],
]);
