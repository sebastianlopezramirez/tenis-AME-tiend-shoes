<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Support\ThemeAsset;

function brandAsset(string $path): string
{
    return ThemeAsset::sourceDir().'/'.$path;
}

it('ships the header logo at 2x the 46px header height, under 30 KB (D5, RF-02)', function (string $file) {
    expect(brandAsset($file))->toBeFile();
    expect(filesize(brandAsset($file)))->toBeLessThan(30 * 1024);
    expect(getimagesize(brandAsset($file))[1])->toBe(92);
})->with(['images/logo-ame-92.webp', 'images/logo-ame-92.png']);

it('ships a larger logo for the home page and footer, WebP under 30 KB (D5, RF-05)', function () {
    [$width] = getimagesize(brandAsset('images/logo-ame-560.webp'));

    expect($width)->toBe(560);
    expect(filesize(brandAsset('images/logo-ame-560.webp')))->toBeLessThan(30 * 1024);
    expect(brandAsset('images/logo-ame-560.png'))->toBeFile();
});

it('ships the AMÉ favicon instead of the Bagisto one (RF-11)', function () {
    expect(brandAsset('images/favicon.ico'))->toBeFile();
    expect(getimagesize(brandAsset('images/apple-touch-icon.png'))[0])->toBe(180);
});

it('hosts the fonts on the site as woff2, latin subset only (D4)', function (string $file) {
    $bytes = file_get_contents(brandAsset($file));

    expect(substr($bytes, 0, 4))->toBe('wOF2');
    expect(strlen($bytes))->toBeLessThan(80 * 1024);
})->with(['fonts/bebas-neue-latin.woff2', 'fonts/dm-sans-latin.woff2']);
