<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Support;

use Illuminate\Http\Request;
use Webkul\FPC\CacheProfiles\FullPageCacheProfile;

/**
 * Bagisto's page-cache key ignores the query string (Webkul\FPC\Hasher\DefaultHasher), and its
 * cache listeners only forget the plain URL. Our category page renders filters, sorting and pages in
 * the HTML, so a filtered visit must never read or write the cache: otherwise /hombre?size[]=11
 * would get the cached /hombre, or keep a stale price for days.
 *
 * Plain pages (/, /hombre, product pages) keep Bagisto's cache. Campaign tags (?utm_…) do not change
 * the HTML, so they are still cached.
 */
class AmeCacheProfile extends FullPageCacheProfile
{
    /** Query parameters that change what a listing page shows. */
    public const LISTING_PARAMS = ['size', 'brand', 'color', 'price', 'price_min', 'price_max', 'sort', 'limit', 'mode', 'page'];

    public function enabled(Request $request): bool
    {
        // T26: search results are rendered in the HTML and Bagisto never forgets search URLs from the
        // cache when a product changes, so a cached search could list a switched-off pair for days.
        if ($request->is('search')) {
            return false;
        }

        foreach (self::LISTING_PARAMS as $param) {
            if ($request->query->has($param)) {
                return false;
            }
        }

        return parent::enabled($request);
    }
}
