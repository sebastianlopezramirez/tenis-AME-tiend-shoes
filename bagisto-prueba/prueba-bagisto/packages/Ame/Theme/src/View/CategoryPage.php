<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\View;

use Ame\Theme\Support\SearchEngine;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Category listing with exactly the same repository call as Bagisto's /api/products (D7):
 * same search engine, channel, status and visibility, plus the query string (sort, limit,
 * page and filters). So the page and the API can never disagree.
 */
class CategoryPage
{
    /** RF-06: filters shown, in this order. Price is a range, the rest are option lists. */
    public const FILTERS = ['size' => 'Talla (CO)', 'brand' => 'Marca', 'color' => 'Color', 'price' => 'Precio'];

    public function __construct(
        private ProductRepository $products,
        private AttributeRepository $attributes,
    ) {}

    public function products($category, array $query = []): LengthAwarePaginator
    {
        return $this->products
            ->setSearchEngine(SearchEngine::current())
            ->getAll(array_merge($this->normalize($query), [
                'category_id' => $category->id,
                'query' => '',
                'channel_id' => core()->getCurrentChannel()->id,
                'status' => 1,
                'visible_individually' => 1,
            ]));
    }

    /**
     * The GET form sends size[]=11&size[]=12 and price_min/price_max; Bagisto expects
     * size=11,12 and price=min,max (and crashes on arrays). Links already in Bagisto style pass through.
     */
    public function normalize(array $query): array
    {
        foreach (['size', 'brand', 'color'] as $code) {
            if (! isset($query[$code])) {
                continue;
            }

            $ids = array_filter(
                is_array($query[$code]) ? $query[$code] : explode(',', (string) $query[$code]),
                fn ($id) => ctype_digit((string) $id)
            );

            if ($ids) {
                $query[$code] = implode(',', $ids);
            } else {
                unset($query[$code]);
            }
        }

        $min = $query['price_min'] ?? null;
        $max = $query['price_max'] ?? null;
        unset($query['price_min'], $query['price_max']);

        if (is_numeric($min) || is_numeric($max)) {
            $query['price'] = (is_numeric($min) ? (int) $min : 0).','.(is_numeric($max) ? (int) $max : PHP_INT_MAX);
        }

        return $query;
    }

    /**
     * Filters for the form, in RF-06 order, only those Filo marked filterable for the category
     * (or the store-wide filterable ones, like Bagisto's /api/categories/attributes).
     * Without a category (search results, T26) the store-wide ones are used.
     *
     * @return array<int, array<string, mixed>>
     */
    public function filters($category, array $query): array
    {
        $query = $this->normalize($query);
        $available = $category?->filterableAttributes->isNotEmpty()
            ? $category->filterableAttributes
            : $this->attributes->getFilterableAttributes();

        $filters = [];

        foreach (self::FILTERS as $code => $label) {
            $attribute = $available->firstWhere('code', $code);

            if (! $attribute) {
                continue;
            }

            if ($code === 'price') {
                [$min, $max] = array_pad(explode(',', $query['price'] ?? ''), 2, '');
                $filters[] = ['code' => 'price', 'label' => $label, 'min' => $min, 'max' => $max === (string) PHP_INT_MAX ? '' : $max];

                continue;
            }

            $selected = explode(',', $query[$code] ?? '');

            $filters[] = [
                'code' => $code,
                'label' => $label,
                'options' => $attribute->options->sortBy('sort_order')->map(fn ($option) => [
                    'id' => $option->id,
                    'label' => $option->label ?: $option->admin_name,
                    'swatch' => $code === 'color' ? $option->swatch_value : null,
                    'checked' => in_array((string) $option->id, $selected, true),
                ])->values()->all(),
            ];
        }

        return $filters;
    }

    /** Filters, sorting, limit or view mode in use: a combination Google should not index (pages alone are fine). */
    public function isRefined(array $query): bool
    {
        return array_intersect_key($this->normalize($query), array_flip(['size', 'brand', 'color', 'price', 'sort', 'limit', 'mode'])) !== [];
    }

    /**
     * Title, description, canonical and robots of a listing page (RF-12).
     *
     * @return array{title: string, description: string, canonical: string, robots: ?string}
     */
    public function seo($category, LengthAwarePaginator $products, array $query): array
    {
        $base = route('shop.product_or_category.index', $category->slug);
        $page = $products->currentPage();
        $refined = $this->isRefined($query);

        // Filo may already write the brand in the admin meta title ("Tenis para Hombre | AMÉ SHOW ROOM").
        $brand = ' | AMÉ SHOW ROOM';
        $name = trim(Str::before($category->meta_title ?: $category->name, $brand));
        $title = $name.($page > 1 ? ' · Página '.$page : '');

        $description = $category->meta_description
            ?: 'Tenis para '.mb_strtolower($category->name).' en AMÉ SHOW ROOM, Envigado. Elige tu talla colombiana; envíos a toda Colombia y el flete se paga al recibir.';

        return [
            'title' => $title.$brand,
            'description' => Str::limit($description, 155),
            'canonical' => ! $refined && $page > 1 ? $base.'?page='.$page : $base,
            'robots' => $refined ? 'noindex, follow' : null,
        ];
    }

    /**
     * Previous / next links that keep the filters. Page 1 is always the URL without "page".
     *
     * @return array{current: int, last: int, prev: ?string, next: ?string}
     */
    public function pager($category, LengthAwarePaginator $products, array $query): array
    {
        return $this->pagerFor(route('shop.product_or_category.index', $category->slug), $products, $query);
    }

    /**
     * Same links for any listing URL (category or search results, T26).
     *
     * @return array{current: int, last: int, prev: ?string, next: ?string}
     */
    public function pagerFor(string $base, LengthAwarePaginator $products, array $query): array
    {
        $keep = array_diff_key($query, ['page' => true]);

        $link = function (int $page) use ($base, $keep): string {
            $params = $page > 1 ? $keep + ['page' => $page] : $keep;

            return $params ? $base.'?'.http_build_query($params) : $base;
        };

        return [
            'current' => $products->currentPage(),
            'last' => $products->lastPage(),
            'prev' => $products->currentPage() > 1 ? $link($products->currentPage() - 1) : null,
            'next' => $products->hasMorePages() ? $link($products->currentPage() + 1) : null,
        ];
    }

    /** How many filters are in use (for the "Filtrar (2)" button). */
    public function activeCount(array $query): int
    {
        $query = $this->normalize($query);

        return count(array_intersect_key($query, self::FILTERS));
    }
}
