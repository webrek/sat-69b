<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Source URL
    |--------------------------------------------------------------------------
    |
    | The SAT's "Listado Completo 69-B" CSV. Override if the SAT moves it or if
    | you mirror the file yourself.
    |
    */

    'url' => env('SAT_69B_URL', 'http://omawww.sat.gob.mx/cifras_sat/Documents/Listado_Completo_69-B.csv'),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | The parsed listing is cached so checks don't download it every time. Run
    | `sat69b:sync` (e.g. daily) to refresh it; `ttl` is the fallback lifetime
    | in seconds.
    |
    */

    'cache' => [
        'store' => env('SAT_69B_CACHE_STORE'),
        'key' => 'sat-69b.listado',
        'ttl' => 86400,
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP
    |--------------------------------------------------------------------------
    */

    'http' => [
        'timeout' => 60,
    ],

];
