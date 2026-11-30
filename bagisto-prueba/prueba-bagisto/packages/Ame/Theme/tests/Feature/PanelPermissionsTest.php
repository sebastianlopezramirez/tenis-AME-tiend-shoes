<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T01 / RF-01: the "Operación AMÉ" role has exactly the 13 permissions Sebastian decided on 2026-11-29,
 * every one of them is a real key of Bagisto's ACL tree (a typo would be silently ignored by Bagisto),
 * and none of the structural areas that stay as Sebastian's paid work sneaks in.
 */

use Ame\Theme\Support\AmePanel;
use Illuminate\Support\Collection;
use Webkul\Core\Acl\AclItem;

/** Every key of Bagisto's permission tree, flattened (catalog, catalog.products, catalog.products.edit…). */
function bagistoAclKeys(Collection $items): array
{
    return $items->flatMap(fn (AclItem $item) => [$item->key, ...bagistoAclKeys($item->children)])->all();
}

it('names the role "Operación AMÉ"', function () {
    expect(AmePanel::ROLE_NAME)->toBe('Operación AMÉ');
});

it('grants exactly the 13 permissions of the spec, no more and no less (RF-01)', function () {
    // Written by hand on purpose: this is the decision of 2026-11-29, so changing the code alone fails here.
    $spec = [
        'dashboard',
        'catalog', 'catalog.products', 'catalog.products.create', 'catalog.products.edit',
        'catalog.products.delete', 'catalog.products.copy',
        'sales', 'sales.orders', 'sales.orders.view',
        'sales.shipments', 'sales.shipments.view', 'sales.shipments.create',
    ];

    expect(AmePanel::PERMISOS)->toHaveCount(13)
        ->and(array_unique(AmePanel::PERMISOS))->toHaveCount(13)
        ->and(collect(AmePanel::PERMISOS)->sort()->values()->all())->toBe(collect($spec)->sort()->values()->all());
});

it('only uses keys that exist in Bagisto\'s permission tree, so a typo cannot be silently ignored', function () {
    $known = bagistoAclKeys(acl()->getItems());

    expect(array_values(array_diff(AmePanel::PERMISOS, $known)))->toBe([]);
});

it('leaves out every structural area that stays as Sebastian\'s work (RF-04)', function () {
    $forbidden = [
        'configuration', 'settings', 'settings.users', 'settings.roles', 'settings.channels',
        'catalog.categories', 'catalog.attributes', 'catalog.families',
        'cms', 'marketing', 'reporting', 'customers',
        'sales.orders.cancel', 'sales.invoices', 'sales.refunds',
    ];

    expect(array_values(array_intersect(AmePanel::PERMISOS, $forbidden)))->toBe([]);
});

it('reads Filo\'s e-mail and name from the .env, with no e-mail by default (D2)', function () {
    expect(config('ame-theme.panel.filo_email'))->toBeNull()
        ->and(config('ame-theme.panel.filo_nombre'))->toBe('Filo');

    $example = file_get_contents(base_path('.env.example'));

    expect($example)->toContain('AME_FILO_EMAIL=')
        ->and($example)->toContain('AME_FILO_NOMBRE="Filo"');
});
