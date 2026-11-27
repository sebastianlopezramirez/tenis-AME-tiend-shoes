<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Support;

use Webkul\ImageCache\TemplateRegistry;
use Webkul\Product\ProductImage;

/**
 * RF-09 / D9: products without a photo show the AMÉ image instead of Bagisto's, everywhere
 * Bagisto asks for one (own pages, product and cart APIs, checkout), while the "ame" theme is active.
 *
 * Only getPlaceholderUrl() changes. Bagisto's own theme placeholder needs a Vite build, which this
 * theme does not have (principle 1). A placeholder Filo uploads in the admin still wins.
 */
class AmeProductImage extends ProductImage
{
    public const PLACEHOLDER = 'images/producto-sin-foto.svg';

    public function getPlaceholderUrl(string $template): string
    {
        $theme = app(TemplateRegistry::class)->currentTheme();
        $merchantUpload = core()->getConfigData('catalog.products.cache_'.$template.'_image.url');

        if ($theme !== 'ame' || $merchantUpload) {
            return parent::getPlaceholderUrl($template);
        }

        return ThemeAsset::url(self::PLACEHOLDER);
    }
}
