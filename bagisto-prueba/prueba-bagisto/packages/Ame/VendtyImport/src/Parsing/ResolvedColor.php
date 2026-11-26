<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

final readonly class ResolvedColor
{
    public function __construct(
        public string $color,
        public bool $isNew,
    ) {}
}
