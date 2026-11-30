<?php

declare(strict_types=1);

/**
 * Tourisme Ivoire - Back Office Configuration & Core Helpers
 */

$projectRoot = dirname(__DIR__, 2);
$backofficeRoot = dirname(__DIR__);

// Reuse backend env helper when available
$backendEnvHelper = $projectRoot . '/backend/helpers/env.php';
if (is_file($backendEnvHelper)) {
    require_once $backendEnvHelper;
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($val === false || $val === null) {
            return $default;
        }
        return $val;
    }
}

if (!function_exists('env_bool')) {
    function env_bool(string $key, bool $default = false): bool
    {
        $val = env($key, $default);
        if (is_bool($val)) {
            return $val;
        }
        $parsed = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $parsed ?? $default;
    }
}

if (!function_exists('env_int')) {
    function env_int(string $key, int $default = 0): int
    {
        $val = env($key, $default);
        return is_numeric($val) ? (int) $val : $default;
    }
}

if (function_exists('load_env')) {
    load_env($projectRoot . '/.env');
}

date_default_timezone_set((string) env('APP_TIMEZONE', 'Africa/Abidjan'));

$backendBaseUrl = rtrim((string) env('APP_URL', 'http://localhost:8000'), '/');
$apiBaseUrl = rtrim((string) env('API_BASE_URL', $backendBaseUrl . '/api/v1'), '/');

$config = [
    'app' => [
        'name' => 'Tourisme Ivoire Admin',
        'platform_name' => (string) env('APP_NAME', 'Tourisme Ivoire'),
        'version' => '1.0.0',
        'env' => (string) env('APP_ENV', 'development'),
        'debug' => env_bool('APP_DEBUG', false),
        'timezone' => (string) env('APP_TIMEZONE', 'Africa/Abidjan'),
        'locale' => (string) env('APP_LOCALE', 'fr'),
        'paths' => [
            'root' => $projectRoot,
            'backoffice' => $backofficeRoot,
            'pages' => $backofficeRoot . '/pages',
            'layouts' => $backofficeRoot . '/layouts',
            'assets' => $backofficeRoot . '/assets',
            'services' => $backofficeRoot . '/services',
            'middlewares' => $backofficeRoot . '/middlewares',
            'routes' => $backofficeRoot . '/routes',
        ],
    ],

    'api' => [
        'base_url' => $apiBaseUrl,
        'backend_url' => $backendBaseUrl,
        'timeout' => env_int('API_TIMEOUT', 15),
        'connect_timeout' => env_int('API_CONNECT_TIMEOUT', 5),
        'verify_ssl' => env('APP_ENV', 'development') === 'production',
    ],

    'session' => [
        'name' => (string) env('BACKOFFICE_SESSION_NAME', 'TI_ADMIN_SID'),
        'lifetime' => env_int('JWT_EXPIRATION', 3600),
        'idle_timeout' => env_int('BACKOFFICE_IDLE_TIMEOUT', 3600),
        'remember_lifetime' => env_int('JWT_REFRESH_EXPIRATION', 604800),
        'warning_before' => 300,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443),
    ],

    'auth' => [
        'required_role' => 'super_admin',
        'login_route' => '/login',
        'dashboard_route' => '/dashboard',
        'csrf_key' => '_ti_csrf_token',
        'token_refresh_threshold' => 300,
    ],

    'pagination' => [
        'per_page' => 15,
        'per_page_options' => [10, 15, 25, 50, 100],
    ],

    'upload' => [
        'max_size' => env_int('UPLOAD_MAX_SIZE', 10485760),
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'pdf'],
    ],

    'theme' => [
        'primary' => '#E67E22',
        'primary_light' => '#F39C12',
        'secondary' => '#27AE60',
        'secondary_light' => '#2ECC71',
        'accent' => '#FFFFFF',
        'bg_light' => '#F5F6FA',
        'bg_dark' => '#1a1a2e',
        'sidebar' => '#2C3E50',
        'text_light' => '#2C3E50',
        'text_dark' => '#E0E0E0',
    ],
];

$GLOBALS['__BO_CONFIG'] = $config;

if (!function_exists('bo_config')) {
    /**
     * Retrieve a backoffice configuration value using dot notation.
     */
    function bo_config(?string $key = null, mixed $default = null): mixed
    {
        $cfg = $GLOBALS['__BO_CONFIG'] ?? [];
        if ($key === null || $key === '') {
            return $cfg;
        }

        $segments = explode('.', $key);
        $current = $cfg;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }
}

