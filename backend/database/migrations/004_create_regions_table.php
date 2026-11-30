<?php

declare(strict_types=1);

class CreateRegionsTable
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

    public function up(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS regions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(191) NOT NULL UNIQUE,
                description LONGTEXT NULL,
                short_description VARCHAR(500) NULL,
                image VARCHAR(255) NULL,
                map_coordinates TEXT NULL,
                display_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_regions_is_active (is_active),
                INDEX idx_regions_display_order (display_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS regions;');
    }
}
