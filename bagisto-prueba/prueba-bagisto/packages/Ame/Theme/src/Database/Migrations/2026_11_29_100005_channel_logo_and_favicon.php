<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002 · T25, Fase 7, RF-11)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Logo and favicon of the default channel = AMÉ's, the same as uploading them in Configuración › Canales.
 * Without a channel logo Bagisto's e-mails (order, password…) and the pages that keep its layout show its own
 * "Velocity" logo (images/logo.svg). Only fills what is empty, so a logo Filo uploads in the panel always wins;
 * down() removes only the files this migration put there.
 */
return new class extends Migration
{
    /** @var array<string, string> channel column => [our file name, source in the theme assets] */
    private const FILES = [
        'logo' => ['logo-ame.png', 'logo-canal.png'],
        'favicon' => ['favicon-ame.ico', 'favicon.ico'],
    ];

    public function up(): void
    {
        $channel = DB::table('channels')->where('code', 'default')->first(['id', 'logo', 'favicon']);

        if (! $channel) {
            return;
        }

        foreach (self::FILES as $column => [$name, $source]) {
            if (! empty($channel->{$column})) {
                continue;
            }

            $path = 'channel/'.$channel->id.'/'.$name;
            Storage::put($path, file_get_contents(dirname(__DIR__, 2).'/Resources/assets/images/'.$source));
            DB::table('channels')->where('id', $channel->id)->update([$column => $path]);
        }
    }

    public function down(): void
    {
        $channel = DB::table('channels')->where('code', 'default')->first(['id', 'logo', 'favicon']);

        if (! $channel) {
            return;
        }

        foreach (self::FILES as $column => [$name]) {
            $path = 'channel/'.$channel->id.'/'.$name;

            if ($channel->{$column} === $path) {
                Storage::delete($path);
                DB::table('channels')->where('id', $channel->id)->update([$column => null]);
            }
        }
    }
};
