<?php

declare(strict_types=1);

/**
 * Local development router for the PHP built-in server.
 * It serves the visitor portal and exposes /backoffice without Apache aliases.
 * Do not use this router in production.
 */
$projectRoot = dirname(__DIR__);
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($requestPath === '/backoffice' || $requestPath === '/backoffice/') {
    header('Location: /backoffice/pages/login.php', true, 302);
    exit;
}

if (str_starts_with($requestPath, '/backoffice/')) {
    $backofficeRoot = realpath($projectRoot . '/backoffice');
    $relativePath = rawurldecode(substr($requestPath, strlen('/backoffice/')));
    $target = $backofficeRoot === false
        ? false
        : realpath($backofficeRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));

    if ($backofficeRoot === false || $target === false || !is_file($target)
        || !str_starts_with($target, $backofficeRoot . DIRECTORY_SEPARATOR)) {
        http_response_code(404);
        echo 'Page du Back Office introuvable.';
        return true;
    }

    $_SERVER['SCRIPT_NAME'] = $requestPath;
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['DOCUMENT_ROOT'] = $backofficeRoot;

    if (strtolower(pathinfo($target, PATHINFO_EXTENSION)) === 'php') {
        require $target;
        return true;
    }

    $extension = strtolower(pathinfo($target, PATHINFO_EXTENSION));
    $mimeTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'woff2' => 'font/woff2',
    ];
    $mimeType = $mimeTypes[$extension] ?? (function_exists('mime_content_type') ? mime_content_type($target) : false);
    if (is_string($mimeType)) {
        header('Content-Type: ' . $mimeType);
    }
    readfile($target);
    return true;
}

// The client front controller handles portal routes, sessions and its assets.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $projectRoot . '/client/public/index.php';
require $projectRoot . '/client/public/index.php';
return true;
