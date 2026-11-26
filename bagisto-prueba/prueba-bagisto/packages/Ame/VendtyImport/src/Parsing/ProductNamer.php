<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

use Illuminate\Support\Str;

/**
 * RF-12: "Modelo Color – Género" in title case.
 * In the model, words with digits or of 1–2 letters stay upper case (AF1, 2026, DN, TN, ON).
 * The color keeps the text Vendty sends, so its accents survive ("Café").
 */
class ProductNamer
{
    public function name(string $model, string $color, string $gender): string
    {
        return $this->title($model, keepCodes: true).' '.$this->title($color).' – '.$this->title($gender);
    }

    /** "nike-af1-clasico-2026-blanco-completo-hombre" */
    public function urlKey(string $model, string $color, string $gender): string
    {
        return Str::slug($this->name($model, $color, $gender));
    }

    private function title(string $text, bool $keepCodes = false): string
    {
        return collect(explode(' ', trim(preg_replace('/\s+/u', ' ', $text))))
            ->map(fn (string $word) => $keepCodes && $this->isCode($word)
                ? mb_strtoupper($word)
                : mb_convert_case(mb_strtolower($word), MB_CASE_TITLE))
            ->implode(' ');
    }

    /** Model codes: contain a digit (AF1, 530) or have 1–2 letters (DN, TN, ON). */
    private function isCode(string $word): bool
    {
        return preg_match('/\d/', $word) === 1 || mb_strlen($word) <= 2;
    }
}
