<?php

/*
 * AMÉ SHOW ROOM · Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Support\Facades\DB;

function channelTheme(): string
{
    return (string) DB::table('channels')->where('code', 'default')->value('theme');
}

function channelThemeMigration(): object
{
    return require dirname(__DIR__, 2).'/src/Database/Migrations/2026_11_26_100001_set_default_channel_theme_to_ame.php';
}

it('puts the default channel on the "ame" theme after migrating (D1)', function () {
    expect(channelTheme())->toBe('ame');
});

it('can be reverted to the Bagisto theme and applied again', function () {
    channelThemeMigration()->down();
    expect(channelTheme())->toBe('default');

    channelThemeMigration()->up();
    expect(channelTheme())->toBe('ame');
});

it('keeps the store working with the "ame" theme active (views fall back to Bagisto)', function () {
    $this->get('/')->assertOk();
});
