<?php

declare(strict_types=1);

class RoleSeeder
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

    public function run(): void
    {
        $roles = [
            [
                'name' => 'super_admin',
                'description' => 'Administrateur principal avec accès complet à la plateforme et au back-office.',
            ],
            [
                'name' => 'user',
                'description' => 'Utilisateur standard pouvant consulter le contenu et gérer ses favoris.',
            ],
        ];

        $stmt = $this->pdo->prepare(
            'INSERT INTO roles (name, description)
             VALUES (:name, :description)
             ON DUPLICATE KEY UPDATE description = VALUES(description)'
        );

        foreach ($roles as $role) {
            $stmt->execute([
                ':name' => $role['name'],
                ':description' => $role['description'],
            ]);
        }
    }
}
