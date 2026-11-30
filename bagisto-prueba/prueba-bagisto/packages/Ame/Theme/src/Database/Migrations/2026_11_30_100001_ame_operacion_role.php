<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003 · T02, D1, RF-01)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\Theme\Support\AmePanel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Filo's admin role, "Operación AMÉ": products, orders (view) and shipments (view, create). Same as creating it
 * in Configuración › Roles with those boxes ticked, but identical in every environment. The keys come from
 * AmePanel::PERMISOS, so running it again puts a role edited by hand back to the spec. Sebastian's role
 * (permission_type "all") is never touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $values = [
            'description' => AmePanel::ROLE_DESCRIPTION,
            'permission_type' => 'custom',
            'permissions' => json_encode(AmePanel::PERMISOS),
            'updated_at' => now(),
        ];

        if (DB::table('roles')->where('name', AmePanel::ROLE_NAME)->exists()) {
            DB::table('roles')->where('name', AmePanel::ROLE_NAME)->update($values);

            return;
        }

        DB::table('roles')->insert(['name' => AmePanel::ROLE_NAME, 'created_at' => now()] + $values);
    }

    public function down(): void
    {
        $role = DB::table('roles')->where('name', AmePanel::ROLE_NAME)->first();

        if (! $role) {
            return;
        }

        // admins.role_id is required: deleting a role in use would leave that user without one.
        if (DB::table('admins')->where('role_id', $role->id)->exists()) {
            Log::warning('AMÉ: el rol "'.AmePanel::ROLE_NAME.'" tiene usuarios; no se borra al revertir.');

            return;
        }

        DB::table('roles')->where('id', $role->id)->delete();
    }
};
