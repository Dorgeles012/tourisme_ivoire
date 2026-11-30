<?php

declare(strict_types=1);

class CreateTouristSitesTable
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
            CREATE TABLE IF NOT EXISTS tourist_sites (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(200) NOT NULL,
                slug VARCHAR(191) NOT NULL UNIQUE,
                short_description VARCHAR(500) NULL,
                description LONGTEXT NULL,
                region_id INT UNSIGNED NOT NULL,
                site_type VARCHAR(100) NULL,
                image VARCHAR(255) NULL,
                gallery_id INT UNSIGNED NULL,
                latitude DECIMAL(10, 8) NULL,
                longitude DECIMAL(11, 8) NULL,
                address VARCHAR(255) NULL,
                practical_info TEXT NULL,
                accessibility_info TEXT NULL,
                schedule TEXT NULL,
                pricing VARCHAR(255) NULL,
                status ENUM('draft', 'pending', 'validated', 'scheduled', 'published', 'unpublished', 'archived') NOT NULL DEFAULT 'draft',
                published_at TIMESTAMP NULL DEFAULT NULL,
                scheduled_at TIMESTAMP NULL DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_tourist_sites_region_id (region_id),
                INDEX idx_tourist_sites_gallery_id (gallery_id),
                INDEX idx_tourist_sites_status (status),
                INDEX idx_tourist_sites_published_at (published_at),
                INDEX idx_tourist_sites_scheduled_at (scheduled_at),
                CONSTRAINT fk_tourist_sites_region_id
                    FOREIGN KEY (region_id) REFERENCES regions(id)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS tourist_sites;');
    }
}
