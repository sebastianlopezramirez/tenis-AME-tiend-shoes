<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T02 / RF-01: a migration creates the "Operación AMÉ" role with exactly AmePanel::PERMISOS, the same in
 * development and production. It can run twice, it fixes a role edited by hand, it is reversible, it never
 * leaves a user without a role, and it never touches Sebastian's "all" role (RF-05).
 */

use Ame\Theme\Support\AmePanel;
use Illuminate\Support\Facades\DB;

const ROLE_MIGRATION = '/src/Database/Migrations/2026_11_30_100001_ame_operacion_role.php';

function roleMigration(): object
{
    return require dirname(__DIR__, 2).ROLE_MIGRATION;
}

function ameRole(): ?object
{
    return DB::table('roles')->where('name', AmePanel::ROLE_NAME)->first();
}

/** Roles with every permission (Sebastian's), as stored — to prove they never change. */
function fullRoles(): array
{
    return DB::table('roles')->where('permission_type', 'all')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();
}

it('creates the role with exactly the 13 permissions, read back from the database (RF-01)', function () {
    $role = ameRole();

    expect($role)->not->toBeNull()
        ->and($role->permission_type)->toBe('custom')
        ->and($role->description)->toBe(AmePanel::ROLE_DESCRIPTION)
        ->and(json_decode($role->permissions, true))->toBe(AmePanel::PERMISOS);
});

it('can run twice without creating a second role', function () {
    roleMigration()->up();
    roleMigration()->up();

    expect(DB::table('roles')->where('name', AmePanel::ROLE_NAME)->count())->toBe(1);
});

it('puts a role edited by hand back to the 13 permissions of the spec', function () {
    DB::table('roles')->where('name', AmePanel::ROLE_NAME)->update([
        'permissions' => json_encode([...AmePanel::PERMISOS, 'configuration', 'settings.users']),
    ]);

    roleMigration()->up();

    expect(json_decode(ameRole()->permissions, true))->toBe(AmePanel::PERMISOS);
});

it('can be reverted and applied again', function () {
    roleMigration()->down();
    expect(ameRole())->toBeNull();

    roleMigration()->up();
    expect(ameRole())->not->toBeNull();
});

it('never deletes the role while a user has it, so nobody is left without a role', function () {
    $roleId = ameRole()->id;

    DB::table('admins')->insert([
        'name' => 'Usuaria de prueba', 'email' => 'rol-en-uso@ame.test', 'password' => bcrypt(str()->random(40)),
        'status' => 1, 'role_id' => $roleId, 'created_at' => now(), 'updated_at' => now(),
    ]);

    roleMigration()->down();

    expect(ameRole()?->id)->toBe($roleId);
});

it('never touches Sebastian\'s role with every permission (RF-05)', function () {
    $before = fullRoles();

    roleMigration()->down();
    roleMigration()->up();

    expect($before)->not->toBe([])
        ->and(fullRoles())->toBe($before);
});
