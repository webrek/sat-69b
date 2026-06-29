<?php

namespace Webrek\Sat69b\Laravel\Console;

use Illuminate\Console\Command;
use Throwable;
use Webrek\Sat69b\Contracts\RefreshableListado;

class SyncCommand extends Command
{
    protected $signature = 'sat69b:sync';

    protected $description = 'Download and cache the latest SAT 69-B listing';

    public function handle(RefreshableListado $listado): int
    {
        try {
            $count = $listado->refresh();
        } catch (Throwable $e) {
            $this->components->error('No se pudo descargar el listado 69-B: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Listado 69-B actualizado: {$count} contribuyentes.");

        return self::SUCCESS;
    }
}
