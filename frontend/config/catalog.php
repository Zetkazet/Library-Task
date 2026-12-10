<?php

$apiBase = rtrim(env('CATALOG_API_BASE_URL', 'http://127.0.0.1:8000/api'), '/');

return [

    /*
    |--------------------------------------------------------------------------
    | Catalog API
    |--------------------------------------------------------------------------
    |
    | Base URL where the browser reaches the backend API. Configured through
    | the CATALOG_API_BASE_URL environment variable and injected into the
    | page as window.APP_CONFIG in the layout.
    |
    */

    'api_base_url' => $apiBase,

    // Swagger UI of the backend API (same host, /api/documentation).
    'swagger_url' => $apiBase.'/api/documentation',

];
