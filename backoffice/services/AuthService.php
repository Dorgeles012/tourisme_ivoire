<?php

declare(strict_types=1);

/**
 * Tourisme Ivoire - Back Office Authentication Service
 *
 * Manages administrator login, logout, session lifecycle, JWT refresh,
 * and strict super_admin role enforcement.
 */
class AuthService
{
    private ApiService $api;
    private string $requiredRole;
    private int $refreshThreshold;
    private int $idleTimeout;
    private ?string $lastError = null;

    public function __construct(ApiService $api)
    {
        if (function_exists('init_admin_session')) {
            init_admin_session();
        } elseif (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $this->api = $api;
        $this->requiredRole = function_exists('bo_config')
            ? (string) bo_config('auth.required_role', 'super_admin')
            : 'super_admin';
        $this->refreshThreshold = function_exists('bo_config')
            ? (int) bo_config('auth.token_refresh_threshold', 300)
            : 300;
        $this->idleTimeout = function_exists('bo_config')
            ? (int) bo_config('session.idle_timeout', 3600)
            : 3600;

        // Wire automatic token refresh into ApiService
        $this->api->setRefreshCallback(function (): ?string {
            $res = $this->refreshToken();
            return !empty($res['success']) ? $this->getAccessToken() : null;
        });

        $currentToken = $this->getAccessToken();
        if ($currentToken !== null) {
            $this->api->setToken($currentToken);
        }
    }

    /**
     * Authenticate an administrator via the backend API.
     * Strictly allows ONLY users with role === 'super_admin'.
     *
     * @return array{success: bool, message: string, user?: array<string, mixed>, errors?: array<string, mixed>, status?: int}
     */
    public function login(string $email, string $password, bool $remember = false): array
    {
        $this->lastError = null;
        $email = trim($email);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->lastError = 'Veuillez saisir une adresse e-mail valide.';
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->lastError,
                'errors' => ['email' => [$this->lastError]],
            ];
        }

