<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | The React frontend is deployed on a different origin/port from the API
    | in local dev (Vite on :5173, Laravel on :8000), so CORS has to be
    | explicit rather than left at Laravel's defaults. In production, set
    | FRONTEND_URL to the real deployed frontend origin — '*' is intentionally
    | NOT used here since requests carry an Authorization header.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(explode(',', (string) env(
        'CORS_ALLOWED_ORIGINS',
        'http://localhost:5173,http://localhost:3000'
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
