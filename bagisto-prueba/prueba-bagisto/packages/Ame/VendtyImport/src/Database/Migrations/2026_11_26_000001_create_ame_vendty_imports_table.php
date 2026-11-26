<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D9 · RF-04: one row per inventory source already imported from Vendty.
 * The unique index makes a second import of the same source impossible, even if two run at once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ame_vendty_imports', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('inventory_source_id')->unique();
            $table->string('file_name');
            $table->char('file_hash', 64)->comment('SHA-256 of the imported Excel');
            $table->unsignedInteger('products');
            $table->unsignedInteger('variants');
            $table->unsignedInteger('units');
            $table->unsignedInteger('rejected');
            $table->timestamps();

            $table->foreign('inventory_source_id')
                ->references('id')->on('inventory_sources')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ame_vendty_imports');
    }
};
