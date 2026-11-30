<?php

declare(strict_types=1);

class CreateDestinationMediaTable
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
            CREATE TABLE IF NOT EXISTS content_media (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                content_type VARCHAR(100) NOT NULL,
                content_id INT UNSIGNED NOT NULL,
                media_id INT UNSIGNED NOT NULL,
                display_order INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_content_media (content_type, content_id, media_id),
                INDEX idx_content_media_polymorphic (content_type, content_id),
                INDEX idx_content_media_media_id (media_id),
                INDEX idx_content_media_display_order (display_order),
                CONSTRAINT fk_content_media_media_id
                    FOREIGN KEY (media_id) REFERENCES media(id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS content_media;');
    }
}
