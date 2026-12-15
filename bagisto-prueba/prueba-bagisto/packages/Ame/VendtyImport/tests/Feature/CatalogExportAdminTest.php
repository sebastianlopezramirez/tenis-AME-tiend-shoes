<?php

/*
 * AMÉ SHOW ROOM · Exportación/Importación de catálogo propio
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Webkul\User\Models\Admin;

/** Cualquier admin con el rol "all" (Sebastian), sin depender de helpers de otro paquete. */
function fullAccessAdmin(): Admin
{
    return Admin::whereHas('role', fn ($q) => $q->where('permission_type', 'all'))->firstOrFail();
}

it('shows the catalog export page to an admin (settings > data transfer)', function () {
    $this->actingAs(fullAccessAdmin(), 'admin');

    $this->get(route('admin.settings.data_transfer.exportar_catalogo.index'))->assertOk();
});

it('downloads a real CSV when the admin clicks the export button', function () {
    $this->actingAs(fullAccessAdmin(), 'admin');

    $response = $this->get(route('admin.settings.data_transfer.exportar_catalogo.download'));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('catalogo-ame-showroom.csv');
});
