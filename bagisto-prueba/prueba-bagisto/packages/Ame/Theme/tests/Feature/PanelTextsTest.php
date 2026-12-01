<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T06 / RF-07, RF-10: our lang/vendor/admin/es/app.php replaces Bagisto's "Desarrollado por Bagisto…
 * Webkul" in the panel, its sign-in pages and its e-mails with Sebastian's footer, whose year follows the
 * clock; and the product status "Desactivar" (a verb) becomes "Inactivo", next to "Activo".
 */

use Illuminate\Support\Carbon;

function ameFooter(): string
{
    return 'Desarrollado por Sebastian Lopez Ramirez · © '.now()->year.' AMÉ SHOW ROOM · Derechos reservados';
}

/**
 * Every Bagisto key that prints "Desarrollado por Bagisto… Webkul" in the panel and its sign-in pages.
 * (T09: the admin e-mails have no such footer; footer.copy-right is used by no Bagisto view, so it is not here.)
 */
const FOOTER_KEYS = [
    'components.layouts.powered-by.description',
    'users.sessions.powered-by-description',
    'users.forget-password.create.powered-by-description',
    'users.reset-password.powered-by-description',
];

it('replaces every "Desarrollado por Bagisto… Webkul" with Sebastian\'s footer (RF-07)', function () {
    foreach (FOOTER_KEYS as $key) {
        $text = trans('admin::app.'.$key, ['bagisto' => 'Bagisto', 'webkul' => 'Webkul'], 'es');

        expect($text)->toBe(ameFooter(), $key)
            ->and($text)->not->toMatch('/bagisto|webkul/i');
    }
});

it('takes the year from the clock, so in 2031 it says 2031 with no code change (RF-07)', function () {
    Carbon::setTestNow('2031-03-01 10:00:00');
    app('translator')->setLoaded([]); // a new request reads the lang files again

    try {
        expect(trans('admin::app.components.layouts.powered-by.description', [], 'es'))
            ->toBe('Desarrollado por Sebastian Lopez Ramirez · © 2031 AMÉ SHOW ROOM · Derechos reservados');
    } finally {
        Carbon::setTestNow();
        app('translator')->setLoaded([]);
    }
});

it('names the product status "Inactivo", next to "Activo" (RF-10)', function () {
    expect(trans('admin::app.catalog.products.index.datagrid.disable', [], 'es'))->toBe('Inactivo')
        ->and(trans('admin::app.catalog.products.index.datagrid.active', [], 'es'))->toBe('Activo');
});

/*
 * T10 / RF-10: what the walk-through of Filo's screens found (plan.md has the full list).
 */
it('translates "Order Items", which Bagisto prints as a JSON key no es.json has (RF-10)', function () {
    // sales/orders/view.blade.php: @lang('Order Items') ({{ count($order->items) }})
    expect(trans('Order Items', [], 'es'))->toBe('Artículos del pedido');
});

it('fixes the variant image label, which Bagisto\'s Spanish file has as ":qty Cantidad" (RF-10)', function () {
    // English: "Product Image". The Spanish file reuses the quantity text by mistake, so Filo sees ":qty Cantidad".
    expect(trans('admin::app.catalog.products.edit.types.configurable.image-placeholder', [], 'es'))
        ->toBe('Imagen del producto')
        ->and(trans('admin::app.catalog.products.edit.types.configurable.qty', ['qty' => 3], 'es'))->toBe('3 Cantidad');
});

it('leaves every other text of the panel as Bagisto has it', function () {
    expect(trans('admin::app.catalog.products.index.datagrid.edit', [], 'es'))->toBe('Editar')
        ->and(trans('admin::app.users.sessions.title', [], 'es'))->not->toBe('admin::app.users.sessions.title');
});

it('shows the footer on the real panel sign-in page, without Bagisto or Webkul (RF-07, RF-09)', function () {
    app()->setLocale('es');
    $html = $this->get(route('admin.session.create'))->assertOk()->getContent();

    expect($html)->toContain(e(ameFooter()))
        ->not->toContain('bagisto.com')
        ->not->toContain('webkul.com');
});
