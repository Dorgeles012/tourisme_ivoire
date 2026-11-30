<?php

declare(strict_types=1);

class CreateContentPlacementsTable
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
            CREATE TABLE IF NOT EXISTS content_placements (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                platform ENUM('web', 'flutter', 'both') NOT NULL DEFAULT 'both',
                page_id INT UNSIGNED NOT NULL,
                section_id INT UNSIGNED NULL,
                content_type VARCHAR(100) NOT NULL,
                content_id INT UNSIGNED NOT NULL,
                position INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_content_placements_page_id (page_id),
                INDEX idx_content_placements_section_id (section_id),
                INDEX idx_content_placements_polymorphic (content_type, content_id),
                INDEX idx_content_placements_platform (platform),
                INDEX idx_content_placements_is_active (is_active),
                CONSTRAINT fk_content_placements_page_id
                    FOREIGN KEY (page_id) REFERENCES pages(id)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_content_placements_section_id
                    FOREIGN KEY (section_id) REFERENCES page_sections(id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS content_placements;');
    }
}
