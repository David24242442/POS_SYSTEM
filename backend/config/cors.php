<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        env('FRONTEND_URL', 'http://localhost:4200'),
        'http://127.0.0.1:4200',
        'http://adom.local',
        'http://www.adom.local',
        'http://signature.local',
        'http://www.signature.local',
        'http://localhost:8088',
        'http://127.0.0.1:8088',
        'http://localhost',
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
