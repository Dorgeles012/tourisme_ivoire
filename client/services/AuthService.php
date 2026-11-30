<?php

declare(strict_types=1);

/**
 * Gestion de l'authentification côté portail client.
 * Gère les sessions PHP, les tokens JWT, le rafraîchissement et l'inscription.
 * Rôles pris en charge strictement : 'super_admin' et 'user'.
 */
class AuthService
{
    private array $config;
    private ApiClient $api;

    public function __construct(array $config, ApiClient $api)
    {
        $this->config = $config;
        $this->api = $api;
        $this->ensureSessionStarted();

        $token = $this->getAccessToken();
        if ($token !== null) {
            $this->api->setAccessToken($token);
        }
    }

    public function ensureSessionStarted(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionName = (string) ($this->config['auth']['session_name'] ?? 'TI_CLIENT_SESSION');
        session_name($sessionName);

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);

        @session_start();
    }

    /**
     * Connexion via l'API backend.
     */
    public function login(string $email, string $password): array
    {
        $response = $this->api->post('/auth/login', [
            'email' => trim($email),
            'password' => $password,
        ]);

        if (!($response['success'] ?? false)) {
            return $response;
        }

        $data = $response['data'] ?? [];
        $user = $data['user'] ?? [];

        if (!$this->isAllowedRole($user['role'] ?? 'user')) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Rôle utilisateur non autorisé sur cette plateforme.',
                'errors' => [],
            ];
        }

        $this->storeSession($data);
        return $response;
    }

    /**
     * Inscription d'un nouveau visiteur (rôle 'user' uniquement).
     */
    public function register(array $payload): array
    {
        $body = [
            'first_name' => trim((string) ($payload['first_name'] ?? '')),
            'last_name' => trim((string) ($payload['last_name'] ?? '')),
            'name' => trim((string) ($payload['name'] ?? trim(($payload['first_name'] ?? '') . ' ' . ($payload['last_name'] ?? '')))),
            'email' => trim((string) ($payload['email'] ?? '')),
            'phone' => trim((string) ($payload['phone'] ?? '')),
            'password' => (string) ($payload['password'] ?? ''),
            'password_confirmation' => (string) ($payload['password_confirmation'] ?? ''),
            'role' => 'user',
        ];

        $response = $this->api->post('/auth/register', $body);

        if (($response['success'] ?? false) && !empty($response['data']['access_token'] ?? $response['data']['token'] ?? null)) {
            $this->storeSession($response['data']);
        }

        return $response;
    }

    /**
     * Déconnexion propre (API + session PHP).
     */
    public function logout(): void
    {
        $token = $this->getAccessToken();
        if ($token !== null) {
            $this->api->setAccessToken($token);
            $this->api->post('/auth/logout', []);
        }

        $this->clearSession();
    }

    public function isAuthenticated(): bool
    {
        $token = $this->getAccessToken();
        if ($token === null || $token === '') {
            return false;
        }

        if ($this->isTokenExpired()) {
            return $this->refreshToken();
        }

        return true;
    }

    public function getAccessToken(): ?string
    {
        $key = (string) ($this->config['auth']['token_key'] ?? 'ti_access_token');
        $token = $_SESSION[$key] ?? null;
        return is_string($token) && $token !== '' ? $token : null;
    }

    public function getRefreshToken(): ?string
    {
        $key = (string) ($this->config['auth']['refresh_token_key'] ?? 'ti_refresh_token');
        $token = $_SESSION[$key] ?? null;
        return is_string($token) && $token !== '' ? $token : null;
    }

    public function getUser(): ?array
    {
        $key = (string) ($this->config['auth']['user_key'] ?? 'ti_auth_user');
        $user = $_SESSION[$key] ?? null;
        return is_array($user) ? $user : null;
    }

    public function refreshUserFromApi(): ?array
    {
        if (!$this->isAuthenticated()) {
            return null;
        }

        $response = $this->api->getProfile();
        if (($response['success'] ?? false) && !empty($response['data'])) {
            $user = $response['data']['user'] ?? $response['data'];
            if (is_array($user)) {
                $userKey = (string) ($this->config['auth']['user_key'] ?? 'ti_auth_user');
                $_SESSION[$userKey] = $user;
                return $user;
            }
        }

        return $this->getUser();
    }

    public function refreshToken(): bool
    {
        $refresh = $this->getRefreshToken();
        if ($refresh === null) {
            $this->clearSession();
            return false;
        }

        $response = $this->api->post('/auth/refresh', [
            'refresh_token' => $refresh,
        ]);

        if (!($response['success'] ?? false)) {
            $this->clearSession();
            return false;
        }

        $this->storeSession($response['data'] ?? []);
        return true;
    }

    /**
     * Génère ou récupère un jeton CSRF pour les formulaires PHP du portail.
     */
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['ti_csrf_token'])) {
            $_SESSION['ti_csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['ti_csrf_token'];
    }

    public function verifyCsrfToken(?string $token): bool
    {
        $sessionToken = $_SESSION['ti_csrf_token'] ?? '';
        return is_string($token) && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }

    public function isAllowedRole(string $role): bool
    {
        $allowed = $this->config['auth']['allowed_roles'] ?? ['super_admin', 'user'];
        return in_array($role, $allowed, true);
    }

    /**
     * Décode le payload JWT (sans vérification de signature côté client) pour connaître l'expiration.
     */
    public function decodeJwtPayload(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = strtr($parts[1], '-_', '+/');
        $padding = strlen($payload) % 4;
        if ($padding > 0) {
            $payload .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            return null;
        }

        $data = json_decode($decoded, true);
        return is_array($data) ? $data : null;
    }

    private function storeSession(array $data): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
        }

        $tokenKey = (string) ($this->config['auth']['token_key'] ?? 'ti_access_token');
        $refreshKey = (string) ($this->config['auth']['refresh_token_key'] ?? 'ti_refresh_token');
        $userKey = (string) ($this->config['auth']['user_key'] ?? 'ti_auth_user');
        $expiresKey = (string) ($this->config['auth']['expires_at_key'] ?? 'ti_token_expires_at');

        $accessToken = (string) ($data['access_token'] ?? $data['token'] ?? '');
        $refreshToken = (string) ($data['refresh_token'] ?? '');
        $user = $data['user'] ?? [];

        if ($accessToken !== '') {
            $_SESSION[$tokenKey] = $accessToken;
            $this->api->setAccessToken($accessToken);

            $jwtPayload = $this->decodeJwtPayload($accessToken);
            $expiresIn = (int) ($data['expires_in'] ?? 3600);
            $_SESSION[$expiresKey] = (int) ($jwtPayload['exp'] ?? (time() + $expiresIn));
        }

        if ($refreshToken !== '') {
            $_SESSION[$refreshKey] = $refreshToken;
        }

        if (is_array($user) && $user !== []) {
            $_SESSION[$userKey] = $user;
        }
    }

    private function isTokenExpired(): bool
    {
        $expiresKey = (string) ($this->config['auth']['expires_at_key'] ?? 'ti_token_expires_at');
        $expiresAt = (int) ($_SESSION[$expiresKey] ?? 0);

        if ($expiresAt <= 0) {
            return false;
        }

        return time() >= ($expiresAt - 30);
    }

    private function clearSession(): void
    {
        $keys = [
            $this->config['auth']['token_key'] ?? 'ti_access_token',
            $this->config['auth']['refresh_token_key'] ?? 'ti_refresh_token',
            $this->config['auth']['user_key'] ?? 'ti_auth_user',
            $this->config['auth']['expires_at_key'] ?? 'ti_token_expires_at',
        ];

        foreach ($keys as $key) {
            unset($_SESSION[$key]);
        }

        $this->api->setAccessToken(null);
    }
}
