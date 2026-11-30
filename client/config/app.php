<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once dirname(__DIR__, 2) . '/backend/helpers/env.php';

$rootPath = dirname(__DIR__, 2);
if (file_exists($rootPath . '/.env')) {
    load_env($rootPath . '/.env');
}

define('CLIENT_ROOT', dirname(__DIR__));
define('CLIENT_PUBLIC', CLIENT_ROOT . '/public');
define('CLIENT_PAGES', CLIENT_ROOT . '/pages');
define('CLIENT_COMPONENTS', CLIENT_ROOT . '/components');
define('CLIENT_LAYOUTS', CLIENT_ROOT . '/layouts');

$backendUrl = rtrim((string) env('APP_URL', 'http://localhost:8000'), '/');
$apiBaseUrl = rtrim((string) env('API_BASE_URL', $backendUrl . '/api/v1'), '/');
$clientBasePath = rtrim((string) env('CLIENT_BASE_PATH', ''), '/');

define('APP_DISPLAY_NAME', (string) env('APP_NAME', 'Tourisme Ivoire'));
define('BACKEND_BASE_URL', $backendUrl);
define('API_BASE_URL', $apiBaseUrl);
define('CLIENT_BASE_PATH', $clientBasePath);

/**
 * Escape output for safe HTML rendering.
 */
function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an internal portal URL.
 */
function url(string $path = '/'): string
{
    $normalized = '/' . ltrim($path, '/');
    if ($normalized === '//') {
        $normalized = '/';
    }
    return CLIENT_BASE_PATH . $normalized;
}

/**
 * Build an asset URL under /assets/.
 */
function asset(string $path): string
{
    return CLIENT_BASE_PATH . '/assets/' . ltrim($path, '/');
}

/**
 * Resolve a media path from API into an absolute/usable URL.
 */
function media_url(?string $path): string
{
    if ($path === null || trim($path) === '') {
        return asset('images/placeholder.svg');
    }

    $trimmed = trim($path);
    if (preg_match('#^https?://#i', $trimmed) || str_starts_with($trimmed, 'data:')) {
        return $trimmed;
    }

    if (str_starts_with($trimmed, '/assets/')) {
        return CLIENT_BASE_PATH . $trimmed;
    }

    return BACKEND_BASE_URL . '/' . ltrim($trimmed, '/');
}

/**
 * Extract an image URL from varied item shapes.
 */
function item_image(array $item, array $keys = ['cover_image', 'featured_image', 'image', 'image_url', 'thumbnail', 'url', 'banner_image']): string
{
    foreach ($keys as $key) {
        if (!empty($item[$key])) {
            if (is_array($item[$key])) {
                $nested = $item[$key]['url'] ?? $item[$key]['path'] ?? $item[$key]['file_path'] ?? null;
                if ($nested) {
                    return media_url((string) $nested);
                }
            } else {
                return media_url((string) $item[$key]);
            }
        }
    }

    if (!empty($item['media']) && is_array($item['media'])) {
        $first = $item['media'][0] ?? $item['media'];
        if (is_array($first)) {
            $nested = $first['url'] ?? $first['path'] ?? $first['file_path'] ?? null;
            if ($nested) {
                return media_url((string) $nested);
            }
        }
    }

    if (!empty($item['images']) && is_array($item['images'])) {
        $first = $item['images'][0] ?? null;
        if (is_string($first)) {
            return media_url($first);
        }
        if (is_array($first)) {
            $nested = $first['url'] ?? $first['path'] ?? $first['image_url'] ?? null;
            if ($nested) {
                return media_url((string) $nested);
            }
        }
    }

    return asset('images/placeholder.svg');
}

/**
 * Truncate text cleanly without breaking multibyte characters.
 */
function truncate_text(?string $text, int $length = 140): string
{
    $clean = trim(strip_tags((string) $text));
    if ($clean === '') {
        return '';
    }
    if (mb_strlen($clean, 'UTF-8') <= $length) {
        return $clean;
    }
    return rtrim(mb_substr($clean, 0, $length, 'UTF-8')) . '…';
}

/**
 * Format an ISO/SQL date string in French.
 */
function format_date(?string $dateStr, bool $withTime = false): string
{
    if (empty($dateStr)) {
        return '';
    }

    try {
        $dt = new DateTimeImmutable($dateStr);
    } catch (Throwable) {
        return (string) $dateStr;
    }

    $months = [
        1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
        5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
        9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
    ];

    $day = $dt->format('j');
    $month = $months[(int) $dt->format('n')] ?? $dt->format('M');
    $year = $dt->format('Y');

    $formatted = "{$day} {$month} {$year}";
    if ($withTime) {
        $formatted .= ' à ' . $dt->format('H:i');
    }

    return $formatted;
}

/**
 * Return shared ApiClient singleton.
 */
