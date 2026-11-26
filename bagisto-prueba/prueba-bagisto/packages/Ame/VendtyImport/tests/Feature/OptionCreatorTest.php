<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Catalog\OptionCreator;
use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => AmeCatalog::seed(categories: false));

/** [admin_name, es label, sort_order] of one option. */
function optionRow(string $code, string $adminName): ?array
{
    $row = DB::table('attribute_options as o')
        ->join('attributes as a', 'a.id', '=', 'o.attribute_id')
        ->leftJoin('attribute_option_translations as t', fn ($j) => $j->on('t.attribute_option_id', '=', 'o.id')->where('t.locale', 'es'))
        ->where('a.code', $code)->where('o.admin_name', $adminName)
        ->first(['o.admin_name', 't.label', 'o.sort_order']);

    return $row ? [$row->admin_name, $row->label, (int) $row->sort_order] : null;
}

function optionCount(string $code): int
{
    return DB::table('attribute_options as o')->join('attributes as a', 'a.id', '=', 'o.attribute_id')->where('a.code', $code)->count();
}

it('creates a missing color in the AMÉ style: lower case name, Title Case label, at the end (RF-08, D11)', function () {
    app(OptionCreator::class)->ensure('color', ['iris']);

    expect(optionRow('color', 'iris'))->toBe(['iris', 'Iris', 12]);
});

it('creates missing brands in the AMÉ style: UPPER CASE name, Title Case label (RF-11, D11)', function () {
    app(OptionCreator::class)->ensure('brand', ['REEBOK', 'OFF WHITE']);

    expect(optionRow('brand', 'REEBOK'))->toBe(['REEBOK', 'Reebok', 7])
        ->and(optionRow('brand', 'OFF WHITE'))->toBe(['OFF WHITE', 'Off White', 8]);
});

it('returns the id of every value, existing or new, and never duplicates', function () {
    $creator = app(OptionCreator::class);

    $first = $creator->ensure('color', ['negro', 'iris']);
    $again = $creator->ensure('color', ['negro', 'iris']);

    expect(array_keys($first))->toBe(['negro', 'iris'])
        ->and($again)->toBe($first)
        ->and(optionCount('color'))->toBe(12)
        ->and($first['negro'])->toBe((int) DB::table('attribute_options')->where('admin_name', 'negro')->value('id'));
});

it('matches existing options without caring about accents or case', function () {
    $ids = app(OptionCreator::class)->ensure('color', ['café']);

    expect($ids['café'])->toBe((int) DB::table('attribute_options')->where('admin_name', 'cafe')->value('id'))
        ->and(optionCount('color'))->toBe(11);
});
