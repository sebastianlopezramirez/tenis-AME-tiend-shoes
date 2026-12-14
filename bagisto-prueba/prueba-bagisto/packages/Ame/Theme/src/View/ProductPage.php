<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\View;

use Illuminate\Support\Str;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Product\Helpers\ConfigurableOption;

/**
 * Data the product page needs, read with the same Bagisto helpers its Vue page uses (RF-08, D8).
 * The view only prints; all decisions live here so they can be tested.
 */
class ProductPage
{
    public function __construct(private ConfigurableOption $configurableOption) {}

    /** @return array<int, array{large_image_url: string, original_image_url: string}> gallery (Bagisto placeholder when empty) */
    public function images($product): array
    {
        return product_image()->getGalleryImages($product);
    }

    /** @return array{regular: float, final: float} lowest price of the product (configurable = cheapest size) */
    public function prices($product): array
    {
        $prices = $product->getTypeInstance()->getProductPrices();

        return ['regular' => (float) $prices['regular']['price'], 'final' => (float) $prices['final']['price']];
    }

    /**
     * Sizes that can be bought now (Bagisto only lists variants in stock), ordered 35 → 42.
     * The value is the variant id: what the cart API expects as "selected_configurable_option".
     *
     * @return array<int, array{variant_id: int, label: string}>
     */
    public function sizes($product): array
    {
        if ($product->type !== 'configurable') {
            return [];
        }

        $config = $this->configurableOption->getConfigurationConfig($product);
        $size = collect($config['attributes'])->firstWhere('code', 'size');

        return collect($size['options'] ?? [])
            ->filter(fn (array $option) => ! empty($option['products']))
            ->map(fn (array $option) => ['variant_id' => (int) $option['products'][0], 'label' => (string) $option['label']])
            ->sortBy(fn (array $size) => (float) $size['label'])
            ->values()
            ->all();
    }

    /**
     * Every variant that can be bought now, with its size and, when the model comes in several colors,
     * its color. Color x size: without choosing both, the cart would get an arbitrary variant.
     * Ordered by size 35 → 42. A model with a single color gets 'color' => null (nothing to choose).
     *
     * @return array<int, array{variant_id: int, label: string, color: array{id: int, label: string, swatch: string}|null}>
     */
    public function variants($product): array
    {
        if ($product->type !== 'configurable') {
            return [];
        }

        $attributes = collect($this->configurableOption->getConfigurationConfig($product)['attributes']);
        $colorOf = [];

        foreach ($attributes->firstWhere('code', 'color')['options'] ?? [] as $option) {
            foreach ($option['products'] ?? [] as $variantId) {
                $colorOf[(int) $variantId] = [
                    'id' => (int) $option['id'],
                    'label' => (string) $option['label'],
                    'swatch' => $this->swatch($option['swatch_value'] ?? null),
                ];
            }
        }

        $variants = [];

        foreach ($attributes->firstWhere('code', 'size')['options'] ?? [] as $option) {
            foreach ($option['products'] ?? [] as $variantId) {
                $variants[] = [
                    'variant_id' => (int) $variantId,
                    'label' => (string) $option['label'],
                    'color' => $colorOf[(int) $variantId] ?? null,
                ];
            }
        }

        if (collect($variants)->pluck('color.id')->filter()->unique()->count() < 2) {
            $variants = array_map(fn (array $variant) => ['color' => null] + $variant, $variants);
        }

        usort($variants, fn (array $a, array $b) => (float) $a['label'] <=> (float) $b['label']);

        return $variants;
    }

    /** @return array<int, array{id: int, label: string, swatch: string}> colors the customer can choose (empty = single color) */
    public function colors($product): array
    {
        return collect($this->variants($product))
            ->pluck('color')
            ->filter()
            ->unique('id')
            ->sortBy('label')
            ->values()
            ->all();
    }

    /** Only a real hex code reaches the style attribute; anything else falls back to a neutral gray. */
    private function swatch(?string $value): string
    {
        return $value && preg_match('/^#[0-9a-f]{3,8}$/i', $value) ? $value : '#cccccc';
    }

    public function description($product): string
    {
        return trim(strip_tags((string) ($product->short_description ?: $product->description)));
    }

    /** Text for <meta name="description">: Filo's meta description, else the product text, max 155 chars. */
    public function metaDescription($product): string
    {
        $text = $product->meta_description ?: $this->description($product);

        if ($text === '' || $text === $product->name) {
            $text = $product->name.' en AMÉ SHOW ROOM, Envigado. Envíos a toda Colombia, el flete se paga al recibir.';
        }

        return Str::limit(preg_replace('/\s+/', ' ', $text), 155);
    }

    public function brandName($product): ?string
    {
        return $product->brand
            ? AttributeOption::find($product->brand)?->label
            : null;
    }

    /**
     * schema.org Product for Google (RF-12). Price = lowest size price in COP; only real photos
     * (the "no photo" image would mislead Google); in stock while some size can be bought.
     *
     * @return array<string, mixed>
     */
    public function jsonLd($product, string $url): array
    {
        $prices = $this->prices($product);
        $inStock = $product->type === 'configurable' ? $this->sizes($product) !== [] : (bool) $product->isSaleable();

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'sku' => $product->sku,
            'url' => $url,
            'description' => $this->metaDescription($product),
        ];

        if ($brand = $this->brandName($product)) {
            $data['brand'] = ['@type' => 'Brand', 'name' => $brand];
        }

        if ($product->images->isNotEmpty()) {
            $data['image'] = array_column($this->images($product), 'large_image_url');
        }

        $data['offers'] = [
            '@type' => 'Offer',
            'price' => (string) round($prices['final']),
            'priceCurrency' => core()->getCurrentCurrencyCode(),
            'availability' => 'https://schema.org/'.($inStock ? 'InStock' : 'OutOfStock'),
            'itemCondition' => 'https://schema.org/NewCondition',
            'url' => $url,
            'seller' => ['@type' => 'Organization', 'name' => 'AMÉ SHOW ROOM'],
        ];

        return $data;
    }
}
