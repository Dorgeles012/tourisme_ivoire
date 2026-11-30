<?php

declare(strict_types=1);

class CreateCarouselSlidesTable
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
            CREATE TABLE IF NOT EXISTS carousel_slides (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                carousel_id INT UNSIGNED NOT NULL,
                title VARCHAR(200) NULL,
                subtitle VARCHAR(255) NULL,
                description TEXT NULL,
                image VARCHAR(255) NOT NULL,
                button_text VARCHAR(100) NULL,
                button_link VARCHAR(500) NULL,
                display_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                start_date DATETIME NULL DEFAULT NULL,
                end_date DATETIME NULL DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_carousel_slides_carousel_id (carousel_id),
                INDEX idx_carousel_slides_is_active (is_active),
                INDEX idx_carousel_slides_display_order (display_order),
                INDEX idx_carousel_slides_dates (start_date, end_date),
                CONSTRAINT fk_carousel_slides_carousel_id
                    FOREIGN KEY (carousel_id) REFERENCES carousels(id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS carousel_slides;');
    }
}
