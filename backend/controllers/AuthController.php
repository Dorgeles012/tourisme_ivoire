<?php
declare(strict_types=1);

class AuthController
{
    private UserRepository $userRepo;

    public function __construct()
    {
        $this->userRepo = new UserRepository();
    }

    public function register(array $params = []): void
    {
        $data = request_body();
        $errors = [];

        if (empty($data['first_name'])) $errors['first_name'] = 'Le prénom est requis.';
        if (empty($data['last_name'])) $errors['last_name'] = 'Le nom est requis.';
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide.';
        if (empty($data['password']) || strlen($data['password']) < 8) $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        if (($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';

        if (!empty($errors)) validation_error_response($errors);

        if ($this->userRepo->emailExists($data['email'])) {
            error_response('Cet email est déjà utilisé.', 409);
        }

        // Get user role ID
        $db = Connection::getInstance();
        $roleStmt = $db->prepare("SELECT id FROM roles WHERE name = 'user' LIMIT 1");
        $roleStmt->execute();
        $role = $roleStmt->fetch(PDO::FETCH_ASSOC);
        if (!$role) error_response('Rôle utilisateur introuvable.', 500);

        $userId = $this->userRepo->create([
            'role_id' => $role['id'],
            'first_name' => htmlspecialchars(trim($data['first_name']), ENT_QUOTES, 'UTF-8'),
            'last_name' => htmlspecialchars(trim($data['last_name']), ENT_QUOTES, 'UTF-8'),
            'email' => strtolower(trim($data['email'])),
            'password' => password_hash($data['password'], PASSWORD_BCRYPT),
            'is_active' => 1,
        ]);

        $user = $this->userRepo->findById($userId);
        unset($user['password']);

        $config = require __DIR__ . '/../config/auth.php';
        $token = jwt_encode([
            'sub' => $userId,
            'type' => 'access',
            'role' => 'user',
        ], $config['jwt']['expiration'] ?? 3600);

        success_response([
            'token' => $token,
            'user' => $user,
        ], 'Inscription réussie.', 201);
    }

    public function login(array $params = []): void
    {
        $data = request_body();
        if (empty($data['email']) || empty($data['password'])) {
            error_response('Email et mot de passe requis.', 400);
        }

        $user = $this->userRepo->findByEmail(strtolower(trim($data['email'])));
        if (!$user || !password_verify($data['password'], $user['password'])) {
            error_response('Identifiants incorrects.', 401);
        }

        if (!($user['is_active'] ?? true)) {
            error_response('Votre compte est désactivé.', 403);
        }

        $this->userRepo->updateLastLogin((int) $user['id']);

        $config = require __DIR__ . '/../config/auth.php';
        $token = jwt_encode([
            'sub' => $user['id'],
            'type' => 'access',
            'role' => $user['role_name'] ?? 'user',
        ], $config['jwt']['expiration'] ?? 3600);

        $refreshToken = jwt_encode([
            'sub' => $user['id'],
            'type' => 'refresh',
        ], $config['jwt']['refresh_expiration'] ?? 604800);

        unset($user['password']);

        // Log activity
        $logRepo = new ActivityLogRepository();
        $logRepo->log((int) $user['id'], 'login', 'user', (int) $user['id']);

        success_response([
            'token' => $token,
            'refresh_token' => $refreshToken,
            'user' => $user,
        ], 'Connexion réussie.');
    }

    public function logout(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        if ($userId) {
            $logRepo = new ActivityLogRepository();
            $logRepo->log($userId, 'logout', 'user', $userId);
        }
        success_response(null, 'Déconnexion réussie.');
    }

    public function refreshToken(array $params = []): void
    {
        $data = request_body();
        if (empty($data['refresh_token'])) {
            error_response('Token de rafraîchissement requis.', 400);
        }

        try {
            $payload = jwt_decode($data['refresh_token']);
        } catch (Exception $e) {
            error_response('Token de rafraîchissement invalide.', 401);
        }

        if (($payload['type'] ?? '') !== 'refresh') {
            error_response('Type de token invalide.', 401);
        }

        $userId = (int) ($payload['sub'] ?? 0);
        $user = $this->userRepo->findById($userId);
        if (!$user) error_response('Utilisateur introuvable.', 404);

        $config = require __DIR__ . '/../config/auth.php';
        $newToken = jwt_encode([
            'sub' => $userId,
            'type' => 'access',
            'role' => $user['role_name'] ?? 'user',
        ], $config['jwt']['expiration'] ?? 3600);

        success_response(['token' => $newToken], 'Token rafraîchi.');
    }

    public function forgotPassword(array $params = []): void
    {
        $data = request_body();
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) error_response('Invalid email address.', 422);
        $user = (new UserRepository())->findByEmail(strtolower(trim((string) $data['email'])));
        if ($user && (int) ($user['is_active'] ?? 1) === 1) {
            $pdo = Connection::getInstance();
            $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([(int) $user['id']]);
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                ->execute([(int) $user['id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + 3600)]);
            $clientUrl = rtrim((string) env('CLIENT_URL', ''), '/');
            $url = $clientUrl . '/reinitialiser-mot-de-passe?token=' . rawurlencode($token);
            $body = "Hello " . ($user['first_name'] ?? '') . ",\n\nReset your password with this link (valid for one hour):\n" . $url . "\n";
            $from = (string) env('MAIL_FROM', 'no-reply@tourisme-ivoire.local');
            if (!@mail((string) $user['email'], 'Password reset', $body, "From: {$from}\r\nContent-Type: text/plain; charset=UTF-8")) {
                log_message('error', 'Password reset email could not be delivered', ['user_id' => (int) $user['id']]);
            }
        }
        success_response(null, 'If this email exists, a password reset link has been sent.');
    }

    public function resetPassword(array $params = []): void
    {
        $data = request_body();
        if (empty($data['token']) || empty($data['password']) || strlen((string) $data['password']) < 12) error_response('Token and a password of at least 12 characters are required.', 422);
        $pdo = Connection::getInstance();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > NOW() LIMIT 1 FOR UPDATE');
        $stmt->execute([hash('sha256', (string) $data['token'])]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$reset) { $pdo->rollBack(); error_response('This reset link is invalid or expired.', 400); }
        try {
            (new UserRepository())->update((int) $reset['user_id'], ['password' => password_hash((string) $data['password'], PASSWORD_BCRYPT)]);
            $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?')->execute([(int) $reset['user_id']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        success_response(null, 'Password reset successfully.');
    }
}
