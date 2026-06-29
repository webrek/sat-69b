<?php

namespace Webrek\Sat69b\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Webrek\Sat69b\Laravel\Sat69bServiceProvider;

/**
 * Base for the Laravel-bridge tests. The pure-core tests under tests/Unit
 * extend PHPUnit's TestCase directly.
 */
abstract class TestCase extends Orchestra
{
    protected const URL = 'https://sat.test/Listado_Completo_69-B.csv';

    protected function getPackageProviders($app): array
    {
        return [Sat69bServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('sat-69b.url', self::URL);
    }

    protected function sampleCsv(): string
    {
        return implode("\n", [
            'Listado de contribuyentes 69-B del CFF',
            '',
            'No.,RFC,Nombre del Contribuyente,Situación del contribuyente,Oficio',
            '1,AAA010101AA1,FANTASMA SA DE CV,Definitivo,Oficio 1',
            '2,BBB020202BB2,PRESUNTA SA,Presunto,Oficio 2',
            '3,CCC030303CC3,LIMPIA SA,Desvirtuado,Oficio 3',
        ]);
    }
}
