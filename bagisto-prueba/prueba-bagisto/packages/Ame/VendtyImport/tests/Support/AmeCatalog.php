<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Tests\Support;

use Illuminate\Support\Facades\DB;
use Webkul\Category\Models\Category;

/**
 * Builds in the test database the same catalog AMÉ has in development
 * (07_Recursos/Configuración de atributos en Bagisto). Runs inside the test transaction.
 */
class AmeCatalog
{
    /** US admin name => CO label (Guía de tallas AMÉ). */
    public const SIZES = ['5.5' => '35', '6.5' => '36', '7' => '37', '8' => '38', '8.5' => '39', '9.5' => '40', '10' => '41', '11' => '42'];

    /** Same style as development: admin name lower case, label Title Case. */
    public const COLORS = ['rojo' => 'Rojo', 'negro' => 'Negro', 'gris' => 'Gris', 'verde' => 'Verde', 'blanco' => 'Blanco',
        'beige' => 'Beige', 'azul' => 'Azul', 'cafe' => 'Cafe', 'amarillo' => 'Amarillo', 'rosado' => 'Rosado', 'plateado' => 'Plateado'];

    /** Same style as development: admin name UPPER CASE, label Title Case. */
    public const BRANDS = ['NIKE' => 'Nike', 'ADIDAS' => 'Adidas', 'NEW BALANCE' => 'New Balance', 'ON' => 'On',
        'ASICS' => 'Asics', 'PUMA' => 'Puma'];

    public static function seed(bool $categories = true): void
    {
        self::genderAttribute();
        self::options('size', self::SIZES);
        self::options('color', self::COLORS);
        self::options('brand', self::BRANDS);
        self::options('genero', ['HOMBRE' => 'Hombre', 'MUJER' => 'Mujer']);

        DB::table('inventory_sources')->updateOrInsert(['code' => 'outlet_ame'], [
            'name' => 'OUTLET-AME', 'contact_name' => 'AMÉ', 'contact_email' => 'ame@example.com',
            'contact_number' => '0', 'country' => 'CO', 'state' => 'ANT', 'city' => 'Envigado',
            'street' => 'Calle 36 sur 38-31', 'postcode' => '055420', 'priority' => 0, 'status' => 1,
        ]);

        if ($categories) {
            self::category('hombre', 'Hombre');
            self::category('mujer', 'Mujer');
        }
    }

    /** "Género" as created in development: select, required, filterable, group General of family default. */
    public static function genderAttribute(): void
    {
        if (DB::table('attributes')->where('code', 'genero')->exists()) {
            return;
        }

        $id = DB::table('attributes')->insertGetId([
            'code' => 'genero', 'admin_name' => 'Género', 'type' => 'select', 'swatch_type' => 'text',
            'is_required' => 1, 'is_unique' => 0, 'is_filterable' => 1, 'is_comparable' => 0,
            'is_configurable' => 0, 'is_user_defined' => 1, 'is_visible_on_front' => 1,
            'value_per_locale' => 0, 'value_per_channel' => 0, 'enable_wysiwyg' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('attribute_translations')->insert(['attribute_id' => $id, 'locale' => 'es', 'name' => 'Género']);

        DB::table('attribute_group_mappings')->insert([
            'attribute_id' => $id,
            'attribute_group_id' => DB::table('attribute_groups')->where('attribute_family_id', 1)->where('code', 'general')->value('id'),
            'position' => 7,
        ]);
    }

    /** Replaces the factory options of an attribute (admin name => es label). */
    public static function options(string $code, array $options): void
    {
        $attributeId = DB::table('attributes')->where('code', $code)->value('id');
        $old = DB::table('attribute_options')->where('attribute_id', $attributeId)->pluck('id');

        DB::table('attribute_option_translations')->whereIn('attribute_option_id', $old)->delete();
        DB::table('attribute_options')->whereIn('id', $old)->delete();

        $position = 1;

        foreach ($options as $adminName => $label) {
            $id = DB::table('attribute_options')->insertGetId([
                'attribute_id' => $attributeId, 'admin_name' => (string) $adminName, 'sort_order' => $position++,
            ]);

            DB::table('attribute_option_translations')->insert([
                'attribute_option_id' => $id, 'locale' => 'es', 'label' => (string) $label,
            ]);
        }
    }

    public static function category(string $slug, string $name): Category
    {
        $category = Category::factory()->create(['parent_id' => 1]);

        // "locale" is not mass assignable: updateOrCreate silently stored it empty and the
        // category had no Spanish URL (found in Spec 002 · T07). forceFill keeps it.
        $category->translations()->firstOrNew(['locale' => 'es'])
            ->forceFill(['locale' => 'es', 'name' => $name, 'slug' => $slug, 'description' => $name, 'locale_id' => 1])
            ->save();

        return $category->refresh();
    }
}
