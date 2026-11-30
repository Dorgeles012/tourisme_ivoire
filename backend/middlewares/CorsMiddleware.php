<?php

declare(strict_types=1);

namespace App\Middlewares;

final class CorsMiddleware
{
    /**
     * Apply CORS headers from config/cors.php and short-circuit OPTIONS preflight requests.
     */
    public static function handle(): void
    {
        $config = require dirname(__DIR__) . '/config/cors.php';

        $allowedOrigins = $config['allowed_origins'] ?? [];
        $allowedMethods = implode(', ', $config['allowed_methods'] ?? ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS']);
        $allowedHeaders = implode(', ', $config['allowed_headers'] ?? ['Content-Type', 'Authorization']);
        $exposedHeaders = implode(', ', $config['exposed_headers'] ?? []);
        $maxAge = (int) ($config['max_age'] ?? 86400);
        $supportsCredentials = (bool) ($config['supports_credentials'] ?? false);

        $requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowAll = in_array('*', $allowedOrigins, true);
        $isOriginAllowed = $requestOrigin !== '' && ($allowAll || in_array($requestOrigin, $allowedOrigins, true));

        if (!headers_sent()) {
            header('Vary: Origin');

            if ($isOriginAllowed) {
                header('Access-Control-Allow-Origin: ' . ($allowAll && !$supportsCredentials ? '*' : $requestOrigin));
                if ($supportsCredentials) {
                    header('Access-Control-Allow-Credentials: true');
                }
            } elseif ($allowAll && $requestOrigin === '') {
                header('Access-Control-Allow-Origin: *');
            }

            header('Access-Control-Allow-Methods: ' . $allowedMethods);
            header('Access-Control-Allow-Headers: ' . $allowedHeaders);

            if ($exposedHeaders !== '') {
                header('Access-Control-Expose-Headers: ' . $exposedHeaders);
            }

            header('Access-Control-Max-Age: ' . $maxAge);
        }

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            if ($requestOrigin !== '' && !$isOriginAllowed && !$allowAll) {
                error_response('Origin not allowed by CORS policy.', 403, null, 'CORS_FORBIDDEN');
            }

            if (!headers_sent()) {
                http_response_code(204);
            }
            exit;
        }
    }
}