if (!function_exists('bo_base_path')) {
    /**
     * Detect the base URL path for the backoffice front controller.
     */
    function bo_base_path(): string
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $envBase = env('BACKOFFICE_BASE_PATH');
        if (is_string($envBase) && $envBase !== '') {
            $cached = rtrim('/' . ltrim($envBase, '/'), '/');
            return $cached;
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = str_replace('\\', '/', dirname($scriptName));
        if ($dir === '/' || $dir === '.' || $dir === '\\') {
            $cached = '';
        } else {
            $cached = rtrim($dir, '/');
        }

        return $cached;
    }
}

if (!function_exists('bo_url')) {
    /**
     * Build a full relative URL inside the backoffice application.
     */
    function bo_url(string $path = '/'): string
    {
        $normalized = '/' . ltrim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        return bo_base_path() . $normalized;
    }
}

if (!function_exists('bo_asset')) {
    /**
     * Build URL for a static asset inside backoffice/assets.
     */
    function bo_asset(string $path): string
    {
        $cleanPath = ltrim($path, '/');
        $base = bo_base_path();

        // When served from backoffice/public, /assets maps to ../assets via router or symlink
        // Using /assets/<path> handled cleanly by index.php for php -S and .htaccess/web server
        return $base . '/assets/' . $cleanPath;
    }
}

if (!function_exists('init_admin_session')) {
    /**
     * Start a hardened PHP session for the admin panel.
     */
    function init_admin_session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionCfg = bo_config('session', []);
        $sessionName = (string) ($sessionCfg['name'] ?? 'TI_ADMIN_SID');

        session_name($sessionName);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => bo_base_path() !== '' ? bo_base_path() : '/',
            'domain' => '',
            'secure' => (bool) ($sessionCfg['cookie_secure'] ?? false),
            'httponly' => (bool) ($sessionCfg['cookie_httponly'] ?? true),
            'samesite' => (string) ($sessionCfg['cookie_samesite'] ?? 'Lax'),
        ]);

        session_start();

        $csrfKey = (string) bo_config('auth.csrf_key', '_ti_csrf_token');
        if (empty($_SESSION[$csrfKey]) || !is_string($_SESSION[$csrfKey])) {
            $_SESSION[$csrfKey] = bin2hex(random_bytes(32));
        }
    }
}

if (!function_exists('e')) {
    /**
     * Escape string for safe HTML output.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Get the current CSRF token from the active session.
     */
    function csrf_token(): string
    {
        init_admin_session();
        $csrfKey = (string) bo_config('auth.csrf_key', '_ti_csrf_token');
        if (empty($_SESSION[$csrfKey])) {
            $_SESSION[$csrfKey] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION[$csrfKey];
    }
}

if (!function_exists('verify_csrf_token')) {
    /**
     * Validate a provided CSRF token against the session token.
     */
    function verify_csrf_token(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }
        return hash_equals(csrf_token(), $token);
    }
}

if (!function_exists('set_flash')) {
    /**
     * Store a one-time flash message in session.
     */
    function set_flash(string $type, string $message): void
    {
        init_admin_session();
        $_SESSION['_flashes'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('get_flashes')) {
    /**
     * Retrieve and clear all flash messages from session.
     *
     * @return array<int, array{type: string, message: string}>
     */
    function get_flashes(): array
    {
        init_admin_session();
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return is_array($flashes) ? $flashes : [];
    }
}

if (!function_exists('is_ajax_request')) {
    /**
     * Determine whether the current HTTP request expects a JSON/AJAX response.
     */
    function is_ajax_request(): bool
    {
        $xRequestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($xRequestedWith === 'xmlhttprequest') {
            return true;
        }

        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        return str_contains($contentType, 'application/json');
    }
}

if (!function_exists('bo_redirect')) {
    /**
     * Redirect to an internal backoffice path and stop execution.
     */
    function bo_redirect(string $path, int $statusCode = 302): never
    {
        $target = preg_match('#^https?://#i', $path) ? $path : bo_url($path);
        header('Location: ' . $target, true, $statusCode);
        exit;
    }
}

if (!function_exists('json_response')) {
    /**
     * Send a JSON response and terminate execution.
     *
     * @param array<string, mixed> $payload
     */
    function json_response(array $payload, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

return $config;
