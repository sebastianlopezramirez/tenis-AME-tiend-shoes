<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003 · T05, D3, RF-06)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Core\Helpers\CacheGeneration;
use Webkul\Core\Repositories\CoreConfigRepository;

/**
 * Logo and favicon of the admin panel = AMÉ's, the same as uploading them in Configuración › General ›
 * Diseño › Logo del administrador (a setting that does not depend on the channel: channel_code NULL).
 * Bagisto uses it in the panel header, its sign-in pages, its e-mails and its error page. Only fills what
 * is empty, so a logo uploaded in the panel always wins; down() removes only what this migration put there.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string}> setting => [our path, source in the theme assets] */
    private const FILES = [
        'general.design.admin_logo.logo_image' => ['configuration/ame/logo-panel.png', 'logo-panel.png'],
        'general.design.admin_logo.favicon' => ['configuration/ame/favicon-panel.ico', 'favicon.ico'],
    ];

    public function up(): void
    {
        foreach (self::FILES as $code => [$path, $source]) {
            if ($this->current($code)) {
                continue;
            }

            Storage::put($path, file_get_contents(dirname(__DIR__, 2).'/Resources/assets/images/'.$source));

            DB::table('core_config')->updateOrInsert(
                ['code' => $code, 'channel_code' => null, 'locale_code' => null],
                ['value' => $path, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $this->forgetCachedSettings();
    }

    public function down(): void
    {
        foreach (self::FILES as $code => [$path]) {
            if ($this->current($code) === $path) {
                Storage::delete($path);
                DB::table('core_config')->where('code', $code)->whereNull('channel_code')->delete();
            }
        }

        $this->forgetCachedSettings();
    }

    /**
     * Bagisto caches CoreConfigRepository reads for 7 days (config/repository.php) and clears them only when a
     * setting is saved from the panel. This migration writes the table directly, so it clears them the same
     * way Bagisto does (Webkul\Core\Listeners\CleanCacheRepository). Found in T07: the panel kept Bagisto's logo.
     */
    private function forgetCachedSettings(): void
    {
        CacheGeneration::bump(CoreConfigRepository::class);
    }

    private function current(string $code): ?string
    {
        return DB::table('core_config')->where('code', $code)->whereNull('channel_code')->value('value') ?: null;
    }
};
