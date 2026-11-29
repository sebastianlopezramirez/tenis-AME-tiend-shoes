<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\View;

use Ame\Theme\Support\SearchEngine;
use Illuminate\Pagination\LengthAwarePaginator;
use Webkul\Marketing\Jobs\UpdateCreateSearchTerm as UpdateCreateSearchTermJob;
use Webkul\Product\Repositories\ProductRepository;

/**
 * T26 (Fase 7): search results with exactly what Bagisto's /api/products does for a search
 * (Webkul\Shop\Http\Controllers\API\ProductController@index): the suggested spelling when there is one,
 * the same repository call with the words, and the search term saved for the admin report.
 * Filters, pages and SEO reuse CategoryPage, so search and categories never behave differently.
 */
class SearchPage
{
    public function __construct(
        private ProductRepository $products,
        private CategoryPage $listing,
    ) {}

    /** The words actually searched: Bagisto's suggestion ("nkie" → "nike") unless ?suggest=0. */
    public function term(?string $query, ?string $suggestion): string
    {
        return trim((string) ($suggestion ?: $query));
    }

    public function products(string $term, array $query): LengthAwarePaginator
    {
        $params = array_diff_key($this->listing->normalize($query), array_flip(['query', 'suggest']));

        $products = $this->products
            ->setSearchEngine(SearchEngine::current())
            ->getAll(array_merge($params, [
                'query' => $term,
                'channel_id' => core()->getCurrentChannel()->id,
                'status' => 1,
                'visible_individually' => 1,
            ]));

        // Same rule as the API: only a plain search (no filters) counts for the admin report.
        if ($term !== '' && array_diff_key($query, array_flip(['query', 'suggest', 'mode', 'sort', 'limit'])) === []) {
            UpdateCreateSearchTermJob::dispatch([
                'term' => $term,
                'results' => $products->total(),
                'channel_id' => core()->getCurrentChannel()->id,
                'locale' => app()->getLocale(),
            ]);
        }

        return $products;
    }

    /**
     * Search pages are never indexed (robots.txt already blocks /search): noindex keeps them out
     * even when someone links one.
     *
     * @return array{title: string, description: string, robots: string}
     */
    public function seo(string $term): array
    {
        return [
            'title' => ($term !== '' ? 'Resultados para “'.$term.'”' : 'Buscar tenis').' | AMÉ SHOW ROOM',
            'description' => 'Busca tenis por marca, modelo o color en AMÉ SHOW ROOM, Envigado. Envíos a toda Colombia.',
            'robots' => 'noindex, follow',
        ];
    }

    /** @return array{current: int, last: int, prev: ?string, next: ?string} */
    public function pager(LengthAwarePaginator $products, array $query): array
    {
        return $this->listing->pagerFor(route('shop.search.index'), $products, $query);
    }
}
