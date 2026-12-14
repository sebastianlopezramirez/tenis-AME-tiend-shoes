<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Tests\Support\StoreProducts;
use Ame\Theme\View\ProductPage;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Product\Models\Product;

uses(AdminTestBench::class);

function copCurrencyMigration(): object
{
    return require dirname(__DIR__, 2).'/src/Database/Migrations/2026_11_26_100002_format_cop_currency.php';
}

describe('COP price format', function () {
    it('writes prices the Colombian way across the store: "$ 230.000" (RF-08)', function () {
        expect(core()->currency(230000))->toBe('$ 230.000');
    });

    it('can be reverted to the previous Bagisto currency settings', function () {
        copCurrencyMigration()->down();
        expect(DB::table('currencies')->where('code', 'COP')->value('currency_position'))->toBeNull();

        copCurrencyMigration()->up();
        expect(DB::table('currencies')->where('code', 'COP')->value('decimal'))->toBe(0);
    });
});

describe('price block', function () {
    it('shows the list price crossed out and the offer when there is a discount (RF-08)', function () {
        $html = Blade::render('<x-ame::price :regular="290000" :final="250000" />');

        expect($html)
            ->toContain('<del class="ame-price--old"><span class="sr-only">Antes </span>$ 290.000</del>')
            ->toContain('<span class="ame-price"><span class="sr-only">Ahora </span>$ 250.000</span>');
    });

    it('shows a single price when there is no discount', function () {
        $html = Blade::render('<x-ame::price :regular="230000" :final="230000" />');

        expect($html)->toContain('<span class="ame-price">$ 230.000</span>')->not->toContain('<del');
    });
});

describe('product page', function () {
    beforeEach(function () {
        StoreProducts::importMini();
        $this->af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);
        $this->html = $this->get('/'.$this->af1->url_key)->assertOk()->getContent();
    });

    it('is an own page: AMÉ layout, no Bagisto Vue, exactly one h1 with the name (D2, RF-08)', function () {
        // Nothing from the Bagisto build: no Vue, no CSS and (since T11) no placeholder image.
        expect($this->html)
            ->not->toContain('themes/shop/default/build')
            ->toContain('<header class="ame-header ame-band">')
            ->not->toContain('type="module"')
            ->toContain('<h1 class="ame-product__name">'.e($this->af1->name).'</h1>');

        expect(substr_count($this->html, '<h1'))->toBe(1);
    });

    it('shows the price in COP (RF-08)', function () {
        expect($this->html)->toContain('$ 230.000');
    });

    it('shows the sizes in stock as buttons with their CO label (RF-08)', function () {
        $size40 = $this->af1->variants->firstWhere('sku', '90002');

        expect($this->html)
            ->toContain('<legend class="ame-sizes__legend">Talla (CO)</legend>')
            ->toContain('<input type="radio" name="selected_configurable_option" value="'.$size40->id.'" required>')
            ->toMatch('#value="'.$size40->id.'" required>\s*<span>40</span>#')
            ->toMatch('#<span>39</span>#');
    });

    it('does not show the color block when all sizes have the same color', function () {
        expect($this->html)->not->toContain('ame-colors')->not->toContain('data-ame-color');
    });

    it('tells the customer that the freight is paid on delivery (RF-08)', function () {
        expect($this->html)->toContain('El flete se paga al recibir (Interrapidísimo)');
    });

    it('loads the main photo first, with its size so the page does not jump (RF-13)', function () {
        expect($this->html)->toMatch('#<img class="ame-product__photo" src="[^"]+" alt="[^"]+" width="560" height="610" fetchpriority="high"#');
    });

    it('prepares the add-to-cart form for the cart API (D8)', function () {
        expect($this->html)
            ->toContain('<form class="ame-product__form" action="'.route('shop.api.checkout.cart.store').'" method="post" data-ame-add-to-cart>')
            ->toContain('<input type="hidden" name="product_id" value="'.$this->af1->id.'">')
            ->toContain('Agregar al carrito');
    });
});

describe('product page with several colors (same model, color x size)', function () {
    beforeEach(function () {
        StoreProducts::importMini();
        $this->af1 = StoreProducts::activate($this, StoreProducts::AF1, 230000);

        // Real catalog: the same model in two colors, so color is a second super attribute.
        $color = Attribute::where('code', 'color')->firstOrFail();
        $this->colors = AttributeOption::where('attribute_id', $color->id)->orderBy('id')->limit(2)->get();

        DB::table('product_super_attributes')->insert(['product_id' => $this->af1->id, 'attribute_id' => $color->id]);

        foreach ($this->af1->variants->values() as $index => $variant) {
            $row = DB::table('product_attribute_values')->where('product_id', $variant->id)->where('attribute_id', $color->id);
            $value = ['integer_value' => $this->colors[$index]->id];

            $row->exists()
                ? $row->update($value)
                : DB::table('product_attribute_values')->insert($value + ['product_id' => $variant->id, 'attribute_id' => $color->id, 'unique_id' => $variant->id.'|'.$color->id]);
        }

        $this->html = $this->get('/'.$this->af1->url_key)->assertOk()->getContent();
    });

    it('lists each variant with its own color so the customer never gets another one', function () {
        $variants = app(ProductPage::class)->variants(Product::findOrFail($this->af1->id));

        expect($variants)->toHaveCount(2)
            ->and(collect($variants)->pluck('color.id')->unique()->all())->toHaveCount(2);
    });

    it('shows one round swatch per color, with the color name for screen readers', function () {
        expect($this->html)->toContain('<legend class="ame-colors__legend">Color');

        foreach ($this->colors as $color) {
            expect($this->html)
                ->toContain('name="ame_color" value="'.$color->id.'"')
                ->toContain('<span class="sr-only">'.e($color->label).'</span>');
        }

        expect($this->html)->toMatch('#class="ame-color__dot" style="--swatch: \#[0-9a-f]{3,8}"#i');
    });

    it('ties every size to the color it belongs to', function () {
        foreach ($this->af1->variants->values() as $index => $variant) {
            expect($this->html)->toContain('value="'.$variant->id.'" data-ame-color="'.$this->colors[$index]->id.'" required>');
        }
    });
});
