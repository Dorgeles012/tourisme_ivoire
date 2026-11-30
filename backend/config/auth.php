<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/env.php';

load_env(dirname(__DIR__, 2) . '/.env');

return [
    'jwt' => [
        'secret' => (string) env('JWT_SECRET', ''),
        'expiration' => env_int('JWT_EXPIRATION', 3600),
        'refresh_expiration' => env_int('JWT_REFRESH_EXPIRATION', 604800),
        'algorithm' => 'HS256',
        'issuer' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
        'audience' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
        'leeway' => 30,
    ],
    'password' => [
        'algorithm' => PASSWORD_BCRYPT,
        'options' => [
            'cost' => 12,
        ],
    ],
    'roles' => [
        'super_admin',
        'user',
    ],
    'default_role' => 'user',
];
