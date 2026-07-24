<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_unique(array_filter([
        env('FRONTEND_URL', 'http://localhost:4200'),
        env('FRONTEND_PREVIEW_URL'),
        'http://localhost:4200',
        'https://fundacionabrazorosa.org',
        'https://www.fundacionabrazorosa.org',
        'https://fundacion-abrazo-rosa.netlify.app',
    ]))),
    'allowed_origins_patterns' => [
        '#^https://[a-z0-9-]+--fundacion-abrazo-rosa\.netlify\.app$#',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 3600,
    'supports_credentials' => false,
];
