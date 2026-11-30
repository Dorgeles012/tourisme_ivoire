<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/env.php';

load_env(dirname(__DIR__, 2) . '/.env');

return [
    'allowed_origins' => env_array('CORS_ALLOWED_ORIGINS', ['http://localhost:3000', 'http://localhost:8080']),
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_headers' => [
        'Content-Type',
        'Authorization',
        'X-Requested-With',
        'X-CSRF-Token',
        'Accept',
        'Origin',
    ],
    'exposed_headers' => [
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
        'X-RateLimit-Reset',
    ],
    'max_age' => 86400,
    'supports_credentials' => true,
];
