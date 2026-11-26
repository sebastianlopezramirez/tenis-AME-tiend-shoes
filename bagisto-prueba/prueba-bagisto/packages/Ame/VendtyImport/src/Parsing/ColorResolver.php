<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

/**
 * RF-08: the filter color is the first word that matches an existing option.
 * If no word matches, the first word becomes a new option.
 */
class ColorResolver
{
    public function __construct(private Dictionary $dictionary) {}

    /** @param  string[]  $options  admin names of the existing color options */
    public function resolve(string $vendtyColor, array $options): ResolvedColor
    {
        $words = explode(' ', $this->dictionary->color($vendtyColor));

        foreach ($words as $word) {
            if (in_array($word, $options, true)) {
                return new ResolvedColor($word, isNew: false);
            }
        }

        return new ResolvedColor($words[0], isNew: true);
    }
}
