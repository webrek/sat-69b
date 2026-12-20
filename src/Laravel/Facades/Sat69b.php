<?php

namespace Webrek\Sat69b\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Webrek\Sat69b\Checker;

/**
 * @method static \Webrek\Sat69b\Contribuyente|null check(string $rfc)
 * @method static bool isListed(string $rfc)
 * @method static bool isBlacklisted(string $rfc)
 * @method static \Webrek\Sat69b\Contracts\Listado listado()
 * @method static \Webrek\Sat69b\SyncStatus|null syncStatus()
 *
 * @see Checker
 */
class Sat69b extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'sat69b';
    }
}
