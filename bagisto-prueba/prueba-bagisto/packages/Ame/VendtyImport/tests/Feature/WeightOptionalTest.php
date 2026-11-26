<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Support\Facades\DB;

function weightIsRequired(): int
{
    return (int) DB::table('attributes')->where('code', 'weight')->value('is_required');
}

function weightMigration(): object
{
    return require dirname(__DIR__, 2).'/src/Database/Migrations/2026_11_26_000002_make_weight_attribute_optional.php';
}

it('leaves the weight attribute optional after migrating (RF-13, D13)', function () {
    expect(weightIsRequired())->toBe(0);
});

it('can be reverted: down() makes weight required again and up() optional again', function () {
    weightMigration()->down();
    expect(weightIsRequired())->toBe(1);

    weightMigration()->up();
    expect(weightIsRequired())->toBe(0);
});

it('only touches the weight attribute', function () {
    $requiredBefore = DB::table('attributes')->where('code', '!=', 'weight')->pluck('is_required', 'code');

    weightMigration()->down();
    weightMigration()->up();

    expect(DB::table('attributes')->where('code', '!=', 'weight')->pluck('is_required', 'code'))
        ->toEqual($requiredBefore);
});
