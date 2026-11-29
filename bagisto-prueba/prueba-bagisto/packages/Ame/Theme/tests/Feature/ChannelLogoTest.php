<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T25 (Fase 7) / RF-11: the channel logo and favicon are AMÉ's, so Bagisto's own e-mails and the pages
 * that still use its layout never fall back to its "Velocity" logo (images/logo.svg).
 */

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

const CHANNEL_MIGRATION = '/src/Database/Migrations/2026_11_29_100005_channel_logo_and_favicon.php';

function channelRow(): object
{
    return DB::table('channels')->where('code', 'default')->first(['id', 'logo', 'favicon']);
}

it('gives the channel the AMÉ logo, shaped for the e-mail header (110 x 40)', function () {
    $channel = channelRow();

    expect($channel->logo)->toBe('channel/'.$channel->id.'/logo-ame.png')
        ->and(Storage::exists($channel->logo))->toBeTrue();

    [$width, $height] = getimagesizefromstring(Storage::get($channel->logo));

    expect([$width, $height])->toBe([440, 160]); // same 2.75 ratio Bagisto forces in its e-mails
});

it('gives the channel the AMÉ favicon', function () {
    $channel = channelRow();

    expect($channel->favicon)->toBe('channel/'.$channel->id.'/favicon-ame.ico')
        ->and(Storage::get($channel->favicon))->toBe(file_get_contents(dirname(__DIR__, 2).'/src/Resources/assets/images/favicon.ico'));
});

it('puts the AMÉ logo, not Velocity, at the top of the e-mails customers receive (RF-11)', function () {
    $html = Blade::render("@component('shop::emails.layout') Hola @endcomponent");

    expect($html)
        ->toContain('/storage/channel/'.channelRow()->id.'/logo-ame.png')
        ->not->toContain('images/logo.svg')
        ->not->toMatch('/alt="Bagisto"/i');
});

it('shows the AMÉ logo on the pages that still use the Bagisto layout', function () {
    expect($this->get(route('shop.home.contact_us'))->assertOk()->getContent())
        ->toContain('/storage/channel/'.channelRow()->id.'/logo-ame.png')
        ->not->toContain('images/logo.svg');
});

it('never replaces a logo Filo uploaded in the panel, and can be reverted', function () {
    Storage::fake('public');
    $migration = require dirname(__DIR__, 2).CHANNEL_MIGRATION;
    $id = channelRow()->id;

    $migration->down();
    expect(channelRow()->logo)->toBeNull()->and(channelRow()->favicon)->toBeNull();

    DB::table('channels')->where('id', $id)->update(['logo' => 'channel/'.$id.'/logo-de-filo.png']);
    $migration->up();
    expect(channelRow()->logo)->toBe('channel/'.$id.'/logo-de-filo.png')           // Filo's stays
        ->and(channelRow()->favicon)->toBe('channel/'.$id.'/favicon-ame.ico');     // the empty one is filled

    $migration->down();
    expect(channelRow()->logo)->toBe('channel/'.$id.'/logo-de-filo.png')           // down only removes ours
        ->and(channelRow()->favicon)->toBeNull();
});
