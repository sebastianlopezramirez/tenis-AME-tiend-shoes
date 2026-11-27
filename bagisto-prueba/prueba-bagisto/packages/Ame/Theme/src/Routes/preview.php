<?php

/*
 * AMÉ SHOW ROOM — Tema AMÉ (Spec 002)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Illuminate\Support\Facades\Route;

// Only loaded when APP_ENV=local (ThemeServiceProvider): lets us see the theme pieces
// before the real pages exist. Never registered in testing or production.
Route::middleware('web')->get('ame/vista-previa', fn () => view('ame::vista-previa'))->name('ame.preview');
