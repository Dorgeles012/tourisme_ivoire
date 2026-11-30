<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (CLIENT_BASE_PATH !== '' && str_starts_with($requestPath, CLIENT_BASE_PATH)) {
    $requestPath = substr($requestPath, strlen(CLIENT_BASE_PATH)) ?: '/';
}

// Serve static assets cleanly when using PHP built-in server
if (preg_match('#^/assets/(.+)$#', $requestPath, $m)) {
    $assetFile = realpath(CLIENT_ROOT . '/assets/' . $m[1]);
    $assetsRoot = realpath(CLIENT_ROOT . '/assets');
    if ($assetFile && $assetsRoot && str_starts_with($assetFile, $assetsRoot) && is_file($assetFile)) {
        $ext = strtolower(pathinfo($assetFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'json' => 'application/json',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($assetFile);
        exit;
    }
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$routes = require CLIENT_ROOT . '/routes/web.php';

foreach ($routes as $route) {
    [$methods, $pattern, $target] = $route;
    $paramNames = $route[3] ?? [];

    $allowedMethods = explode('|', $methods);
    if (!in_array($method, $allowedMethods, true)) {
        continue;
    }

    if (preg_match($pattern, $requestPath, $matches)) {
        if ($target === 'auth/logout') {
            if (is_authenticated()) {
                api()->post('/auth/logout');
            }
            clear_auth_session();
            set_flash('success', 'Vous êtes déconnecté.');
            header('Location: ' . url('/'));
            exit;
        }

        foreach ($paramNames as $idx => $name) {
            if (isset($matches[$idx + 1])) {
                $_GET[$name] = urldecode($matches[$idx + 1]);
            }
        }

        $pageFile = CLIENT_PAGES . '/' . $target;
        if (is_file($pageFile)) {
            include $pageFile;
            exit;
        }
    }
}

http_response_code(404);
render_view('404.php', [
    'pageTitle' => 'Page introuvable — ' . APP_DISPLAY_NAME,
]);
