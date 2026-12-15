<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Providers;

use Ame\VendtyImport\Console\ExportCatalogCommand;
use Ame\VendtyImport\Console\ImportCatalogCommand;
use Ame\VendtyImport\Console\ImportVendtyCommand;
use Illuminate\Support\ServiceProvider;

class VendtyImportServiceProvider extends ServiceProvider
{
    /**
     * Register package services.
     *
     * The console command is added in T11.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/ame-vendty.php', 'ame-vendty');

        // D14 · principle 8: the importer keeps its own log, apart from laravel.log.
        $this->app['config']->set('logging.channels.ame-vendty', array_merge([
            'driver' => 'single',
            'path' => storage_path('logs/importador-vendty.log'),
            'level' => 'info',
        ], $this->app['config']->get('logging.channels.ame-vendty', [])));
    }

    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Database/Migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ImportVendtyCommand::class,
                ExportCatalogCommand::class,
                ImportCatalogCommand::class,
            ]);
        }
    }
}
