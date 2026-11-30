<?php

declare(strict_types=1);

class CreateCategoriesTable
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
            CREATE TABLE IF NOT EXISTS categories (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                slug VARCHAR(191) NOT NULL,
                description TEXT NULL,
                image VARCHAR(255) NULL,
                icon VARCHAR(100) NULL,
                module ENUM('destinations', 'tourist_sites', 'activities', 'heritage', 'news', 'events') NOT NULL,
                parent_id INT UNSIGNED NULL,
                display_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_categories_module_slug (module, slug),
                INDEX idx_categories_module (module),
                INDEX idx_categories_parent_id (parent_id),
                INDEX idx_categories_is_active (is_active),
                INDEX idx_categories_display_order (display_order),
                CONSTRAINT fk_categories_parent_id
                    FOREIGN KEY (parent_id) REFERENCES categories(id)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS categories;');
    }
}
