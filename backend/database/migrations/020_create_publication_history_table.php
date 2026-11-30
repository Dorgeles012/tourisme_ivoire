<?php

declare(strict_types=1);

class CreatePublicationHistoryTable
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
            CREATE TABLE IF NOT EXISTS publication_history (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                content_type VARCHAR(100) NOT NULL,
                content_id INT UNSIGNED NOT NULL,
                action VARCHAR(50) NOT NULL,
                old_status ENUM('draft', 'pending', 'validated', 'scheduled', 'published', 'unpublished', 'archived') NULL,
                new_status ENUM('draft', 'pending', 'validated', 'scheduled', 'published', 'unpublished', 'archived') NOT NULL,
                user_id INT UNSIGNED NULL,
                notes TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pub_history_polymorphic (content_type, content_id),
                INDEX idx_pub_history_user_id (user_id),
                INDEX idx_pub_history_created_at (created_at),
                CONSTRAINT fk_pub_history_user_id
                    FOREIGN KEY (user_id) REFERENCES users(id)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS publication_history;');
    }
}
