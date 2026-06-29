<?php

namespace Webrek\Sat69b\Laravel\Console;

use Illuminate\Console\Command;
use Webrek\Sat69b\Checker;

class CheckCommand extends Command
{
    protected $signature = 'sat69b:check {rfc : El RFC a consultar}';

    protected $description = 'Check an RFC against the SAT 69-B listing';

    public function handle(Checker $checker): int
    {
        $rfc = (string) $this->argument('rfc');
        $contribuyente = $checker->check($rfc);

        if ($contribuyente === null) {
            $this->components->info("{$rfc} no aparece en el listado 69-B.");

            return self::SUCCESS;
        }

        $linea = "{$contribuyente->rfc} — {$contribuyente->nombre} — {$contribuyente->status->label()}";

        if ($contribuyente->isRisk()) {
            $this->components->error("⚠️  En lista negra: {$linea}");
        } else {
            $this->components->info("Aparece, pero sin riesgo: {$linea}");
        }

        return self::SUCCESS;
    }
}
