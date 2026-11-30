<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/env.php';

$rootPath = dirname(__DIR__, 2);
load_env($rootPath . '/.env');

$backendPath = dirname(__DIR__);
$storagePath = $backendPath . '/storage';

return [
    'name' => (string) env('APP_NAME', 'Tourisme Ivoire'),
    'env' => (string) env('APP_ENV', 'production'),
    'debug' => env_bool('APP_DEBUG', false),
    'url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
    'secret' => (string) env('APP_SECRET', ''),
    'timezone' => (string) env('APP_TIMEZONE', 'Africa/Abidjan'),
    'locale' => (string) env('APP_LOCALE', 'fr'),

    'paths' => [
        'root' => $rootPath,
        'backend' => $backendPath,
        'storage' => $storagePath,
        'uploads' => $storagePath . '/uploads',
        'logs' => $storagePath . '/logs',
        'cache' => $storagePath . '/cache',
    ],

    'upload' => [
        'max_size' => env_int('UPLOAD_MAX_SIZE', 10485760),
        'allowed_types' => env_array('UPLOAD_ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'pdf']),
        'image_max_width' => env_int('UPLOAD_IMAGE_MAX_WIDTH', 1920),
        'image_max_height' => env_int('UPLOAD_IMAGE_MAX_HEIGHT', 1080),
        'image_quality' => env_int('UPLOAD_IMAGE_QUALITY', 82),
    ],

    'rate_limit' => [
        'max_requests' => env_int('RATE_LIMIT_MAX', 120),
        'window_seconds' => env_int('RATE_LIMIT_WINDOW', 60),
    ],

    'mail' => [
        'host' => (string) env('MAIL_HOST', ''),
        'port' => env_int('MAIL_PORT', 587),
        'username' => (string) env('MAIL_USERNAME', ''),
        'password' => (string) env('MAIL_PASSWORD', ''),
        'from' => (string) env('MAIL_FROM', 'noreply@tourisme-ivoire.ci'),
    ],
];
