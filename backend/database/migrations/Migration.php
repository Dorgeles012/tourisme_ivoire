<?php

declare(strict_types=1);

class Migration
{
    private PDO $pdo;
    private string $migrationsDir;

    public function __construct(?PDO $pdo = null, ?string $migrationsDir = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } else {
            if (!class_exists('Connection')) {
                require_once __DIR__ . '/../Connection.php';
            }
            $this->pdo = Connection::getInstance();
        }

        $this->migrationsDir = $migrationsDir ?? __DIR__;
    }

    /**
     * Ensure the migrations tracking table exists.
     */
    public function ensureMigrationsTable(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL UNIQUE,
                batch INT UNSIGNED NOT NULL DEFAULT 1,
                executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $this->pdo->exec($sql);
    }

    /**
     * Run all pending migrations in filename order.
     *
     * @return array<int, string> List of executed migration filenames
     */
    public function run(): array
    {
        $this->ensureMigrationsTable();

        $files = $this->getMigrationFiles();
        $executed = $this->getExecutedMigrations();
        $pending = array_values(array_diff($files, $executed));

        if ($pending === []) {
            return [];
        }

        $batch = $this->getNextBatchNumber();
        $ran = [];

        $insertStmt = $this->pdo->prepare(
            'INSERT INTO migrations (migration, batch) VALUES (:migration, :batch)'
        );

        foreach ($pending as $filename) {
            $instance = $this->instantiateMigration($filename);
            $instance->up();

            $insertStmt->execute([
                ':migration' => $filename,
                ':batch' => $batch,
            ]);

            $ran[] = $filename;
        }

        return $ran;
    }

    /**
     * Roll back the last batch (or a given number of migrations) in reverse order.
     *
     * @return array<int, string> List of rolled-back migration filenames
     */
    public function rollback(?int $steps = null): array
    {
        $this->ensureMigrationsTable();

        if ($steps !== null) {
            if ($steps <= 0) {
                return [];
            }

            $stmt = $this->pdo->prepare(
                'SELECT migration FROM migrations ORDER BY id DESC LIMIT :limit'
            );
            $stmt->bindValue(':limit', $steps, PDO::PARAM_INT);
            $stmt->execute();
            $targets = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $lastBatch = (int) $this->pdo->query(
                'SELECT COALESCE(MAX(batch), 0) FROM migrations'
            )->fetchColumn();

            if ($lastBatch === 0) {
                return [];
            }

            $stmt = $this->pdo->prepare(
                'SELECT migration FROM migrations WHERE batch = :batch ORDER BY id DESC'
            );
            $stmt->execute([':batch' => $lastBatch]);
            $targets = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        return $this->rollbackList($targets);
    }

    /**
     * Roll back all executed migrations in reverse order.
     *
     * @return array<int, string>
     */
    public function reset(): array
    {
        $this->ensureMigrationsTable();

        $targets = $this->pdo
            ->query('SELECT migration FROM migrations ORDER BY id DESC')
            ->fetchAll(PDO::FETCH_COLUMN);

        return $this->rollbackList($targets);
    }

    /**
     * Reset and re-run all migrations.
     *
     * @return array{rolled_back: array<int, string>, migrated: array<int, string>}
     */
    public function fresh(): array
    {
        return [
            'rolled_back' => $this->reset(),
            'migrated' => $this->run(),
        ];
    }

    /**
     * Return migration status for all files in the migrations directory.
     *
     * @return array<int, array{migration: string, ran: bool, batch: ?int, executed_at: ?string}>
     */
    public function status(): array
    {
        $this->ensureMigrationsTable();

        $rows = $this->pdo
            ->query('SELECT migration, batch, executed_at FROM migrations ORDER BY id ASC')
            ->fetchAll(PDO::FETCH_ASSOC);

        $byName = [];
        foreach ($rows as $row) {
            $byName[$row['migration']] = $row;
        }

        $result = [];
        foreach ($this->getMigrationFiles() as $filename) {
            $record = $byName[$filename] ?? null;
            $result[] = [
                'migration' => $filename,
                'ran' => $record !== null,
                'batch' => $record !== null ? (int) $record['batch'] : null,
                'executed_at' => $record['executed_at'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * @param array<int, string> $targets
     * @return array<int, string>
     */
    private function rollbackList(array $targets): array
    {
        $rolledBack = [];
        $deleteStmt = $this->pdo->prepare(
            'DELETE FROM migrations WHERE migration = :migration'
        );

        foreach ($targets as $filename) {
            $instance = $this->instantiateMigration($filename);
            $instance->down();

            $deleteStmt->execute([':migration' => $filename]);
            $rolledBack[] = $filename;
        }

        return $rolledBack;
    }

    /**
     * @return array<int, string>
     */
    private function getMigrationFiles(): array
    {
        $entries = scandir($this->migrationsDir);
        if ($entries === false) {
            throw new RuntimeException("Unable to scan migrations directory: {$this->migrationsDir}");
        }

        $files = array_values(array_filter($entries, static function (string $entry): bool {
            return preg_match('/^\d+_.+\.php$/', $entry) === 1;
        }));

        sort($files, SORT_STRING);

        return $files;
    }

    /**
     * @return array<int, string>
     */
    private function getExecutedMigrations(): array
    {
        return $this->pdo
            ->query('SELECT migration FROM migrations ORDER BY id ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    private function getNextBatchNumber(): int
    {
        $maxBatch = (int) $this->pdo->query(
            'SELECT COALESCE(MAX(batch), 0) FROM migrations'
        )->fetchColumn();

        return $maxBatch + 1;
    }

    private function instantiateMigration(string $filename): object
    {
        $path = rtrim($this->migrationsDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path)) {
            throw new RuntimeException("Migration file not found: {$path}");
        }

        $expectedClass = $this->filenameToClassName($filename);
        if (!class_exists($expectedClass, false)) {
            $before = get_declared_classes();
            require_once $path;
            $after = get_declared_classes();

            if (!class_exists($expectedClass, false)) {
                $newClasses = array_values(array_diff($after, $before));
                if ($newClasses === []) {
                    throw new RuntimeException("No migration class found in {$filename}");
                }
                $expectedClass = end($newClasses);
            }
        }

        return new $expectedClass($this->pdo);
    }

    private function filenameToClassName(string $filename): string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $withoutPrefix = preg_replace('/^\d+_/', '', $base) ?? $base;
        $parts = explode('_', $withoutPrefix);

        return implode('', array_map('ucfirst', $parts));
    }
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $command = $argv[1] ?? 'migrate';
    $runner = new Migration();

    switch ($command) {
        case 'migrate':
        case 'up':
            $ran = $runner->run();
            echo $ran === []
                ? "Nothing to migrate.\n"
                : "Migrated:\n - " . implode("\n - ", $ran) . "\n";
            break;
        case 'rollback':
            $steps = isset($argv[2]) ? (int) $argv[2] : null;
            $rolled = $runner->rollback($steps);
            echo $rolled === []
                ? "Nothing to rollback.\n"
                : "Rolled back:\n - " . implode("\n - ", $rolled) . "\n";
            break;
        case 'reset':
            $rolled = $runner->reset();
            echo $rolled === []
                ? "Nothing to reset.\n"
                : "Reset:\n - " . implode("\n - ", $rolled) . "\n";
            break;
        case 'fresh':
            $res = $runner->fresh();
            echo "Fresh migration complete (" . count($res['migrated']) . " migrations applied).\n";
            break;
        case 'status':
            foreach ($runner->status() as $item) {
                $state = $item['ran'] ? "Ran (batch {$item['batch']})" : 'Pending';
                echo sprintf("%-45s %s\n", $item['migration'], $state);
            }
            break;
        default:
            fwrite(STDERR, "Unknown command: {$command}. Use migrate|rollback|reset|fresh|status.\n");
            exit(1);
    }
}
