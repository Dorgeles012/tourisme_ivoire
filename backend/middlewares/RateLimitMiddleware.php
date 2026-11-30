<?php

declare(strict_types=1);

namespace App\Middlewares;

final class RateLimitMiddleware
{
    /**
     * Enforce per-client rate limiting and emit standard X-RateLimit headers.
     */
    public static function handle(
        ?string $scope = null,
        ?int $maxRequests = null,
        ?int $windowSeconds = null
    ): void {
        $appConfig = require dirname(__DIR__) . '/config/app.php';
        $defaults = $appConfig['rate_limit'] ?? ['max_requests' => 120, 'window_seconds' => 60];

        $limit = $maxRequests ?? (int) ($defaults['max_requests'] ?? 120);
        $window = $windowSeconds ?? (int) ($defaults['window_seconds'] ?? 60);

        $routeScope = $scope ?? (($_SERVER['REQUEST_METHOD'] ?? 'GET') . ':' . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $userId = AuthMiddleware::id();
        $identity = $userId !== null ? 'user:' . $userId : 'ip:' . get_client_ip();

        $result = check_rate_limit($routeScope . '|' . $identity, $limit, $window);

        if (!headers_sent()) {
            header('X-RateLimit-Limit: ' . $result['limit']);
            header('X-RateLimit-Remaining: ' . $result['remaining']);
            header('X-RateLimit-Reset: ' . $result['reset_at']);
        }

        if (!$result['allowed']) {
            if (!headers_sent()) {
                header('Retry-After: ' . $result['retry_after']);
            }
            error_response(
                'Too many requests. Please slow down and try again later.',
                429,
                ['retry_after' => $result['retry_after']],
                'RATE_LIMIT_EXCEEDED'
            );
        }
    }
}
