<?php

declare(strict_types=1);

require_once __DIR__ . '/RoleSeeder.php';
require_once __DIR__ . '/SettingsSeeder.php';

class DatabaseSeeder
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
            return;
        }

        if (!class_exists('Connection')) {
            require_once __DIR__ . '/../Connection.php';
        }

        $this->pdo = Connection::getInstance();
    }

    public function run(): void
    {
        (new RoleSeeder($this->pdo))->run();
        (new SettingsSeeder($this->pdo))->run();
    }
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $seeder = new DatabaseSeeder();
    $seeder->run();
    echo "Database seeding completed.\n";
}
