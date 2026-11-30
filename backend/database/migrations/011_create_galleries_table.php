<?php

declare(strict_types=1);

class CreateGalleriesTable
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
            CREATE TABLE IF NOT EXISTS galleries (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(200) NOT NULL,
                slug VARCHAR(191) NOT NULL UNIQUE,
                description TEXT NULL,
                cover_image VARCHAR(255) NULL,
                type ENUM('photo', 'video', 'mixed') NOT NULL DEFAULT 'photo',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_galleries_type (type),
                INDEX idx_galleries_is_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);

        $this->addGalleryForeignKey('destinations', 'fk_destinations_gallery_id');
        $this->addGalleryForeignKey('tourist_sites', 'fk_tourist_sites_gallery_id');
    }

    public function down(): void
    {
        $this->dropGalleryForeignKey('tourist_sites', 'fk_tourist_sites_gallery_id');
        $this->dropGalleryForeignKey('destinations', 'fk_destinations_gallery_id');
        $this->pdo->exec('DROP TABLE IF EXISTS galleries;');
    }

    private function addGalleryForeignKey(string $table, string $constraint): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table AND CONSTRAINT_NAME = :constraint'
        );
        $stmt->execute([':table' => $table, ':constraint' => $constraint]);

        if ((int) $stmt->fetchColumn() === 0) {
            $this->pdo->exec(
                "ALTER TABLE {$table}
                 ADD CONSTRAINT {$constraint}
                 FOREIGN KEY (gallery_id) REFERENCES galleries(id)
                 ON DELETE SET NULL ON UPDATE CASCADE;"
            );
        }
    }

    private function dropGalleryForeignKey(string $table, string $constraint): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table AND CONSTRAINT_NAME = :constraint'
        );
        $stmt->execute([':table' => $table, ':constraint' => $constraint]);

        if ((int) $stmt->fetchColumn() > 0) {
            $this->pdo->exec("ALTER TABLE {$table} DROP FOREIGN KEY {$constraint};");
        }
    }
}
