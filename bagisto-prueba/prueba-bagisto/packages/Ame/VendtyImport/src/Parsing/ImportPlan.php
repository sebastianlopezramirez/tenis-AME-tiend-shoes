<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

/**
 * What an import will do. The preview shows it, the import writes it (D15).
 */
final readonly class ImportPlan
{
    /**
     * @param  ProductGroup[]  $groups
     * @param  Rejection[]  $rejections
     * @param  string[]  $newBrands
     * @param  string[]  $newColors
     */
    public function __construct(
        public array $groups,
        public array $rejections,
        public int $ignoredCount,
        public array $newBrands,
        public array $newColors,
    ) {}

    public function variantCount(): int
    {
        return array_sum(array_map(fn (ProductGroup $g) => count($g->variants), $this->groups));
    }

    public function unitCount(): int
    {
        return array_sum(array_map(
            fn (ProductGroup $g) => array_sum(array_map(fn (VendtyRow $v) => $v->units, $g->variants)),
            $this->groups
        ));
    }

    public function group(string $name): ?ProductGroup
    {
        return collect($this->groups)->firstWhere('name', $name);
    }
}