function api(): ApiClient
{
    static $client = null;
    if ($client === null) {
        require_once CLIENT_ROOT . '/services/ApiClient.php';
        $client = new ApiClient(API_BASE_URL);
    }
    return $client;
}

/**
 * CSRF token helpers.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if (empty($token) || empty($_SESSION['_csrf_token'])) {
        return false;
    }
    return hash_equals((string) $_SESSION['_csrf_token'], $token);
}

/**
 * Flash message helpers.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consume_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Auth session helpers.
 */
function is_authenticated(): bool
{
    return !empty($_SESSION['auth']['access_token']) || !empty($_SESSION['auth']['token']);
}

function current_user(): ?array
{
    return $_SESSION['auth']['user'] ?? null;
}

function set_auth_session(array $authData): void
{
    $token = $authData['access_token'] ?? $authData['token'] ?? null;
    $refreshToken = $authData['refresh_token'] ?? ($_SESSION['auth']['refresh_token'] ?? null);
    $user = $authData['user'] ?? ($_SESSION['auth']['user'] ?? null);

    $_SESSION['auth'] = [
        'access_token' => $token,
        'token' => $token,
        'refresh_token' => $refreshToken,
        'user' => $user,
    ];
}

function clear_auth_session(): void
{
    unset($_SESSION['auth']);
}

function require_auth(): void
{
    if (!is_authenticated()) {
        $redirect = $_SERVER['REQUEST_URI'] ?? url('/');
        set_flash('info', 'Veuillez vous connecter pour accéder à cette page.');
        header('Location: ' . url('/connexion?redirect=' . urlencode($redirect)));
        exit;
    }
}

/**
 * Render a reusable component from client/components/.
 */
function render_component(string $name, array $props = []): void
{
    $file = CLIENT_COMPONENTS . '/' . ltrim($name, '/');
    if (!str_ends_with($file, '.php')) {
        $file .= '.php';
    }
    if (!is_file($file)) {
        return;
    }
    extract($props, EXTR_SKIP);
    include $file;
}

/**
 * Render a page inside the main layout.
 */
function render_view(string $pageFile, array $viewData = []): void
{
    $fullPath = CLIENT_PAGES . '/' . ltrim($pageFile, '/');
    if (!is_file($fullPath)) {
        http_response_code(404);
        echo 'Page introuvable.';
        return;
    }

    extract($viewData, EXTR_SKIP);
    ob_start();
    include $fullPath;
    $content = (string) ob_get_clean();

    $pageTitle = $pageTitle ?? ($viewData['pageTitle'] ?? null);
    $pageDescription = $pageDescription ?? ($viewData['pageDescription'] ?? null);
    $bodyClass = $bodyClass ?? ($viewData['bodyClass'] ?? '');
    $headerTransparent = $headerTransparent ?? ($viewData['headerTransparent'] ?? false);
    $extraStyles = $extraStyles ?? ($viewData['extraStyles'] ?? []);
    $extraScripts = $extraScripts ?? ($viewData['extraScripts'] ?? []);

    include CLIENT_LAYOUTS . '/main.php';
}

/**
 * Fetch global site settings once per request.
 */
function site_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }

    $resp = api()->get('/settings/public');
    $data = api()->extractItem($resp) ?? ($resp['data'] ?? []);
    if (isset($data['settings']) && is_array($data['settings'])) {
        $data = $data['settings'];
    }

    // Flatten key-value settings array if returned as list of {key, value}
    if (array_is_list($data)) {
        $mapped = [];
        foreach ($data as $row) {
            if (is_array($row) && isset($row['key'])) {
                $mapped[(string) $row['key']] = $row['value'] ?? null;
            }
        }
        $data = $mapped;
    }

    $settings = is_array($data) ? $data : [];
    return $settings;
}

/**
 * Build detail route URL for any content type.
 */
function entity_url(string $type, array|string $itemOrSlug): string
{
    $slug = is_array($itemOrSlug)
        ? (string) ($itemOrSlug['slug'] ?? $itemOrSlug['id'] ?? '')
        : $itemOrSlug;

    $map = [
        'destination' => '/destinations/',
        'destinations' => '/destinations/',
        'tourist_site' => '/sites-touristiques/',
        'tourist-site' => '/sites-touristiques/',
        'tourist_sites' => '/sites-touristiques/',
        'site' => '/sites-touristiques/',
        'region' => '/regions/',
        'regions' => '/regions/',
        'activity' => '/activites/',
        'activities' => '/activites/',
        'heritage' => '/patrimoine/',
        'patrimoine' => '/patrimoine/',
        'news' => '/actualites/',
        'article' => '/actualites/',
        'event' => '/evenements/',
        'events' => '/evenements/',
        'gallery' => '/galeries/',
        'galleries' => '/galeries/',
    ];

    $prefix = $map[strtolower($type)] ?? '/';
    return url($prefix . urlencode($slug));
}
