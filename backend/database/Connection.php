<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

final class Connection
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new RuntimeException('Cannot unserialize singleton Connection.');
    }

    /**
     * Get the shared PDO connection instance.
     */
    public static function getInstance(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $config = require dirname(__DIR__) . '/config/database.php';

        try {
            self::$instance = new PDO(
                $config['dsn'],
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            if (function_exists('log_message')) {
                log_message('error', 'Database connection failed', ['error' => $e->getMessage()]);
            }
            throw new RuntimeException('Database connection failed.', 500, $e);
        }

        return self::$instance;
    }

    /**
     * Execute a prepared statement and return the PDOStatement.
     *
     * @param array<int|string, mixed> $params
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    /**
     * Fetch a single row using a prepared statement.
     *
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Fetch all matching rows using a prepared statement.
     *
     * @param array<int|string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Execute an INSERT prepared statement and return the last inserted ID.
     *
     * @param array<int|string, mixed> $params
     */
    public static function insert(string $sql, array $params = []): int
    {
        self::query($sql, $params);

        return (int) self::getInstance()->lastInsertId();
    }

    /**
     * Execute an UPDATE or DELETE prepared statement and return affected row count.
     *
     * @param array<int|string, mixed> $params
     */
    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    public static function beginTransaction(): bool
    {
        return self::getInstance()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::getInstance()->commit();
    }

    public static function rollBack(): bool
    {
        $pdo = self::getInstance();
        return $pdo->inTransaction() ? $pdo->rollBack() : false;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}

// The existing repositories and controllers use the legacy global class name.
// Keep that name as an alias while the application is migrated to namespaces.
if (!class_exists('Connection', false)) {
    class_alias(Connection::class, 'Connection');
}
