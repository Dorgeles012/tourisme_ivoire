<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once dirname(__DIR__) . '/backend/database/migrations/Migration.php';
require_once dirname(__DIR__) . '/backend/database/seeders/DatabaseSeeder.php';

try {
    $pdo = script_database_connection();
    $runner = new Migration($pdo);
    $command = $argv[1] ?? 'migrate';

    switch ($command) {
        case 'migrate':
        case 'up':
            $items = $runner->run();
            fwrite(STDOUT, $items === [] ? "Aucune migration en attente.\n" : "Migrations exécutées :\n - " . implode("\n - ", $items) . "\n");
            break;
        case 'status':
            foreach ($runner->status() as $item) {
                fwrite(STDOUT, sprintf("%-48s %s\n", $item['migration'], $item['ran'] ? "Exécutée (lot {$item['batch']})" : 'En attente'));
            }
            break;
        case 'rollback':
            $steps = isset($argv[2]) ? filter_var($argv[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
            if (isset($argv[2]) && $steps === false) {
                throw new InvalidArgumentException('Le nombre de migrations à annuler doit être un entier positif.');
            }
            $items = $runner->rollback($steps === false ? null : $steps);
            fwrite(STDOUT, $items === [] ? "Aucune migration à annuler.\n" : "Migrations annulées :\n - " . implode("\n - ", $items) . "\n");
            break;
        case 'seed':
            (new DatabaseSeeder($pdo))->run();
            fwrite(STDOUT, "Données de base insérées ou vérifiées.\n");
            break;
        default:
            fwrite(STDERR, "Commande inconnue. Utilisez migrate, status, rollback [nombre] ou seed.\n");
            exit(2);
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Erreur : ' . $error->getMessage() . "\n");
    exit(1);
}