        if ($password === '') {
            $this->lastError = 'Veuillez saisir votre mot de passe.';
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->lastError,
                'errors' => ['password' => [$this->lastError]],
            ];
        }

        $response = $this->api->post('/auth/login', [
            'email' => $email,
            'password' => $password,
            'remember' => $remember,
        ]);

        if (empty($response['success'])) {
            $status = (int) ($response['status'] ?? 401);
            $message = (string) ($response['message'] ?? 'Identifiants invalides.');
            if ($status === 401) {
                $message = 'Adresse e-mail ou mot de passe incorrect.';
            }

            $this->lastError = $message;
            return [
                'success' => false,
                'status' => $status,
                'message' => $message,
                'errors' => (array) ($response['errors'] ?? []),
            ];
        }

        $payload = is_array($response['data'] ?? null) ? $response['data'] : [];
        $accessToken = (string) ($payload['access_token'] ?? $payload['token'] ?? '');
        $refreshToken = (string) ($payload['refresh_token'] ?? '');
        $expiresIn = (int) ($payload['expires_in'] ?? (function_exists('bo_config') ? bo_config('session.lifetime', 3600) : 3600));
        $user = is_array($payload['user'] ?? null) ? $payload['user'] : [];

        // If user object wasn't embedded in login response, fetch it from /auth/me
        if ($user === [] && $accessToken !== '') {
            $this->api->setToken($accessToken);
            $meResponse = $this->api->get('/auth/me');
            if (!empty($meResponse['success']) && is_array($meResponse['data'] ?? null)) {
                $user = isset($meResponse['data']['user']) && is_array($meResponse['data']['user'])
                    ? $meResponse['data']['user']
                    : $meResponse['data'];
            }
        }

        if ($accessToken === '' || $user === []) {
            $this->lastError = 'Réponse d\'authentification incomplète reçue de l\'API.';
            return [
                'success' => false,
                'status' => 502,
                'message' => $this->lastError,
            ];
        }

        // CRITICAL SECURITY CHECK: Only super_admin may enter the Back Office
        $role = (string) ($user['role'] ?? '');
        if ($role !== $this->requiredRole) {
            // Revoke the issued token best-effort
            $this->api->setToken($accessToken);
            $this->api->post('/auth/logout');
            $this->api->setToken(null);

            $this->lastError = 'Accès refusé : seul un Super Administrateur peut accéder au Back Office.';
            return [
                'success' => false,
                'status' => 403,
                'message' => $this->lastError,
            ];
        }

        // Prevent session fixation
        session_regenerate_id(true);

        $now = time();
        $_SESSION['auth'] = [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at' => $now + max(60, $expiresIn),
            'remember' => $remember,
            'logged_in_at' => $now,
            'last_activity' => $now,
            'user' => $this->sanitizeUser($user),
        ];

        $this->api->setToken($accessToken);

        // Extend cookie lifetime if Remember Me is checked
        if ($remember) {
            $rememberLifetime = function_exists('bo_config')
                ? (int) bo_config('session.remember_lifetime', 604800)
                : 604800;
            $params = session_get_cookie_params();
            setcookie(session_name(), session_id(), [
                'expires' => $now + $rememberLifetime,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }

        return [
            'success' => true,
            'status' => 200,
            'message' => 'Connexion réussie. Bienvenue dans Tourisme Ivoire Admin.',
            'user' => $_SESSION['auth']['user'],
        ];
    }

    /**
     * Log out the current administrator and destroy the session.
     *
     * @return array{success: bool, message: string}
     */
    public function logout(): array
    {
        $token = $this->getAccessToken();
        if ($token !== null) {
            $this->api->setToken($token);
            $this->api->post('/auth/logout');
        }

        $this->clearSession();

        return [
            'success' => true,
            'message' => 'Vous avez été déconnecté avec succès.',
        ];
    }

    /**
     * Refresh the JWT access token using the stored refresh token.
     *
     * @return array{success: bool, message: string, access_token?: string, expires_at?: int}
     */
    public function refreshToken(): array
    {
        $refreshToken = (string) ($_SESSION['auth']['refresh_token'] ?? '');
        if ($refreshToken === '') {
            return [
                'success' => false,
                'message' => 'Aucun jeton de rafraîchissement disponible.',
            ];
        }

        $response = $this->api->post('/auth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        if (empty($response['success'])) {
            $this->clearSession();
            return [
                'success' => false,
                'message' => (string) ($response['message'] ?? 'Session expirée. Veuillez vous reconnecter.'),
            ];
        }

        $payload = is_array($response['data'] ?? null) ? $response['data'] : [];
        $newAccessToken = (string) ($payload['access_token'] ?? $payload['token'] ?? '');
        $newRefreshToken = (string) ($payload['refresh_token'] ?? $refreshToken);
        $expiresIn = (int) ($payload['expires_in'] ?? 3600);

        if ($newAccessToken === '') {
            $this->clearSession();
            return [
                'success' => false,
                'message' => 'Jeton de session invalide.',
            ];
        }

        if (isset($payload['user']) && is_array($payload['user'])) {
            if (($payload['user']['role'] ?? '') !== $this->requiredRole) {
                $this->clearSession();
                return [
                    'success' => false,
                    'message' => 'Privilèges Super Administrateur révoqués.',
                ];
            }
            $_SESSION['auth']['user'] = $this->sanitizeUser($payload['user']);
        }

        $now = time();
        $_SESSION['auth']['access_token'] = $newAccessToken;
        $_SESSION['auth']['refresh_token'] = $newRefreshToken;
        $_SESSION['auth']['expires_at'] = $now + max(60, $expiresIn);
        $_SESSION['auth']['last_activity'] = $now;

        $this->api->setToken($newAccessToken);

        return [
            'success' => true,
            'message' => 'Session prolongée.',
            'access_token' => $newAccessToken,
            'expires_at' => (int) $_SESSION['auth']['expires_at'],
        ];
    }

    /**
     * Get the authenticated user profile, optionally syncing with /auth/me.
     *
     * @return array<string, mixed>|null
     */
    public function me(bool $forceRefresh = false): ?array
    {
        if (!$this->isAuthenticated()) {
            return null;
        }

        if (!$forceRefresh) {
            return $this->getUser();
        }

        $response = $this->api->get('/auth/me');
        if (empty($response['success']) || !is_array($response['data'] ?? null)) {
            if ((int) ($response['status'] ?? 0) === 401 || (int) ($response['status'] ?? 0) === 403) {
                $this->clearSession();
                return null;
            }
            return $this->getUser();
        }

        $user = isset($response['data']['user']) && is_array($response['data']['user'])
            ? $response['data']['user']
            : $response['data'];

        if (($user['role'] ?? '') !== $this->requiredRole) {
            $this->clearSession();
            return null;
        }

        $_SESSION['auth']['user'] = $this->sanitizeUser($user);
        return $_SESSION['auth']['user'];
    }

    /**
     * Verify whether an authenticated super_admin session is active.
     */
    public function isAuthenticated(): bool
    {
        $auth = $_SESSION['auth'] ?? null;
        if (!is_array($auth) || empty($auth['access_token']) || empty($auth['user'])) {
            return false;
        }

        if (($auth['user']['role'] ?? '') !== $this->requiredRole) {
            $this->clearSession();
            return false;
        }

        $now = time();

        // Check idle timeout (unless remember me is active and token is still valid)
        $lastActivity = (int) ($auth['last_activity'] ?? $now);
        if (empty($auth['remember']) && ($now - $lastActivity) > $this->idleTimeout) {
            $this->clearSession();
            return false;
        }

        // Check JWT expiration and proactively refresh if close to expiry
        $expiresAt = (int) ($auth['expires_at'] ?? 0);
        if ($expiresAt > 0 && ($expiresAt - $now) <= $this->refreshThreshold) {
            if (!empty($auth['refresh_token'])) {
                $refreshed = $this->refreshToken();
                if (!empty($refreshed['success'])) {
                    return true;
                }
            }

            if ($now >= $expiresAt) {
                $this->clearSession();
                return false;
            }
        }

        return true;
    }

    public function isSuperAdmin(): bool
    {
        $user = $this->getUser();
        return is_array($user) && ($user['role'] ?? '') === $this->requiredRole;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getUser(): ?array
    {
        $user = $_SESSION['auth']['user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public function getAccessToken(): ?string
    {
        $token = $_SESSION['auth']['access_token'] ?? null;
        return is_string($token) && $token !== '' ? $token : null;
    }

    public function getSessionRemainingSeconds(): int
    {
        $auth = $_SESSION['auth'] ?? null;
        if (!is_array($auth)) {
            return 0;
        }

        $now = time();
        $expiresAt = (int) ($auth['expires_at'] ?? ($now + $this->idleTimeout));
        $lastActivity = (int) ($auth['last_activity'] ?? $now);

        $tokenRemaining = max(0, $expiresAt - $now);
        if (!empty($auth['remember'])) {
            return $tokenRemaining;
        }

        $idleRemaining = max(0, ($lastActivity + $this->idleTimeout) - $now);
        return min($tokenRemaining, $idleRemaining);
    }

    public function touchActivity(): void
    {
        if (isset($_SESSION['auth']) && is_array($_SESSION['auth'])) {
            $_SESSION['auth']['last_activity'] = time();
        }
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function clearSession(): void
    {
        unset($_SESSION['auth']);
        $this->api->setToken(null);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]);
            }
            session_destroy();
        }
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function sanitizeUser(array $user): array
    {
        return [
            'id' => $user['id'] ?? null,
            'name' => (string) ($user['name'] ?? $user['full_name'] ?? trim(((string) ($user['first_name'] ?? '')) . ' ' . ((string) ($user['last_name'] ?? ''))) ?: 'Super Admin'),
            'email' => (string) ($user['email'] ?? ''),
            'role' => (string) ($user['role'] ?? ''),
            'avatar' => $user['avatar'] ?? $user['avatar_url'] ?? null,
            'status' => (string) ($user['status'] ?? 'active'),
        ];
    }
}
