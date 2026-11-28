<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\View;

use Ame\Theme\Support\SearchEngine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Home sections (RF-05, D6). Filo controls them from the admin: switch "Nuevo" → Lo nuevo,
 * switch "Destacado" → Tendencia. "Más comprados" comes from real orders. Empty sections are hidden.
 *
 * No extra cache: Bagisto's page cache already forgets the home page when a product is saved and
 * when an order is placed or cancelled (Webkul\FPC listeners), which is exactly when these change.
 */
class HomePage
{
    public const LIMIT = 4;

    /** Orders that never became a sale. */
    private const NOT_SOLD = ['canceled', 'fraud', 'closed'];

    public function __construct(private ProductRepository $products) {}

    /** @return array<int, array{key: string, title: string, products: Collection}> */
    public function sections(): array
    {
        $sections = [
            ['key' => 'new', 'title' => 'Lo nuevo', 'products' => $this->flagged('new')],
            ['key' => 'featured', 'title' => 'Tendencia', 'products' => $this->flagged('featured')],
            ['key' => 'best', 'title' => 'Más comprados', 'products' => $this->bestSellers()],
        ];

        return array_values(array_filter($sections, fn (array $section) => $section['products']->isNotEmpty()));
    }

    /** Products with the admin switch on: same call (and order) as Bagisto's /api/products?new=1. */
    public function flagged(string $switch): Collection
    {
        $page = $this->products
            ->setSearchEngine(SearchEngine::current())
            ->getAll([
                $switch => 1,
                'query' => '',
                'channel_id' => core()->getCurrentChannel()->id,
                'status' => 1,
                'visible_individually' => 1,
            ]);

        return collect($page->items())->take(self::LIMIT)->values();
    }

    /** Active products ranked by pairs sold (ordered − canceled − refunded) in this channel. */
    public function bestSellers(): Collection
    {
        $ranked = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('order_items.parent_id') // configurable parent line, not the size line
            ->where('orders.channel_id', core()->getCurrentChannel()->id)
            ->whereNotIn('orders.status', self::NOT_SOLD)
            ->groupBy('order_items.product_id')
            ->havingRaw('SUM(order_items.qty_ordered - order_items.qty_canceled - order_items.qty_refunded) > 0')
            ->orderByRaw('SUM(order_items.qty_ordered - order_items.qty_canceled - order_items.qty_refunded) DESC')
            ->orderBy('order_items.product_id')
            ->limit(20)
            ->pluck('order_items.product_id')
            ->all();

        if (! $ranked) {
            return collect();
        }

        // A fresh query on the model: getAll() (used by flagged()) leaves its joins on the shared
        // repository, and findWhereIn() after it failed with "Column 'id' is ambiguous".
        return $this->products->getModel()->newQuery()->whereIn('id', $ranked)->get()
            ->filter(fn ($product) => $product->status && $product->visible_individually)
            ->sortBy(fn ($product) => array_search($product->id, $ranked))
            ->take(self::LIMIT)
            ->values();
    }
}
