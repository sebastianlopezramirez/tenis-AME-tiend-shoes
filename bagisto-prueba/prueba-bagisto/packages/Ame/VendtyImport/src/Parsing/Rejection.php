<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

/** RF-07: a row that is not imported, with the reason shown in the report (Spanish). */
final readonly class Rejection
{
    public function __construct(
        public int $rowNumber,
        public string $code,
        public string $product,
        public string $reason,
    ) {}
}
