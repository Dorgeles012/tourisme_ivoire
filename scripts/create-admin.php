<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli' || !function_exists('fgets')) {
    fwrite(STDERR, "Ce script doit être exécuté en ligne de commande.\n");
    exit(2);
}

try {
    $pdo = script_database_connection();
    $pdo->beginTransaction();

    // Lock the role row so two simultaneous setup processes cannot both create the first admin.
    $roleQuery = $pdo->query("SELECT id FROM roles WHERE name = 'super_admin' FOR UPDATE");
    $roleId = $roleQuery->fetchColumn();
    if ($roleId === false) {
        throw new RuntimeException('Rôle super_admin absent. Exécutez d’abord : php scripts/migrate.php seed');
    }

    $count = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id = :role_id');
    $count->execute([':role_id' => $roleId]);
    if ((int) $count->fetchColumn() > 0) {
        throw new RuntimeException('Un super administrateur existe déjà. Aucun compte n’a été créé.');
    }

    fwrite(STDOUT, "Création du premier super administrateur\n");
    $firstName = prompt_required('Prénom : ');
    $lastName = prompt_required('Nom : ');
    do {
        $email = strtolower(prompt_required('Adresse e-mail : '));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            fwrite(STDERR, "Adresse e-mail invalide.\n");
        }
    } while (!filter_var($email, FILTER_VALIDATE_EMAIL));

    do {
        $password = prompt_password('Mot de passe (12 caractères minimum) : ');
        if (strlen($password) < 12) {
            fwrite(STDERR, "Le mot de passe doit contenir au moins 12 caractères.\n");
            continue;
        }
        $confirmation = prompt_password('Confirmer le mot de passe : ');
        if (!hash_equals($password, $confirmation)) {
            fwrite(STDERR, "Les mots de passe ne correspondent pas.\n");
            $password = '';
        }
    } while (strlen($password) < 12);

    $insert = $pdo->prepare(
        'INSERT INTO users (role_id, first_name, last_name, email, password, is_active)
         VALUES (:role_id, :first_name, :last_name, :email, :password, 1)'
    );
    $insert->execute([
        ':role_id' => $roleId,
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':password' => password_hash($password, PASSWORD_BCRYPT),
    ]);

    $pdo->commit();
    fwrite(STDOUT, "Super administrateur créé avec succès pour {$email}.\n");
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Erreur : ' . $error->getMessage() . "\n");
    exit(1);
}
