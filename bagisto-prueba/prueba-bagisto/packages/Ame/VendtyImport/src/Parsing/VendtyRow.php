<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

/**
 * One Vendty row, split and trimmed. Missing pieces are null.
 * The purchase price is never part of it (Spec 001: "Precio Compra nunca se importa").
 */
final readonly class VendtyRow
{
    public function __construct(
        public int $rowNumber,
        public string $code,
        public string $model,
        public ?string $brand,
        public ?string $gender,
        public ?string $size,
        public ?string $color,
        public int $price,
        public int $units,
    ) {}
}
