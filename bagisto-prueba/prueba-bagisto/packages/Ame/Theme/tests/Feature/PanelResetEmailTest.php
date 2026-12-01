<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * T09 / RF-09, D7: the first thing Filo gets from the system is Bagisto's "restablecer contraseña" e-mail
 * (his user has no known password, RF-02). It must carry the AMÉ logo (T05) and footer (T06), and say
 * nothing of Bagisto or Webkul: body, subject and sender.
 */

use Ame\Theme\Support\AmePanel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Webkul\Admin\Mail\Admin\ResetPasswordNotification;
use Webkul\User\Models\Admin;

function filoForReset(): Admin
{
    return Admin::create([
        'name' => 'Filo', 'email' => 'filo-correo@ame.test', 'password' => bcrypt(str()->random(40)), 'status' => 1,
        'role_id' => DB::table('roles')->where('name', AmePanel::ROLE_NAME)->value('id'),
    ]);
}

beforeEach(fn () => app()->setLocale('es'));

it('sends Filo Bagisto\'s reset e-mail when he asks for it from the sign-in page (RF-09)', function () {
    Notification::fake();
    $filo = filoForReset();

    $this->post(route('admin.forget_password.store'), ['email' => $filo->email]);

    Notification::assertSentTo($filo, ResetPasswordNotification::class);
});

it('carries the AMÉ logo and never names Bagisto or Webkul (RF-09)', function () {
    // The logo's alt text is APP_NAME, read at render time: the production value (deploy list), not .env.testing's.
    config(['app.name' => 'AMÉ SHOW ROOM']);
    $html = (string) (new ResetPasswordNotification('token-de-prueba'))->toMail(filoForReset())->render();

    // Found in T09: this e-mail has no "Desarrollado por…" footer at all; its footer is the help line.
    expect($html)->toContain(Storage::url('configuration/ame/logo-panel.png'))
        ->toContain(route('admin.reset_password.create', 'token-de-prueba'))
        ->toContain('Si necesitas cualquier tipo de ayuda')
        ->not->toContain('images/logo.svg')
        ->not->toMatch('/bagisto|webkul/i');
});

it('has a subject and a sender without Bagisto (RF-09)', function () {
    // The sender name is Bagisto's "Nombre del remitente" setting, whose default it builds at boot from
    // MAIL_FROM_NAME: "Shop" here (.env.testing), "AMÉ SHOW ROOM" in development and production (deploy list).
    // That value is checked on the real development render (T09), not here.
    $mail = (new ResetPasswordNotification('token-de-prueba'))->toMail(filoForReset());

    expect($mail->subject)->toBe('Correo electrónico para restablecer la contraseña')
        ->and($mail->subject.' '.($mail->from[1] ?? ''))->not->toMatch('/bagisto|webkul/i');
});
