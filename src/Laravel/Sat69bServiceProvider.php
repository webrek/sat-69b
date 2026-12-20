<?php

namespace Webrek\Sat69b\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;
use Webrek\Sat69b\Checker;
use Webrek\Sat69b\Contracts\Listado;
use Webrek\Sat69b\Contracts\ObservableListado;
use Webrek\Sat69b\Contracts\RefreshableListado;
use Webrek\Sat69b\CsvParser;
use Webrek\Sat69b\Laravel\Console\CheckCommand;
use Webrek\Sat69b\Laravel\Console\SyncCommand;

class Sat69bServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/sat-69b.php', 'sat-69b');

        $this->app->singleton(CsvParser::class);

        $this->app->singleton(RefreshableListado::class, function (Application $app): RefreshableListado {
            $config = $app['config'];

            return new CachedListado(
                $app['cache']->store($config->get('sat-69b.cache.store')),
                $app->make(Http::class),
                $app->make(CsvParser::class),
                (string) $config->get('sat-69b.url'),
                (string) $config->get('sat-69b.cache.key', 'sat-69b.listado'),
                (int) $config->get('sat-69b.cache.ttl', 86400),
                (int) $config->get('sat-69b.http.timeout', 60),
                (bool) $config->get('sat-69b.allow_empty', false),
            );
        });

        $this->app->alias(RefreshableListado::class, Listado::class);
        $this->app->alias(RefreshableListado::class, ObservableListado::class);

        $this->app->singleton(Checker::class, fn (Application $app): Checker => new Checker($app->make(Listado::class)));
        $this->app->singleton('sat69b', fn (Application $app): Checker => $app->make(Checker::class));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/sat-69b.php' => $this->app->configPath('sat-69b.php'),
            ], 'sat-69b-config');

            $this->commands([
                SyncCommand::class,
                CheckCommand::class,
            ]);
        }
    }
}
