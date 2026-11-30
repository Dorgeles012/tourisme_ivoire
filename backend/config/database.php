<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/env.php';

load_env(dirname(__DIR__, 2) . '/.env');

$host = (string) env('DB_HOST', '127.0.0.1');
$port = env_int('DB_PORT', 3306);
$database = (string) env('DB_DATABASE', 'tourisme_ivoire');
$username = (string) env('DB_USERNAME', 'root');
$password = (string) env('DB_PASSWORD', '');
$charset = (string) env('DB_CHARSET', 'utf8mb4');
$collation = (string) env('DB_COLLATION', 'utf8mb4_unicode_ci');

return [
    'driver' => 'mysql',
    'host' => $host,
    'port' => $port,
    'database' => $database,
    'username' => $username,
    'password' => $password,
    'charset' => $charset,
    'collation' => $collation,
    'dsn' => sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset),
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ],
];
