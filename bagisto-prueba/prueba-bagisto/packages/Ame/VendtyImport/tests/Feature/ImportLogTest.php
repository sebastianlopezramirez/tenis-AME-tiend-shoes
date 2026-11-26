<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

use Ame\VendtyImport\Tests\Support\AmeCatalog;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->tmp = sys_get_temp_dir().'/ame-log-'.uniqid();
    $this->log = $this->tmp.'/importador-vendty.log';

    config([
        'ame-vendty.reports_path' => $this->tmp.'/reportes',
        'logging.channels.ame-vendty.path' => $this->log,
    ]);
    Log::forgetChannel('ame-vendty');

    AmeCatalog::seed();
    $this->mini = dirname(__DIR__).'/fixtures/vendty-mini.xlsx';
});

afterEach(function () {
    Log::forgetChannel('ame-vendty');
    File::deleteDirectory($this->tmp);
});

it('writes start, plan and end to its own log file (D14, principle 8)', function () {
    $this->artisan('ame:importar-vendty', ['archivo' => $this->mini, '--fuente' => 'default'])->assertExitCode(0);

    $log = File::get($this->log);

    expect($log)->toContain('INFO: Inicio importación')
        ->toContain('"archivo":"vendty-mini.xlsx"')
        ->toContain('"fuente":"default"')
        ->toContain('"hash":"'.hash_file('sha256', $this->mini).'"')
        ->toContain('INFO: Plan: 8 productos, 9 variantes, 13 unidades, 5 rechazadas')
        ->toMatch('/INFO: Fin importación: 8 productos, 9 variantes, 13 unidades en [\d,]+ s/');
});

it('shows the progress and the total time in the console (Plan · Rendimiento)', function () {
    $this->artisan('ame:importar-vendty', ['archivo' => $this->mini, '--fuente' => 'default'])
        ->expectsOutputToContain('8/8 productos')
        ->expectsOutputToContain('Duración total:')
        ->assertExitCode(0);
});

it('logs the error when the import fails, so it can be diagnosed later', function () {
    Event::listen('catalog.product.update.after', fn () => throw new RuntimeException('falla forzada para el log'));

    $this->artisan('ame:importar-vendty', ['archivo' => $this->mini, '--fuente' => 'default'])->assertExitCode(1);

    expect(File::get($this->log))->toContain('ERROR: Importación revertida: falla forzada para el log');
});

it('logs why the command stopped before importing', function () {
    $this->artisan('ame:importar-vendty', ['archivo' => $this->mini, '--fuente' => 'bodega_x'])->assertExitCode(1);

    expect(File::get($this->log))->toContain("WARNING: Importación detenida: La fuente 'bodega_x' no existe");
});

it('marks previews in the log', function () {
    $this->artisan('ame:importar-vendty', ['archivo' => $this->mini, '--fuente' => 'default', '--vista-previa' => true])->assertExitCode(0);

    expect(File::get($this->log))->toContain('"vista_previa":true')->toContain('INFO: Vista previa terminada');
});
