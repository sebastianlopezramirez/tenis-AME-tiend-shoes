<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

use Illuminate\Support\Str;

/**
 * Normalizes brands and colors and applies the corrections in config/ame-vendty.php (RF-06).
 */
class Dictionary
{
    /** "  nke " → "NIKE" · "ASÍCS" → "ASICS". */
    public function brand(string $raw): string
    {
        $brand = Str::upper($this->plain($raw));

        return config("ame-vendty.brands.{$brand}", $brand);
    }

    /** "Café  beige" → "cafe beige". Each word goes through the color corrections. */
    public function color(string $raw): string
    {
        return collect(explode(' ', Str::lower($this->plain($raw))))
            ->map(fn (string $word) => config("ame-vendty.colors.{$word}", $word))
            ->implode(' ');
    }

    /** No accents, single spaces, trimmed. */
    private function plain(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', Str::ascii($text)));
    }
}
