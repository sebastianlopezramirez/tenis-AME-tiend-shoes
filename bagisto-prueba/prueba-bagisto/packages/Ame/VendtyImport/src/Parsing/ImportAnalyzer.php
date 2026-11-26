<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Parsing;

/**
 * Turns the Excel rows into an ImportPlan. No database access: the existing
 * sizes, colors and brands are passed in (admin names of the attribute options).
 */
class ImportAnalyzer
{
    private const GENDERS = ['HOMBRE', 'MUJER', 'UNISEX'];

    public function __construct(
        private VendtyRowParser $parser,
        private Dictionary $dictionary,
        private ColorResolver $colors,
        private ProductNamer $namer,
    ) {}

    /** @param  array<int, array>  $rows  keyed by Excel row number, each row keyed by Vendty header */
    public function analyze(array $rows, array $sizes, array $colors, array $brands): ImportPlan
    {
        $importable = array_filter($rows, fn (array $row) => $this->parser->isImportable($row));
        $codeCount = array_count_values(array_map(fn ($row) => trim((string) $row['Codigo']), $importable));

        $buckets = [];
        $rejections = [];

        foreach ($importable as $rowNumber => $raw) {
            $row = $this->parser->parse($raw, $rowNumber);
            $reason = $codeCount[$row->code] > 1 ? 'Código repetido en el archivo' : $this->problem($row, $sizes);

            if ($reason !== null) {
                $rejections[] = new Rejection($rowNumber, $row->code, trim((string) $raw['Producto']), $reason);

                continue;
            }

            $key = $row->model.'|'.$this->dictionary->color($row->color).'|'.$row->gender;
            $buckets[$key][] = $row;
        }

        $groups = array_values(array_map(fn (array $variants) => $this->group($variants, $colors), $buckets));

        return new ImportPlan(
            groups: $groups,
            rejections: $rejections,
            ignoredCount: count($rows) - count($importable),
            newBrands: $this->newOnes(array_map(fn ($g) => $g->brand, $groups), $brands),
            newColors: $this->newOnes(array_map(fn ($g) => $g->filterColor, array_filter($groups, fn ($g) => $g->isNewColor)), $colors),
        );
    }

    /** RF-07: the first problem found, or null when the row can be imported. */
    private function problem(VendtyRow $row, array $sizes): ?string
    {
        return match (true) {
            $row->brand === null => 'Sin marca',
            $row->gender === null => 'Sin género',
            ! in_array($row->gender, self::GENDERS, true) => "Género no reconocido ({$row->gender})",
            $row->size === null => 'Sin talla',
            ! in_array($row->size, $sizes, true) => "Talla fuera de escala ({$row->size})",
            $row->color === null => 'Sin color',
            default => null,
        };
    }

    /** @param  VendtyRow[]  $variants */
    private function group(array $variants, array $colors): ProductGroup
    {
        $first = $variants[0];
        $color = $this->colors->resolve($first->color, $colors);

        return new ProductGroup(
            name: $this->namer->name($first->model, $first->color, $first->gender),
            urlKey: $this->namer->urlKey($first->model, $first->color, $first->gender),
            model: $first->model,
            brand: $this->dictionary->brand($first->brand),
            gender: $first->gender,
            colorText: $first->color,
            filterColor: $color->color,
            isNewColor: $color->isNew,
            variants: $variants,
        );
    }

    /** Values not in the existing options, unique and sorted. */
    private function newOnes(array $values, array $existing): array
    {
        return collect($values)->unique()->diff($existing)->sort()->values()->all();
    }
}
