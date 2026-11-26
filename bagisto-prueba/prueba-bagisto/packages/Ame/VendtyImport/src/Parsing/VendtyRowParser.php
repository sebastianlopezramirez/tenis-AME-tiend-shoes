<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

/**
 * Splits a Vendty row. "Producto" follows MODELO/MARCA/GÉNERO/TALLA GÉNERO/COLOR.
 * No database access: corrections (T06) and rejections (T08) happen later.
 */
class VendtyRowParser
{
    /** RF-01: only TENIS rows with stock go on; the rest are ignored silently. */
    public function isImportable(array $row): bool
    {
        return mb_strtoupper(trim((string) ($row['Categoria'] ?? ''))) === 'TENIS'
            && (int) ($row['Unidades'] ?? 0) > 0;
    }

    public function parse(array $row, int $rowNumber): VendtyRow
    {
        $parts = array_pad(array_map([$this, 'clean'], explode('/', (string) ($row['Producto'] ?? ''))), 5, '');

        return new VendtyRow(
            rowNumber: $rowNumber,
            code: $this->clean((string) ($row['Codigo'] ?? '')),
            model: mb_strtoupper($parts[0]),
            brand: $this->nullable(mb_strtoupper($parts[1])),
            gender: $this->nullable(mb_strtoupper($parts[2])),
            size: $this->size($parts[3]),
            color: $this->nullable(implode(' ', array_slice($parts, 4))),
            price: (int) round((float) ($row['Precio Venta'] ?? 0)),
            units: (int) ($row['Unidades'] ?? 0),
        );
    }

    /** "8,5 HOMBRE" → "8.5" · "10 HOMBRE" → "10" · "" or "ÚNICA" → null. */
    private function size(string $text): ?string
    {
        return preg_match('/^(\d+(?:[.,]\d+)?)/', $text, $match) ? str_replace(',', '.', $match[1]) : null;
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function nullable(string $text): ?string
    {
        return $text === '' ? null : $text;
    }
}
