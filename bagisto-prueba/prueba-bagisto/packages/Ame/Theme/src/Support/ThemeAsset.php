<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Support;

/**
 * URLs for the AMÉ theme files served from public/themes/shop/ame (D3).
 *
 * Each URL carries ?v=<8-char content hash>: the server can tell browsers to cache
 * the file for a year, and any change to the file produces a new URL.
 */
class ThemeAsset
{
    public const PUBLIC_DIR = 'themes/shop/ame';

    /** @var array<string, string> hashes already computed in this request */
    private static array $hashes = [];

    public static function url(string $path): string
    {
        return asset(self::PUBLIC_DIR.'/'.$path).'?v='.self::hash($path);
    }

    /**
     * Contents of a small text file (critical CSS) to print inside the HTML, without
     * comments or line breaks. Read once per request (D3).
     */
    public static function inline(string $path): string
    {
        static $cache = [];

        if (! isset($cache[$path])) {
            $published = public_path(self::PUBLIC_DIR.'/'.$path);
            $css = (string) file_get_contents(is_file($published) ? $published : self::sourceDir().'/'.$path);
            $css = preg_replace('#/\*.*?\*/#s', '', $css);

            $cache[$path] = trim(preg_replace('/\s*\n\s*/', '', $css));
        }

        return $cache[$path];
    }

    /** Folder inside the package that holds the source files published to public/. */
    public static function sourceDir(): string
    {
        return dirname(__DIR__).'/Resources/assets';
    }

    private static function hash(string $path): string
    {
        if (! isset(self::$hashes[$path])) {
            $published = public_path(self::PUBLIC_DIR.'/'.$path);
            $file = is_file($published) ? $published : self::sourceDir().'/'.$path;

            self::$hashes[$path] = is_file($file) ? substr(hash_file('xxh3', $file), 0, 8) : '00000000';
        }

        return self::$hashes[$path];
    }
}
