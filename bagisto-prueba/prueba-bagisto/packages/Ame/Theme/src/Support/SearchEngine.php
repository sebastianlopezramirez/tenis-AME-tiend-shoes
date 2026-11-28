<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Support;

/** Same rule as Webkul\Shop\Http\Controllers\API\ProductController::index(): database or Elasticsearch. */
class SearchEngine
{
    public static function current(): string
    {
        return core()->getConfigData('catalog.products.search.engine') == 'elastic'
            ? (string) core()->getConfigData('catalog.products.search.storefront_mode')
            : 'database';
    }
}
