<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\View;

use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Checkout\Facades\Cart;

/** Data the header needs, read with the same Bagisto methods its own header and API use (RF-02). */
class Navigation
{
    public function __construct(private CategoryRepository $categories) {}

    /**
     * First-level active categories of the channel (Hombre, Mujer…), in admin order.
     *
     * @return array<int, array{name: string, url: string}>
     */
    public function categories(): array
    {
        return $this->categories
            ->getVisibleCategoryTree(core()->getCurrentChannel()->root_category_id)
            ->map(fn ($category) => ['name' => (string) $category->name, 'url' => (string) $category->url])
            ->values()
            ->all();
    }

    /** Pairs in the visitor's cart (0 when there is no cart yet). */
    public function cartQuantity(): int
    {
        return (int) (Cart::getCart()?->items_qty ?? 0);
    }

    /**
     * The header counter. Built in one place because the page cache swaps it per visitor
     * (Ame\Theme\Support\CartCountReplacer) and ame.js updates it after "Agregar al carrito".
     */
    public function cartBadge(): string
    {
        $quantity = $this->cartQuantity();

        return '<span class="ame-header__count" data-ame-cart-count'.($quantity === 0 ? ' hidden' : '').'>'.$quantity.'</span>';
    }
}
