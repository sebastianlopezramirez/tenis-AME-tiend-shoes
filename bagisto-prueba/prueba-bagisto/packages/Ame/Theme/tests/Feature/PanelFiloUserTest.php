<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T03 / RF-02: Filo's admin user exists only when his e-mail is configured, with the "Operación AMÉ" role and
 * a password nobody knows (he sets his own with "¿Olvidó su contraseña?"). An existing user keeps its
 * password, an administrator with every permission is never demoted, and reverting removes only the user
 * that was created. The same logic runs from the migration (deploy) and from `ame:usuario-filo` (later).
 */

use Ame\Theme\Support\AmePanel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

const FILO_MIGRATION = '/src/Database/Migrations/2026_11_30_100002_ame_filo_user.php';
const FILO_EMAIL = 'filo@ame.test';

function filoMigration(): object
{
    return require dirname(__DIR__, 2).FILO_MIGRATION;
}

function filoAdmin(string $email = FILO_EMAIL): ?object
{
    return DB::table('admins')->where('email', $email)->first();
}

function operacionRoleId(): int
{
    return DB::table('roles')->where('name', AmePanel::ROLE_NAME)->value('id');
}

function addAdmin(string $email, int $roleId, string $password): int
{
    return DB::table('admins')->insertGetId([
        'name' => 'Ya existía', 'email' => $email, 'password' => Hash::make($password),
        'status' => 1, 'role_id' => $roleId, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

beforeEach(function () {
    filoMigration()->down(); // whatever the test database already has, start without Filo's user
});

it('creates no user while Filo\'s e-mail is not configured', function () {
    config(['ame-theme.panel.filo_email' => null]);
    $before = DB::table('admins')->count();

    filoMigration()->up();

    expect(DB::table('admins')->count())->toBe($before);
});

it('creates Filo\'s user, active, with the role and a password nobody knows (RF-02)', function () {
    config(['ame-theme.panel.filo_email' => '  Filo@AME.test ', 'ame-theme.panel.filo_nombre' => 'Filo']);

    filoMigration()->up();
    $filo = filoAdmin();

    expect($filo)->not->toBeNull()
        ->and($filo->name)->toBe('Filo')
        ->and((int) $filo->status)->toBe(1)
        ->and((int) $filo->role_id)->toBe(operacionRoleId())
        ->and($filo->password)->not->toBeEmpty();

    foreach (['', 'admin123', 'filo', 'Filo', '12345678', 'password', 'ame123'] as $guess) {
        expect(Hash::check($guess, $filo->password))->toBeFalse();
    }
});

it('can run twice without a second user', function () {
    config(['ame-theme.panel.filo_email' => FILO_EMAIL]);

    filoMigration()->up();
    filoMigration()->up();

    expect(DB::table('admins')->where('email', FILO_EMAIL)->count())->toBe(1);
});

it('gives an existing user the role without changing the password', function () {
    $otherCustom = DB::table('roles')->insertGetId([
        'name' => 'Otro rol', 'permission_type' => 'custom', 'permissions' => json_encode(['dashboard']),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $id = addAdmin(FILO_EMAIL, $otherCustom, 'la-clave-de-filo');
    config(['ame-theme.panel.filo_email' => FILO_EMAIL]);

    filoMigration()->up();
    $filo = filoAdmin();

    expect((int) $filo->id)->toBe($id)
        ->and((int) $filo->role_id)->toBe(operacionRoleId())
        ->and(Hash::check('la-clave-de-filo', $filo->password))->toBeTrue();
});

it('never demotes an administrator with every permission, and says so in the log', function () {
    $sebastian = DB::table('admins')->join('roles', 'roles.id', '=', 'admins.role_id')
        ->where('roles.permission_type', 'all')->select('admins.*')->first();
    config(['ame-theme.panel.filo_email' => $sebastian->email]);
    Log::spy();

    filoMigration()->up();

    expect((array) filoAdmin($sebastian->email))->toBe((array) $sebastian);
    Log::shouldHaveReceived('warning')->once();
});

it('reverts by deleting only the user it created', function () {
    $otherId = addAdmin('otra-persona@ame.test', operacionRoleId(), 'otra-clave');
    config(['ame-theme.panel.filo_email' => FILO_EMAIL]);
    filoMigration()->up();

    filoMigration()->down();

    expect(filoAdmin())->toBeNull()
        ->and(DB::table('admins')->where('id', $otherId)->exists())->toBeTrue();
});

it('never deletes a user it did not create', function () {
    $id = addAdmin(FILO_EMAIL, operacionRoleId(), 'la-clave-de-filo');
    config(['ame-theme.panel.filo_email' => FILO_EMAIL]);
    filoMigration()->up();

    filoMigration()->down();

    expect(DB::table('admins')->where('id', $id)->exists())->toBeTrue();
});

it('does the same from the command, for when the e-mail arrives after the deploy', function () {
    config(['ame-theme.panel.filo_email' => FILO_EMAIL]);

    $this->artisan('ame:usuario-filo')->assertSuccessful();

    expect((int) filoAdmin()?->role_id)->toBe(operacionRoleId());
});
