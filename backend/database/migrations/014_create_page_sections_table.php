<?php

declare(strict_types=1);

class CreatePageSectionsTable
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
            CREATE TABLE IF NOT EXISTS page_sections (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                page_id INT UNSIGNED NOT NULL,
                title VARCHAR(200) NULL,
                subtitle VARCHAR(255) NULL,
                description TEXT NULL,
                type ENUM(
                    'presentation',
                    'destinations',
                    'tourist_sites',
                    'regions',
                    'activities',
                    'heritage',
                    'news',
                    'events',
                    'galleries',
                    'banner',
                    'carousel',
                    'custom'
                ) NOT NULL,
                content_config JSON NULL,
                display_order INT NOT NULL DEFAULT 0,
                items_count INT UNSIGNED NOT NULL DEFAULT 6,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_page_sections_page_id (page_id),
                INDEX idx_page_sections_type (type),
                INDEX idx_page_sections_is_active (is_active),
                INDEX idx_page_sections_display_order (display_order),
                CONSTRAINT fk_page_sections_page_id
                    FOREIGN KEY (page_id) REFERENCES pages(id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS page_sections;');
    }
}
