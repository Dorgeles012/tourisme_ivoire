<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

$backendAppConfigPath = dirname(__DIR__, 2) . '/backend/config/app.php';
$backendAuthConfigPath = dirname(__DIR__, 2) . '/backend/config/auth.php';

$backendAppConfig = is_file($backendAppConfigPath) ? require $backendAppConfigPath : [];
$backendAuthConfig = is_file($backendAuthConfigPath) ? require $backendAuthConfigPath : [];

$appUrl = rtrim((string) ($backendAppConfig['url'] ?? 'http://localhost:8000'), '/');
$apiBaseUrl = rtrim((string) (getenv('API_BASE_URL') ?: ($_ENV['API_BASE_URL'] ?? ($appUrl . '/api/v1'))), '/');

/**
 * Resolve the web base path pointing to the backoffice root.
 */
function backoffice_base_url(): string
{
    static $resolved = null;
    if ($resolved !== null) {
        return $resolved;
    }

    $configured = getenv('BACKOFFICE_BASE_URL') ?: ($_ENV['BACKOFFICE_BASE_URL'] ?? '');
    if (is_string($configured) && $configured !== '') {
        $resolved = rtrim($configured, '/');
        return $resolved;
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    foreach (['/pages/', '/public/', '/index.php'] as $marker) {
        $pos = strpos($scriptName, $marker);
        if ($pos !== false) {
            $resolved = rtrim(substr($scriptName, 0, $pos), '/');
            return $resolved;
        }
    }

    $dir = str_replace('\\', '/', dirname($scriptName));
    $resolved = $dir === '/' || $dir === '.' ? '' : rtrim($dir, '/');
    return $resolved;
}

function backoffice_url(string $path = ''): string
{
    $base = backoffice_base_url();
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}

function backoffice_asset(string $path): string
{
    return backoffice_url('assets/' . ltrim($path, '/'));
}

function backoffice_csrf_token(): string
{
    if (empty($_SESSION['backoffice_csrf_token'])) {
        $_SESSION['backoffice_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['backoffice_csrf_token'];
}

function backoffice_current_user(): ?array
{
    $user = $_SESSION['user'] ?? $_SESSION['auth_user'] ?? null;
    return is_array($user) ? $user : null;
}

function backoffice_is_super_admin(): bool
{
    $user = backoffice_current_user();
    return is_array($user) && (($user['role'] ?? null) === 'super_admin');
}

function backoffice_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

return [
    'app_name' => (string) ($backendAppConfig['name'] ?? 'Tourisme Ivoire'),
    'api_base_url' => $apiBaseUrl,
    'app_url' => $appUrl,
    'upload_max_size' => (int) ($backendAppConfig['upload']['max_size'] ?? 10485760),
    'allowed_upload_types' => $backendAppConfig['upload']['allowed_types'] ?? ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'pdf'],
    'roles' => ['super_admin', 'user'],
    'modules' => [
        'destinations' => 'Destinations',
        'tourist_sites' => 'Sites touristiques',
        'activities' => 'Activités',
        'heritage' => 'Patrimoine',
        'news' => 'Actualités',
        'events' => 'Événements',
    ],
    'statuses' => [
        'draft' => 'Brouillon',
        'published' => 'Publié',
        'archived' => 'Archivé',
    ],
];
