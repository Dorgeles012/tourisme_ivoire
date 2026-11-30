<?php
declare(strict_types=1);

class UserController
{
    private UserRepository $repo;

    public function __construct()
    {
        $this->repo = new UserRepository();
    }

    public function index(array $params = []): void
    {
        $page = (int) query_param('page', 1);
        $perPage = min((int) query_param('per_page', 15), 100);
        $filters = array_filter([
            'search' => query_param('search'),
            'is_active' => query_param('is_active'),
        ], fn($v) => $v !== null && $v !== '');
        
        $result = $this->repo->paginate($filters, $page, $perPage);
        // Remove password from results
        $roleRows = Connection::getInstance()->query(
            "SELECT id, name FROM roles WHERE name IN ('super_admin', 'user')"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        $result['data'] = array_map(function ($u) use ($roleRows) {
            $u['role_name'] = $roleRows[$u['role_id']] ?? 'user';
            unset($u['password']);
            return $u;
        }, $result['data']);
        
        paginated_response($result['data'], $result['total'], $result['page'], $result['per_page']);
    }

    /** List the only roles supported by the platform for admin forms. */
    public function roles(array $params = []): void
    {
        $roles = Connection::getInstance()->query(
            "SELECT id, name, description FROM roles WHERE name IN ('super_admin', 'user') ORDER BY id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        success_response($roles);
    }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = $this->repo->findById($id);
        if (!$user) not_found_response('Utilisateur non trouvé.');
        unset($user['password']);
        success_response($user);
    }

    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = UserValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        $errors = [];
        if (empty($data['first_name'])) $errors['first_name'] = 'Prénom requis.';
        if (empty($data['last_name'])) $errors['last_name'] = 'Nom requis.';
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide.';
        if (empty($data['password']) || strlen($data['password']) < 8) $errors['password'] = 'Mot de passe trop court.';
        if (!empty($errors)) validation_error_response($errors);

        if ($this->repo->emailExists($data['email'])) {
            error_response('Email déjà utilisé.', 409);
        }

        $roleId = (int) ($data['role_id'] ?? 2);
        $userId = $this->repo->create([
            'role_id' => $roleId,
            'first_name' => htmlspecialchars(trim($data['first_name']), ENT_QUOTES, 'UTF-8'),
            'last_name' => htmlspecialchars(trim($data['last_name']), ENT_QUOTES, 'UTF-8'),
            'email' => strtolower(trim($data['email'])),
            'password' => password_hash($data['password'], PASSWORD_BCRYPT),
            'phone' => $data['phone'] ?? null,
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);

        $user = $this->repo->findById($userId);
        unset($user['password']);

        $logRepo = new ActivityLogRepository();
        $logRepo->log(App\Middlewares\AuthMiddleware::id() ?? 0, 'create', 'user', $userId);

        success_response($user, 'Utilisateur créé.', 201);
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = $this->repo->findById($id);
        if (!$user) not_found_response('Utilisateur non trouvé.');

        $data = request_body();
        $updateData = [];
        if (isset($data['first_name'])) $updateData['first_name'] = htmlspecialchars(trim($data['first_name']), ENT_QUOTES, 'UTF-8');
        if (isset($data['last_name'])) $updateData['last_name'] = htmlspecialchars(trim($data['last_name']), ENT_QUOTES, 'UTF-8');
        if (isset($data['email'])) {
            if ($this->repo->emailExists($data['email'], $id)) error_response('Email déjà utilisé.', 409);
            $updateData['email'] = strtolower(trim($data['email']));
        }
        if (!empty($data['password'])) $updateData['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        if (isset($data['phone'])) $updateData['phone'] = $data['phone'];
        if (isset($data['role_id'])) {
            // Protect last super_admin
            if ($user['role_name'] === 'super_admin' && (int) $data['role_id'] !== (int) $user['role_id']) {
                if ($this->lockSuperAdmins() <= 1) {
                    error_response('Impossible de modifier le rôle du dernier super administrateur.', 403);
                }
            }
            $updateData['role_id'] = (int) $data['role_id'];
        }
        if (isset($data['is_active'])) {
            if (($user['role_name'] ?? '') === 'super_admin' && !(int) $data['is_active'] && $this->lockSuperAdmins() <= 1) error_response('Cannot deactivate the last super administrator.', 403);
            $updateData['is_active'] = (int) $data['is_active'];
        }

        if (!empty($updateData)) {
            $this->repo->update($id, $updateData);
        }

        if (Connection::getInstance()->inTransaction()) Connection::getInstance()->commit();
        $updated = $this->repo->findById($id);
        unset($updated['password']);
        success_response($updated, 'Utilisateur mis à jour.');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = $this->repo->findById($id);
        if (!$user) not_found_response('Utilisateur non trouvé.');

        // Protect last super_admin
        if (($user['role_name'] ?? '') === 'super_admin' && $this->lockSuperAdmins() <= 1) {
            error_response('Impossible de supprimer le dernier super administrateur.', 403);
        }

        $this->repo->delete($id);
        if (Connection::getInstance()->inTransaction()) Connection::getInstance()->commit();
        $logRepo = new ActivityLogRepository();
        $logRepo->log(App\Middlewares\AuthMiddleware::id() ?? 0, 'delete', 'user', $id);
        success_response(null, 'Utilisateur supprimé.');
    }

    /** Lock current super-admin rows to serialize last-admin changes. */
    private function lockSuperAdmins(): int
    {
        $pdo = Connection::getInstance();
        if (!$pdo->inTransaction()) $pdo->beginTransaction();
        $rows = $pdo->query("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'super_admin' FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
        return count($rows);
    }

    public function profile(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $user = $this->repo->findById($userId);
        unset($user['password']);
        success_response($user);
    }

    public function updateProfile(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $data = request_body();
        $updateData = [];
        if (isset($data['first_name'])) $updateData['first_name'] = htmlspecialchars(trim($data['first_name']), ENT_QUOTES, 'UTF-8');
        if (isset($data['last_name'])) $updateData['last_name'] = htmlspecialchars(trim($data['last_name']), ENT_QUOTES, 'UTF-8');
        if (isset($data['phone'])) $updateData['phone'] = $data['phone'];

        if (!empty($updateData)) {
            $this->repo->update($userId, $updateData);
        }

        $user = $this->repo->findById($userId);
        unset($user['password']);
        success_response($user, 'Profil mis à jour.');
    }

    public function changePassword(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $data = request_body();

        if (empty($data['current_password']) || empty($data['new_password'])) {
            error_response('Mot de passe actuel et nouveau requis.', 400);
        }

        $user = $this->repo->findById($userId);
        if (!password_verify($data['current_password'], $user['password'])) {
            error_response('Mot de passe actuel incorrect.', 400);
        }

        $this->repo->update($userId, ['password' => password_hash($data['new_password'], PASSWORD_BCRYPT)]);
        success_response(null, 'Mot de passe modifié.');
    }

    public function toggleActive(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = $this->repo->findById($id);
        if (!$user) not_found_response();

        if (($user['role_name'] ?? '') === 'super_admin' && $this->lockSuperAdmins() <= 1) {
            error_response('Impossible de désactiver le dernier super administrateur.', 403);
        }

        $newStatus = ($user['is_active'] ?? 1) ? 0 : 1;
        $this->repo->update($id, ['is_active' => $newStatus]);
        if (Connection::getInstance()->inTransaction()) Connection::getInstance()->commit();
        success_response(['is_active' => $newStatus], 'Statut modifié.');
    }
}
