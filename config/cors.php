<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    /*
    | Must list concrete origins (not *) if supports_credentials is true.
    | Comma-separated in .env: CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
    */
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'CORS_ALLOWED_ORIGINS',
        'http://localhost:5173,http://127.0.0.1:5173'
    ))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    /*
    | Must be true when the browser sends credentialed requests (axios withCredentials / cookies).
    | Cannot use allowed_origins * when this is true — use explicit origins above.
    */
    'supports_credentials' => filter_var(env('CORS_SUPPORTS_CREDENTIALS', true), FILTER_VALIDATE_BOOLEAN),

];
