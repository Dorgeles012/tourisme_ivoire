<?php

declare(strict_types=1);

/**
 * Configuration principale du portail public Tourisme Ivoire.
 */

// Charger les variables d'environnement si .env existe à la racine du projet
$envFile = dirname(__DIR__, 2) . '/.env';
if (is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1), " \t\n\r\0\x0B\"'");
            if ($key !== '' && !isset($_ENV[$key]) && getenv($key) === false) {
                $_ENV[$key] = $val;
                putenv($key . '=' . $val);
            }
        }
    }
}

$envGet = static function (string $key, mixed $default = null): mixed {
    $val = $_ENV[$key] ?? getenv($key);
    return ($val === false || $val === null || $val === '') ? $default : $val;
};

$appUrl = rtrim((string) $envGet('CLIENT_URL', 'http://localhost:3000'), '/');
$apiBaseUrl = rtrim((string) $envGet('API_BASE_URL', $envGet('APP_URL', 'http://localhost:8000') . '/api/v1'), '/');
$mediaBaseUrl = rtrim((string) $envGet('MEDIA_BASE_URL', $envGet('APP_URL', 'http://localhost:8000')), '/');

return [
    'app' => [
        'name' => (string) $envGet('APP_NAME', 'Tourisme Ivoire'),
        'tagline' => 'La Côte d\'Ivoire authentique, terre d\'hospitalité et de merveilles',
        'env' => (string) $envGet('APP_ENV', 'development'),
        'debug' => filter_var($envGet('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
        'url' => $appUrl,
        'base_path' => rtrim((string) $envGet('CLIENT_BASE_PATH', ''), '/'),
        'locale' => 'fr_CI',
        'lang' => 'fr',
        'timezone' => 'Africa/Abidjan',
        'version' => '1.0.0',
    ],

    'api' => [
        'base_url' => $apiBaseUrl,
        'media_url' => $mediaBaseUrl,
        'timeout' => (int) $envGet('API_TIMEOUT', 10),
        'connect_timeout' => (int) $envGet('API_CONNECT_TIMEOUT', 4),
        'cache_enabled' => filter_var($envGet('API_CACHE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'cache_ttl' => (int) $envGet('API_CACHE_TTL', 180),
        'cache_dir' => dirname(__DIR__) . '/storage/cache',
    ],

    'auth' => [
        'session_name' => 'TI_CLIENT_SESSION',
        'token_key' => 'ti_access_token',
        'refresh_token_key' => 'ti_refresh_token',
        'user_key' => 'ti_auth_user',
        'expires_at_key' => 'ti_token_expires_at',
        'allowed_roles' => ['super_admin', 'user'],
        'default_role' => 'user',
    ],

    'pagination' => [
        'per_page' => 12,
        'news_per_page' => 9,
        'gallery_per_page' => 16,
    ],

    'navigation' => [
        ['label' => 'Accueil', 'route' => 'home', 'path' => '/'],
        ['label' => 'Découvrir', 'route' => 'discover', 'path' => '/decouvrir'],
        ['label' => 'Destinations', 'route' => 'destinations', 'path' => '/destinations'],
        ['label' => 'Sites Touristiques', 'route' => 'tourist_sites', 'path' => '/sites-touristiques'],
        ['label' => 'Régions', 'route' => 'regions', 'path' => '/regions'],
        ['label' => 'Activités', 'route' => 'activities', 'path' => '/activites'],
        ['label' => 'Patrimoine', 'route' => 'heritage', 'path' => '/patrimoine'],
        ['label' => 'Actualités', 'route' => 'news', 'path' => '/actualites'],
        ['label' => 'Événements', 'route' => 'events', 'path' => '/evenements'],
        ['label' => 'Galeries', 'route' => 'galleries', 'path' => '/galeries'],
    ],

    'routes' => [
        'home' => '/',
        'discover' => '/decouvrir',
        'destinations' => '/destinations',
        'destination_detail' => '/destinations/{slug}',
        'tourist_sites' => '/sites-touristiques',
        'tourist_site_detail' => '/sites-touristiques/{slug}',
        'regions' => '/regions',
        'region_detail' => '/regions/{slug}',
        'activities' => '/activites',
        'activity_detail' => '/activites/{slug}',
        'heritage' => '/patrimoine',
        'heritage_detail' => '/patrimoine/{slug}',
        'news' => '/actualites',
        'news_detail' => '/actualites/{slug}',
        'events' => '/evenements',
        'event_detail' => '/evenements/{slug}',
        'galleries' => '/galeries',
        'gallery_detail' => '/galeries/{slug}',
        'search' => '/recherche',
        'login' => '/connexion',
        'register' => '/inscription',
        'logout' => '/deconnexion',
        'profile' => '/profil',
        'favorites' => '/favoris',
        'legal' => '/mentions-legales',
        'privacy' => '/politique-confidentialite',
    ],
];
