<?php

declare(strict_types=1);

class CreateFavoritesTable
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
            CREATE TABLE IF NOT EXISTS favorites (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                content_type VARCHAR(100) NOT NULL,
                content_id INT UNSIGNED NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_favorites_user_content (user_id, content_type, content_id),
                INDEX idx_favorites_user_id (user_id),
                INDEX idx_favorites_polymorphic (content_type, content_id),
                CONSTRAINT fk_favorites_user_id
                    FOREIGN KEY (user_id) REFERENCES users(id)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS favorites;');
    }
}
