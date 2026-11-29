<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T23 (Fase 7) / RF-11: the customer's sign-in, sign-up, forgot-password and reset-password pages
 * (Bagisto's Vue forms) carry the AMÉ identity and never name Bagisto, Webkul or Velocity.
 */

use Illuminate\Support\Facades\DB;

/** Every place where the platform shows through, with some context, for a readable failure. */
function accountLeaks(string $html): array
{
    preg_match_all('/.{0,60}(bagisto|webkul|velocity|guayos?).{0,40}/iu', $html, $matches);

    return array_values(array_unique(array_map('trim', $matches[0])));
}

function accountPage(string $page): string
{
    return match ($page) {
        'login' => route('shop.customer.session.index', absolute: false),
        'registro' => route('shop.customers.register.index', absolute: false),
        'olvido' => route('shop.customers.forgot_password.create', absolute: false),
        'restablecer' => route('shop.customers.reset_password.create', 'token-de-prueba', absolute: false),
    };
}

dataset('account pages', ['login', 'registro', 'olvido', 'restablecer']);

it('never names Bagisto, Webkul or Velocity on the account pages (RF-11)', function (string $page) {
    expect(accountLeaks($this->get(accountPage($page))->assertOk()->getContent()))->toBe([]);
})->with('account pages');

it('shows the AMÉ ribbon, header band and footer once on the account pages (RF-11)', function (string $page) {
    $html = $this->get(accountPage($page))->getContent();

    expect(substr_count($html, '<header class="ame-header ame-band'))->toBe(1)
        ->and(substr_count($html, '<p class="ame-ribbon">'))->toBe(1)
        ->and($html)
        ->toContain('images/logo-ame-92.webp')
        ->toContain('/themes/shop/ame/css/ame-checkout.css')
        ->toMatch('#<link rel="icon" href="[^"]+/themes/shop/ame/images/favicon\.ico\?v=[0-9a-f]{8}"#')
        ->toContain('© '.date('Y').' AMÉ SHOW ROOM');
})->with('account pages');

it('offers no social sign-in buttons (RF-11)', function (string $page) {
    expect($this->get(accountPage($page))->getContent())->not->toContain('social-login');
})->with(['login', 'registro']);

it('gives the reset-password page a real title instead of a translation key', function () {
    expect($this->get(accountPage('restablecer'))->getContent())
        ->not->toContain('shop::app.')
        ->toMatch('#<title>\s*Restablecer contraseña\s*</title>#iu');
});

it('switches social sign-in off and can be reverted to the installer value', function () {
    $migration = require dirname(__DIR__, 2).'/src/Database/Migrations/2026_11_29_100004_account_pages_settings.php';
    $values = fn () => DB::table('core_config')->where('code', 'like', 'customer.settings.social_login.enable_%')
        ->where('channel_code', 'default')->pluck('value')->unique()->values()->all();

    expect($values())->toBe(['0']);

    $migration->down();
    expect($values())->toBe(['1']);

    $migration->up();
    expect($values())->toBe(['0']);
});

it('leaves the store pages without the account header', function () {
    expect($this->get('/')->getContent())->not->toContain('ame-co-bar');
});
