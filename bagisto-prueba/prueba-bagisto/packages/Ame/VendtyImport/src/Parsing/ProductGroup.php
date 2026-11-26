<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

/** RF-09: one configurable product = model + color + gender, one variant per size. */
final readonly class ProductGroup
{
    /** @param  VendtyRow[]  $variants */
    public function __construct(
        public string $name,
        public string $urlKey,
        public string $model,
        public string $brand,
        public string $gender,
        public string $colorText,
        public string $filterColor,
        public bool $isNewColor,
        public array $variants,
    ) {}
}
