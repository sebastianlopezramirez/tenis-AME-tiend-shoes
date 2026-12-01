<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T07 / RF-06, D4: Bagisto's admin header uses ONE logo image in light and dark mode. Our CSS, added through
 * Bagisto's bagisto.admin.layout.head.after hook, inverts the AMÉ logo in dark mode (black letters → white,
 * red kept by the 180° hue turn). The selector must match the image the panel really draws.
 */

use Ame\Theme\Support\AmePanel;
use Illuminate\Support\Facades\DB;
use Webkul\User\Models\Admin;

function adminUser(): Admin
{
    return Admin::whereHas('role', fn ($q) => $q->where('permission_type', 'all'))->firstOrFail();
}

function ameAdminStyle(string $html): ?string
{
    return preg_match('#<style data-ame="admin">(.*?)</style>#s', $html, $m) ? $m[1] : null;
}

it('adds the AMÉ admin style to the panel, once (D4)', function () {
    $this->actingAs(adminUser(), 'admin');
    $html = $this->get(route('admin.dashboard.index'))->assertOk()->getContent();

    expect(substr_count($html, '<style data-ame="admin">'))->toBe(1)
        ->and(ameAdminStyle($html))->toContain('html.dark')
        ->and(ameAdminStyle($html))->toContain('invert(1)')
        ->and(ameAdminStyle($html))->toContain('hue-rotate(180deg)');
});

it('targets exactly the logo image the panel header draws (RF-06)', function () {
    $this->actingAs(adminUser(), 'admin');
    $html = $this->get(route('admin.dashboard.index'))->assertOk()->getContent();
    $logo = DB::table('core_config')->where('code', 'general.design.admin_logo.logo_image')->value('value');

    preg_match('#img\[src\*="([^"]+)"\]#', ameAdminStyle($html), $selector);

    expect($selector[1] ?? null)->not->toBeNull()
        ->and($logo)->toContain($selector[1])                    // the rule's target is the configured logo…
        ->and($html)->toMatch('#<img[^>]+src="[^"]*'.preg_quote($selector[1], '#').'[^"]*"#'); // …drawn in the header
});

it('is small enough to go inline, with no extra request per screen', function () {
    expect(filesize(dirname(__DIR__, 2).'/src/Resources/assets/css/ame-admin.css'))->toBeLessThan(2048);
});

/*
 * T08 / RF-05, RF-08, D6: "Ayuda y recursos" (Bagisto's ads, marked "Always Visible", no permission) and the
 * profile row with bagisto.png + "Versión" are hidden only from roles without every permission (Filo).
 * The CSS only hides; the real lock is the 401 of admin/help, given by AmeBouncer.
 */

function filoPanelUser(): Admin
{
    return Admin::create([
        'name' => 'Filo', 'email' => 'filo-marca@ame.test', 'password' => bcrypt(str()->random(40)), 'status' => 1,
        'role_id' => DB::table('roles')->where('name', AmePanel::ROLE_NAME)->value('id'),
    ]);
}

function filoOnlyStyle(string $html): ?string
{
    return preg_match('#<style data-ame="filo">(.*?)</style>#s', $html, $m) ? $m[1] : null;
}

it('hides "Ayuda y recursos" and Bagisto\'s logo and version from Filo (RF-08)', function () {
    $this->actingAs(filoPanelUser(), 'admin');
    $css = filoOnlyStyle($this->get(route('admin.dashboard.index'))->assertOk()->getContent());

    expect($css)->not->toBeNull()
        ->and($css)->toContain('a[href$="/admin/help"]')          // the link, in the sidebar and the phone menu
        ->and($css)->toContain('img[src*="logo/bagisto.png"]')   // the profile row: Bagisto's logo + "Versión"
        ->and($css)->toContain('display: none');
});

it('locks admin/help for Filo: hiding is not security, the 401 is (RF-08)', function () {
    $this->actingAs(filoPanelUser(), 'admin');

    expect($this->get(route('admin.help.index'))->status())->toBe(401);
});

it('keeps "Ayuda y recursos", the logo and the version for Sebastian (RF-05)', function () {
    $this->actingAs(adminUser(), 'admin');
    $html = $this->get(route('admin.dashboard.index'))->assertOk()->getContent();

    expect(filoOnlyStyle($html))->toBeNull()
        ->and($html)->toContain('href="'.route('admin.help.index').'"');

    $this->get(route('admin.help.index'))->assertOk();
});
