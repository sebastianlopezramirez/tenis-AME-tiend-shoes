<?php

/*
 * AMÉ SHOW ROOM · Rutas Wompi Colombia
 *
 *   GET  /wompi/pagar    → WompiController::pay()
 *                           Crea la orden y muestra el widget de Wompi.
 *
 *   GET  /wompi/retorno  → WompiController::returnFromWompi()
 *                           Wompi redirige aquí con ?id=TRANSACTION_ID.
 *
 *   POST /wompi/webhook  → WompiController::webhook()
 *                           Eventos asíncronos de Wompi (sin CSRF).
 */

use Ame\Theme\Http\Controllers\WompiController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('wompi')->name('ame.wompi.')->group(function () {

    // Página de pago con widget Wompi (GET)
    Route::get('/pagar', [WompiController::class, 'pay'])
        ->name('pay');

    // Retorno de Wompi post-pago (GET — Wompi añade ?id=TRANSACTION_ID)
    Route::get('/retorno', [WompiController::class, 'returnFromWompi'])
        ->name('return');

    // Eventos webhook de Wompi (POST — excluido de verificación CSRF)
    // Wompi llama desde sus servidores; no tiene cookie de sesión.
    Route::post('/webhook', [WompiController::class, 'webhook'])
        ->name('webhook')
        ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
        ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);
});
