<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Shop\Http\Controllers\SitemapController as BagistoSitemapController;

/**
 * T20 / D12: /robots.txt and /sitemap.xml of the store. Bound in place of Bagisto's controller,
 * so its routes and names stay the same.
 *
 * - robots.txt: only the directives Google and Lighthouse know (Bagisto adds "Content-Signal",
 *   which Lighthouse reports as an error) and private pages kept out of the crawl.
 * - sitemap.xml: built on each request from the live catalog (home, active categories, active
 *   visible products), so it never goes stale and needs no admin step or scheduled job.
 *   Bagisto's CMS pages are left out while they hold sample text.
 */
class SitemapController extends BagistoSitemapController
{
    /** Pages with no search value or private data: cart/checkout, account, internal search, API. */
    public const DISALLOW = ['/checkout/', '/customer/', '/search', '/compare', '/api/'];

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        foreach (self::DISALLOW as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');
        $lines[] = '';

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function index(): Response
    {
        $sitemap = Sitemap::create()->add(Url::create(url('/')));

        $root = core()->getCurrentChannel()->root_category_id;

        $this->addCategories($sitemap, app(CategoryRepository::class)->getVisibleCategoryTree($root));

        // Size variants are left out: product_flat.parent_id stays empty for them, so the parent
        // is read from products. Each pair has one URL, the product page with its sizes.
        DB::table('product_flat as flat')
            ->join('products', 'products.id', '=', 'flat.product_id')
            ->whereNull('products.parent_id')
            ->where('flat.channel', core()->getRequestedChannelCode())
            ->where('flat.locale', core()->getRequestedLocaleCode())
            ->where('flat.status', 1)
            ->where('flat.visible_individually', 1)
            ->whereNotNull('flat.url_key')
            ->where('flat.url_key', '!=', '')
            ->orderBy('flat.product_id')
            ->get(['flat.url_key', 'flat.updated_at'])
            ->each(fn ($product) => $sitemap->add(
                Url::create(route('shop.product_or_category.index', $product->url_key))
                    ->setLastModificationDate(Carbon::parse($product->updated_at))
            ));

        return response($sitemap->render(), 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    /** Hombre, Mujer… and their active subcategories, the same tree the header reads. */
    private function addCategories(Sitemap $sitemap, iterable $categories): void
    {
        foreach ($categories as $category) {
            $sitemap->add(Url::create((string) $category->url)->setLastModificationDate(Carbon::parse($category->updated_at)));

            if ($category->children?->isNotEmpty()) {
                $this->addCategories($sitemap, $category->children);
            }
        }
    }
}
