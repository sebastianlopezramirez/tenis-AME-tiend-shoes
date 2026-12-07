<?php

/*
 * AMÉ SHOW ROOM · Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Providers;

use Ame\Theme\Console\FiloUserCommand;
use Ame\Theme\Http\Controllers\SitemapController;
use Ame\Theme\Http\Middleware\AmeBouncer;
use Ame\Theme\Http\Middleware\RemovePlatformSignature;
use Ame\Theme\Listeners\AdminBranding;
use Ame\Theme\Listeners\CheckoutBranding;
use Ame\Theme\Repositories\ProductImageRepository as AmeProductImageRepository;
use Ame\Theme\Support\AmeCacheProfile;
use Ame\Theme\Support\AmeProductImage;
use Ame\Theme\Support\CartCountReplacer;
use Ame\Theme\Support\ThemeAsset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Webkul\Product\ProductImage;
use Webkul\Product\Repositories\ProductImageRepository as BaseProductImageRepository;
use Webkul\Shop\Http\Controllers\SitemapController as BagistoSitemapController;
use Webkul\User\Http\Middleware\Bouncer as BagistoBouncer;

/**
 * D1: registers the "ame" shop theme. Bagisto looks for every shop view in the active
 * theme first and falls back to its own (Webkul\Theme\ThemeViewFinder), so this theme
 * only replaces what Spec 002 asks for. config/themes.php is not edited.
 */
class ThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Contact data and texts of the theme; WhatsApp comes from AME_WHATSAPP (D10).
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/ame-theme.php', 'ame-theme');

        // ── Wompi Colombia ────────────────────────────────────────────────────
        // wompi config (keys from .env — never committed to VCS).
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/wompi.php', 'wompi');

        // Registrar el carrier propio de AMÉ (flete pago al recibir, $0 en sistema).
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/carriers.php', 'carriers');

        // Registrar Wompi en el registry de métodos de pago de Bagisto.
        // La clase Payment::getPaymentMethods() lee de config('payment_methods').
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/payment-methods.php', 'payment_methods');

        // RF-09: AMÉ image for products without a photo (product_image() helper and its facade).
        $this->app->bind(ProductImage::class, AmeProductImage::class);

        // T20 / D12: robots.txt and sitemap.xml of the store (same routes, our controller).
        $this->app->bind(BagistoSitemapController::class, SitemapController::class);

        // Spec 003 · T04 / D9: the product form may read the category tree without the categories permission.
        $this->app->bind(BagistoBouncer::class, AmeBouncer::class);

        // Fix Windows/Herd: override ProductImageRepository para evitar Intervention Image
        // en el upload de imágenes (DecoderException sobre C:\Windows\Temp\phpXXXX.tmp).
        // AbstractType inyecta ProductImageRepository por constructor → este binding sí toma efecto.
        // ProductImageRepository extiende ProductMediaRepository (solo cambia el modelo()).
        $this->app->bind(BaseProductImageRepository::class, AmeProductImageRepository::class);

        // The header cart counter is personal: never serve it from another visitor's cached page.
        $this->app['config']->push('responsecache.replacers', CartCountReplacer::class);

        // Filtered / sorted / paginated listings are never served from (or written to) the page cache.
        $this->app['config']->set('responsecache.cache_profile', AmeCacheProfile::class);

        $this->app['config']->set('themes.shop.ame', [
            'name' => 'AMÉ SHOW ROOM',
            'assets_path' => 'public/themes/shop/ame',
            'views_path' => 'packages/Ame/Theme/src/Resources/views',

            // D2: cart and checkout keep Bagisto's Vue build, so the theme reuses it.
            'vite' => [
                'hot_file' => 'shop-default-vite.hot',
                'build_directory' => 'themes/shop/default/build',
                'package_assets_directory' => 'src/Resources/assets',
            ],
        ]);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Database/Migrations');

        // Spec 003 · T03: Filo's admin user when his e-mail arrives after the deploy.
        if ($this->app->runningInConsole()) {
            $this->commands([FiloUserCommand::class]);
        }

        // <x-ame::layout>, <x-ame::…>: anonymous Blade components of the theme (D2).
        Blade::anonymousComponentPath(dirname(__DIR__).'/Resources/components', 'ame');

        // ame::… pages of the theme (home, category, product arrive in later tasks).
        $this->loadViewsFrom(dirname(__DIR__).'/Resources/pages', 'ame');

        // RF-10: AMÉ identity on Bagisto's cart and checkout through its view hooks (D2).
        CheckoutBranding::register();

        // Spec 003 · RF-06: AMÉ look of the admin panel through its view hooks (D4).
        AdminBranding::register();

        // RF-11: our lang/vendor/{shop,admin}/es/*.php replace a few Bagisto texts.
        $this->callAfterResolving('translation.loader', function ($loader) {
            $loader->addPath(dirname(__DIR__).'/Resources/lang');
        });

        // RF-11: remove Bagisto's generator meta tag and "Built With Bagisto" comment.
        $this->app['router']->pushMiddlewareToGroup('web', RemovePlatformSignature::class);

        if ($this->app->environment('local')) {
            $this->loadRoutesFrom(dirname(__DIR__).'/Routes/preview.php');
        }

        // ── Wompi Colombia: /wompi/pagar · /wompi/retorno · /wompi/webhook ────
        $this->loadRoutesFrom(dirname(__DIR__).'/Routes/wompi.php');

        // ── Envío: solo el carrier propio de AMÉ (flete pago al recibir) ────
        // Desactivamos los carriers nativos de Bagisto para que el checkout
        // muestre únicamente nuestro aviso y no las tarjetas de selección.
        $this->app['config']->set('carriers', [
            'transportadora' => config('carriers.transportadora'),
        ]);

        // ── Pasarelas activas: solo Wompi y pago en efectivo ─────────────────
        // Payment::getPaymentMethods() itera config('payment_methods').
        // Filtramos en memoria para que Bagisto solo muestre estas dos opciones.
        $allowed = ['wompi', 'cashondelivery'];
        $this->app['config']->set(
            'payment_methods',
            array_intersect_key(
                config('payment_methods', []),
                array_flip($allowed)
            )
        );

        // CSS/JS/images without a build step: php artisan vendor:publish --tag=ame-theme-assets --force (D3).
        $this->publishes([
            ThemeAsset::sourceDir() => public_path(ThemeAsset::PUBLIC_DIR),
        ], 'ame-theme-assets');
    }
}
