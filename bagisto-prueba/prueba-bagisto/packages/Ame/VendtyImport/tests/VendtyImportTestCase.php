<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\VendtyImport\Tests;

use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Base test case for the Vendty importer package.
 *
 * - Inherits DatabaseTransactions from Tests\TestCase: every test is rolled back.
 * - Sends the importer log to a temporary file, so tests never write into the real
 *   storage/logs/importador-vendty.log that Sebastian reads to diagnose (principle 8).
 */
abstract class VendtyImportTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['logging.channels.ame-vendty.path' => sys_get_temp_dir().'/ame-tests-importador-vendty.log']);
        Log::forgetChannel('ame-vendty');
    }
}
