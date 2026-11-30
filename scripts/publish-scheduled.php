<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

try {
    $pdo = script_database_connection();
    $pdo->beginTransaction();
    $tables = ['destinations', 'tourist_sites', 'activities', 'heritage', 'news', 'events'];
    $published = [];
    foreach ($tables as $table) {
        // Table names are from this fixed allowlist; content values remain parameterized.
        $stmt = $pdo->prepare(
            "UPDATE `{$table}` SET status = 'published', published_at = scheduled_at, scheduled_at = NULL
             WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= NOW()"
        );
        $stmt->execute();
        $published[$table] = $stmt->rowCount();
    }
    $pdo->commit();
    $total = array_sum($published);
    fwrite(STDOUT, "Publication automatique terminée : {$total} contenu(s).\n");
    foreach ($published as $table => $count) {
        if ($count > 0) fwrite(STDOUT, " - {$table} : {$count}\n");
    }
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Erreur : ' . $error->getMessage() . "\n");
    exit(1);
}
