<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Webkul\Attribute\Repositories\AttributeOptionRepository;

/**
 * D11 · RF-08 · RF-11: makes sure every color / brand the import needs exists,
 * creating the missing ones with Bagisto's own repository (as the admin panel does)
 * and in the AMÉ style: color "iris"/Iris, brand "REEBOK"/Reebok.
 */
class OptionCreator
{
    public function __construct(private AttributeOptionRepository $options) {}

    /**
     * @param  string[]  $values  normalized values (colors lower case, brands upper case)
     * @return array<string, int> value => attribute option id, in the order given
     */
    public function ensure(string $code, array $values): array
    {
        $attributeId = (int) DB::table('attributes')->where('code', $code)->value('id');
        $ids = [];

        foreach ($values as $value) {
            $ids[$value] = $this->find($attributeId, $code, $value) ?? $this->create($attributeId, $code, $value);
        }

        return $ids;
    }

    private function find(int $attributeId, string $code, string $value): ?int
    {
        $wanted = $this->normalize($code, $value);

        $id = DB::table('attribute_options')->where('attribute_id', $attributeId)->get(['id', 'admin_name'])
            ->first(fn ($option) => $this->normalize($code, (string) $option->admin_name) === $wanted)?->id;

        return $id === null ? null : (int) $id;
    }

    private function create(int $attributeId, string $code, string $value): int
    {
        $adminName = $this->normalize($code, $value);

        return (int) $this->options->create([
            'attribute_id' => $attributeId,
            'admin_name' => $adminName,
            'sort_order' => (int) DB::table('attribute_options')->where('attribute_id', $attributeId)->max('sort_order') + 1,
            'swatch_value' => null,
            'es' => ['label' => mb_convert_case(mb_strtolower($adminName), MB_CASE_TITLE)],
        ])->id;
    }

    /** Colors lower case; brands and genders upper case; never accents (same rule as AttributeOptions). */
    private function normalize(string $code, string $value): string
    {
        $plain = trim(Str::ascii($value));

        return in_array($code, ['brand', 'genero'], true) ? Str::upper($plain) : Str::lower($plain);
    }
}
