<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Asset route
    |--------------------------------------------------------------------------
    |
    | @ryrStyles and @ryrScripts point at a package route that serves the files
    | of dist/ with a content hash and immutable caching, like Livewire and
    | Flux serve their own assets. No Node and no publishing in the app.
    |
    | prefix:     the URL prefix, /ryr-ui/ryr.css?id=<hash> by default.
    | middleware: middleware for that route. Empty by default: the assets
    |             need no session or cookies.
    | asset_url:  optional absolute origin (a CDN in front of the app). Empty
    |             means a relative URL on the app's own host.
    |
    */

    'route' => [
        'prefix' => env('RYR_UI_ROUTE_PREFIX', 'ryr-ui'),
        'middleware' => [],
    ],

    'asset_url' => env('RYR_UI_ASSET_URL'),

];
