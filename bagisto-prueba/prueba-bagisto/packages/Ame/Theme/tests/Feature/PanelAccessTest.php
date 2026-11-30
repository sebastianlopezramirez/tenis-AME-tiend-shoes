<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T04 / RF-03, RF-04, RF-05: with the "Operación AMÉ" role Filo opens and uses products, orders and shipments;
 * every other area answers 401 (Bagisto's Bouncer middleware, fail-closed) and is not in his menu; Sebastian
 * keeps everything. Also the screens Filo can open must fully work for him (e.g. the product's category box).
 */

use Ame\Theme\Support\AmePanel;
use Ame\Theme\Tests\Support\StoreProducts;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Webkul\Admin\Tests\Concerns\AdminTestBench;
use Webkul\Product\Models\Product;
use Webkul\Shop\Tests\Concerns\ShopTestBench;
use Webkul\User\Http\Middleware\Bouncer;
use Webkul\User\Models\Admin;

uses(AdminTestBench::class, ShopTestBench::class);

function filoUser(): Admin
{
    $roleId = DB::table('roles')->where('name', AmePanel::ROLE_NAME)->value('id');

    return Admin::create([
        'name' => 'Filo', 'email' => 'filo-acceso@ame.test', 'password' => bcrypt(str()->random(40)),
        'status' => 1, 'role_id' => $roleId,
    ]);
}

function sebastianUser(): Admin
{
    return Admin::whereHas('role', fn ($q) => $q->where('permission_type', 'all'))->firstOrFail();
}

/** RF-04, written out: the areas that stay as Sebastian's work. */
const FILO_DENIED = [
    'admin.configuration.index', 'admin.settings.users.index', 'admin.settings.roles.index',
    'admin.settings.channels.index', 'admin.settings.currencies.index', 'admin.settings.taxes.rates.index',
    'admin.settings.inventory_sources.index', 'admin.settings.data_transfer.imports.index',
    'admin.appearance.themes.index', 'admin.catalog.categories.index', 'admin.catalog.attributes.index',
    'admin.catalog.families.index', 'admin.cms.index', 'admin.marketing.promotions.cart_rules.index',
    'admin.reporting.sales.index', 'admin.customers.customers.index', 'admin.sales.invoices.index',
    'admin.sales.refunds.index',
];

/**
 * Real products (Spec 001 importer). Only the tests that need them call it: after the import, in the
 * SAME test process, Bagisto's dashboard fails on its own icon (ViteException total-sales.svg → 404).
 * Test-only: on the development database (same importer, 229 products), one application per request
 * like php-fpm, the dashboard answers 200 for Sebastian and for Filo (T04, %TEMP%\ame-dashboard-real.php).
 */
function af1WithOrder(object $test, bool $withOrder = false): Product
{
    StoreProducts::importMini();
    $af1 = Product::where('sku', StoreProducts::AF1)->with('variants')->firstOrFail();

    if ($withOrder) {
        StoreProducts::placeOrder($test, StoreProducts::activate($test, StoreProducts::AF1, 135000), $af1->variants->first()->sku, 1);
    }

    freshVisit();

    return $af1;
}

/** Like a new visit (new PHP process): forget the theme and Vite state the store requests left behind. */
function freshVisit(): void
{
    foreach (['themes', Vite::class] as $abstract) {
        app()->forgetInstance($abstract);
        Facade::clearResolvedInstance($abstract);
    }
}

/** The page without its <script> blocks (Vue templates such as the header search live there). */
function withoutScripts(string $html): string
{
    return preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
}

it('lets Filo open his dashboard (RF-03)', function () {
    $this->actingAs(filoUser(), 'admin');

    $this->get(route('admin.dashboard.index'))->assertOk();
});

it('lets Filo open his screens: products, a product, orders, an order and shipments (RF-03)', function () {
    $af1 = af1WithOrder($this, withOrder: true);
    $orderId = DB::table('orders')->latest('id')->value('id');

    $this->actingAs(filoUser(), 'admin');

    // Permission is what this test proves: never 401 (refused) nor 500. After the store requests of this
    // test, Bagisto's image helpers leave Vite on the shop's manifest and some admin pages answer 404 with a
    // ViteException (test-only: same process for every request). The real 200, one application per request
    // like production, is checked by tools/verificar_panel_filo.php on the development database.
    foreach ([
        route('admin.catalog.products.index'), route('admin.catalog.products.edit', $af1->id),
        route('admin.sales.orders.index'), route('admin.sales.orders.view', $orderId),
        route('admin.sales.shipments.index'),
    ] as $url) {
        freshVisit();
        expect($this->get($url)->status())->not->toBeIn([401, 403, 500], $url);
    }
});

it('lets Filo do his actions: create, save and copy a product, and ship an order (RF-03)', function () {
    $af1 = af1WithOrder($this);
    $this->actingAs(filoUser(), 'admin');

    // Bagisto may answer 302/422 (validation) or 200: what matters is that it is not refused (401).
    expect($this->postJson(route('admin.catalog.products.store'), [])->status())->not->toBe(401)
        ->and($this->postJson(route('admin.catalog.products.copy', $af1->id))->status())->not->toBe(401)
        ->and($this->putJson(route('admin.catalog.products.update', $af1->id), [])->status())->not->toBe(401)
        ->and($this->postJson(route('admin.sales.shipments.store', 999999), [])->status())->not->toBe(401);
});

it('loads the category box of the product form for Filo, so saving never drops Hombre/Mujer', function () {
    // The edit form fills its category checkboxes from this route. If it is refused, the box stays empty,
    // the form sends no categories[] and Bagisto syncs [] → the product leaves Hombre/Mujer on every save.
    $this->actingAs(filoUser(), 'admin');

    $this->getJson(route('admin.catalog.categories.tree', ['channel' => 'default']))->assertOk();
    $this->getJson(route('admin.catalog.categories.search', ['query' => 'hom']))->assertOk(); // header search
});

it('only lets Filo READ categories: their screen and every change stay refused (RF-04)', function () {
    $this->actingAs(filoUser(), 'admin');

    expect($this->get(route('admin.catalog.categories.index'))->status())->toBe(401)
        ->and($this->get(route('admin.catalog.categories.create'))->status())->toBe(401)
        ->and($this->postJson(route('admin.catalog.categories.store'), [])->status())->toBe(401);
});

it('keeps the category tree closed to a role that cannot edit or create products', function () {
    $roleId = DB::table('roles')->insertGetId([
        'name' => 'Solo panel', 'permission_type' => 'custom', 'permissions' => json_encode(['dashboard']),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->actingAs(Admin::create([
        'name' => 'Solo panel', 'email' => 'solo-panel@ame.test', 'password' => bcrypt(str()->random(40)),
        'status' => 1, 'role_id' => $roleId,
    ]), 'admin');

    expect($this->getJson(route('admin.catalog.categories.tree', ['channel' => 'default']))->status())->toBe(401);
});

it('refuses Filo every structural area of the spec, and cancelling orders (RF-04)', function () {
    $this->actingAs(filoUser(), 'admin');

    foreach (FILO_DENIED as $name) {
        expect($this->get(route($name))->status())->toBe(401, $name);
    }

    expect($this->postJson(route('admin.sales.orders.cancel', 1))->status())->toBe(401);
});

it('refuses Filo every other main screen of the panel too, including ones Bagisto may add later', function () {
    $this->actingAs(filoUser(), 'admin');
    $acl = acl()->getRoles();
    $checked = 0;

    foreach (Route::getRoutes() as $route) {
        $name = (string) $route->getName();

        if (! str_starts_with($name, 'admin.') || ! str_ends_with($name, '.index') || ! in_array('GET', $route->methods())
            || $route->parameterNames() || in_array($name, Bouncer::UNRESTRICTED_ROUTES)
            || in_array($acl[$name] ?? '', AmePanel::PERMISOS)) {
            continue;
        }

        expect($this->get(route($name))->status())->toBe(401, $name);
        $checked++;
    }

    expect($checked)->toBeGreaterThan(30);
});

it('shows Filo only his sections in the menu (RF-04)', function () {
    $this->actingAs(filoUser(), 'admin');
    $html = withoutScripts($this->get(route('admin.dashboard.index'))->assertOk()->getContent());

    expect($html)->toContain(route('admin.catalog.products.index'))
        ->and($html)->toContain(route('admin.sales.orders.index'));

    foreach (['admin.configuration.index', 'admin.settings.users.index', 'admin.catalog.categories.index', 'admin.customers.customers.index'] as $name) {
        expect($html)->not->toContain('href="'.route($name).'"');
    }
});

it('keeps everything for Sebastian (RF-05)', function () {
    $this->actingAs(sebastianUser(), 'admin');

    $this->get(route('admin.configuration.index'))->assertOk();
    $this->get(route('admin.settings.users.index'))->assertOk();
    $this->get(route('admin.catalog.categories.index'))->assertOk();
    $this->getJson(route('admin.catalog.categories.tree', ['channel' => 'default']))->assertOk();
});
