<?php

/*
 * AMÉ SHOW ROOM — Panel de Filo (Spec 003)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 */

namespace Ame\Theme\Console;

use Ame\Theme\Support\FiloAccount;
use Illuminate\Console\Command;

/** Creates or updates Filo's admin user from AME_FILO_EMAIL (Spec 003 · T03). Safe to run again. */
class FiloUserCommand extends Command
{
    protected $signature = 'ame:usuario-filo';

    protected $description = 'Crea o actualiza el usuario de Filo (rol "Operación AMÉ") con el correo de AME_FILO_EMAIL';

    public function handle(): int
    {
        $this->info(FiloAccount::ensure());

        return self::SUCCESS;
    }
}
