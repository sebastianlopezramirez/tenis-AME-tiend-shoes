<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function importRecord(int $sourceId): array
{
    return [
        'inventory_source_id' => $sourceId,
        'file_name' => 'existencia_inventario.xlsx',
        'file_hash' => str_repeat('a', 64),
        'products' => 229,
        'variants' => 570,
        'units' => 1410,
        'rejected' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ];
}

it('has the ame_vendty_imports table with its columns (D9)', function () {
    expect(Schema::hasTable('ame_vendty_imports'))->toBeTrue()
        ->and(Schema::hasColumns('ame_vendty_imports', [
            'id', 'inventory_source_id', 'file_name', 'file_hash',
            'products', 'variants', 'units', 'rejected', 'created_at', 'updated_at',
        ]))->toBeTrue();
});

it('allows only one import per inventory source (RF-04)', function () {
    $sourceId = DB::table('inventory_sources')->value('id');

    DB::table('ame_vendty_imports')->insert(importRecord($sourceId));

    expect(fn () => DB::table('ame_vendty_imports')->insert(importRecord($sourceId)))
        ->toThrow(QueryException::class);
});

it('does not accept an import for a source that does not exist', function () {
    expect(fn () => DB::table('ame_vendty_imports')->insert(importRecord(999999)))
        ->toThrow(QueryException::class);
});
