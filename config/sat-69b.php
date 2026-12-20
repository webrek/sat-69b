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

    'url' => env('SAT_69B_URL', 'https://wu1agsprosta001.blob.core.windows.net/agsc-publicaciones/Datos_abiertos/Documents_AGAFF/Listado_completo_69-B.csv'),

    // A recognized header with no data rows is structurally valid, but should
    // replace a known list only when explicitly allowed by the application.
    'allow_empty' => false,

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | The parsed listing is cached so checks don't download it every time. Run
    | `sat69b:sync` (e.g. daily) to refresh it; `ttl` is the fallback lifetime
    | in seconds. The last validated snapshot remains cached after that time;
    | an expired snapshot triggers a refresh and is never silently served.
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
