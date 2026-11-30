<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Filo's admin user (Spec 003 · T03, D2, RF-02). Used by the migration (deploy) and by `ame:usuario-filo`
 * (when his e-mail arrives after the deploy), so both follow exactly the same rules:
 *  - no e-mail configured → nothing;
 *  - new user → active, "Operación AMÉ" role, a random password nobody knows (he sets his own
 *    with "¿Olvidó su contraseña?");
 *  - existing user with a custom role → gets the role, keeps the password;
 *  - existing user with every permission (Sebastian) → never demoted, only a warning in the log.
 * The id of a user created here is kept in core_config, so reverting removes that user and no other.
 */
final class FiloAccount
{
    public const CREATED_MARKER = 'ame.panel.filo_admin_id';

    /** Creates or updates Filo's user. Returns a short Spanish message with what was done. */
    public static function ensure(): string
    {
        $email = Str::lower(trim((string) config('ame-theme.panel.filo_email')));

        if ($email === '') {
            return 'Sin AME_FILO_EMAIL: no se crea el usuario de Filo (el rol sí existe).';
        }

        $roleId = DB::table('roles')->where('name', AmePanel::ROLE_NAME)->value('id');

        if (! $roleId) {
            throw new \RuntimeException('Falta el rol "'.AmePanel::ROLE_NAME.'": corre las migraciones primero.');
        }

        $existing = DB::table('admins')->where('email', $email)->first();

        if ($existing) {
            $isFullAdmin = DB::table('roles')->where('id', $existing->role_id)->value('permission_type') === 'all';

            if ($isFullAdmin) {
                Log::warning('AMÉ: '.$email.' es administrador con todos los permisos; no se le cambia el rol.');

                return 'El correo '.$email.' es de un administrador con todos los permisos: no se tocó.';
            }

            DB::table('admins')->where('id', $existing->id)->update(['role_id' => $roleId, 'updated_at' => now()]);

            return 'El usuario '.$email.' ya existía: ahora tiene el rol "'.AmePanel::ROLE_NAME.'" (su clave no cambió).';
        }

        $id = DB::table('admins')->insertGetId([
            'name' => (string) config('ame-theme.panel.filo_nombre', 'Filo'),
            'email' => $email,
            'password' => Hash::make(Str::random(64)), // never shown, never stored anywhere else
            'status' => 1,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('core_config')->updateOrInsert(
            ['code' => self::CREATED_MARKER, 'channel_code' => null, 'locale_code' => null],
            ['value' => (string) $id, 'created_at' => now(), 'updated_at' => now()],
        );

        return 'Usuario de Filo creado ('.$email.'). Debe poner su clave con "¿Olvidó su contraseña?".';
    }

    /** Deletes only the user created by ensure(); any other user is left alone. */
    public static function remove(): void
    {
        $id = DB::table('core_config')->where('code', self::CREATED_MARKER)->value('value');

        if ($id) {
            DB::table('admins')->where('id', (int) $id)->delete();
        }

        DB::table('core_config')->where('code', self::CREATED_MARKER)->delete();
    }
}
