<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Support;

use Ame\Theme\View\Navigation;
use Spatie\ResponseCache\Replacers\Replacer;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bagisto caches whole store pages for guests (Webkul\FPC). The header cart counter belongs to each
 * visitor, so the cached copy keeps a placeholder and every visitor gets their own count back.
 * Same pattern as Bagisto's MiniCartReplacer and Spatie's CsrfTokenReplacer.
 */
class CartCountReplacer implements Replacer
{
    public const PLACEHOLDER = '<!--ame-cart-count-->';

    private const BADGE = '#<span class="ame-header__count" data-ame-cart-count(?: hidden)?>\d+</span>#';

    public function prepareResponseToCache(Response $response): void
    {
        $content = (string) $response->getContent();

        if (preg_match(self::BADGE, $content)) {
            $response->setContent(preg_replace(self::BADGE, self::PLACEHOLDER, $content));
        }
    }

    public function replaceInCachedResponse(Response $response): void
    {
        $content = (string) $response->getContent();

        if (str_contains($content, self::PLACEHOLDER)) {
            $response->setContent(str_replace(self::PLACEHOLDER, app(Navigation::class)->cartBadge(), $content));
        }
    }
}
