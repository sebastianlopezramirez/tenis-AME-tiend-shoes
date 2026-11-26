<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reads the options that exist today in Bagisto (admin names), in the same
 * normalized form the analyzer uses: sizes as-is, colors lower case, brands upper case.
 */
class AttributeOptions
{
    /** @return string[] */
    public function sizes(): array
    {
        return $this->adminNames('size')->all();
    }

    /** @return string[] */
    public function colors(): array
    {
        return $this->adminNames('color')->map(fn ($v) => Str::lower(Str::ascii($v)))->all();
    }

    /** @return string[] */
    public function brands(): array
    {
        return $this->adminNames('brand')->map(fn ($v) => Str::upper(Str::ascii($v)))->all();
    }

    private function adminNames(string $code)
    {
        return DB::table('attribute_options')
            ->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
            ->where('attributes.code', $code)
            ->orderBy('attribute_options.sort_order')
            ->pluck('attribute_options.admin_name')
            ->map(fn ($v) => trim((string) $v));
    }
}
