<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Database\Connection;
use InvalidArgumentException;
use Throwable;

final class AuthMiddleware
{
    /** @var array<string, mixed>|null */
    private static ?array $currentUser = null;

    /** @var array<string, mixed>|null */
    private static ?array $tokenPayload = null;

    /**
     * Verify JWT Bearer token and attach the authenticated user to the request context.
     *
     * @return array<string, mixed>
     */
    public static function handle(): array
    {
        $token = get_bearer_token();
        if ($token === null || $token === '') {
            unauthorized_response('Missing authorization token.');
        }

        try {
            $payload = jwt_decode($token);
        } catch (InvalidArgumentException $e) {
            unauthorized_response($e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'JWT verification failure', ['error' => $e->getMessage()]);
            unauthorized_response('Invalid authorization token.');
        }

        if (($payload['type'] ?? 'access') !== 'access') {
            unauthorized_response('Invalid token type.');
        }

        $userId = isset($payload['sub']) ? (int) $payload['sub'] : 0;
        if ($userId <= 0) {
            unauthorized_response('Invalid token subject.');
        }

        $user = Connection::fetchOne(
            'SELECT u.id, CONCAT(u.first_name, " ", u.last_name) AS name,
                    u.first_name, u.last_name, u.email, r.name AS role,
                    u.phone, u.avatar, u.is_active, u.created_at, u.updated_at
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id
             LIMIT 1',
            ['id' => $userId]
        );

        if ($user === null) {
            unauthorized_response('Authenticated user no longer exists.');
        }

        if (!(bool) ($user['is_active'] ?? false)) {
            forbidden_response('Your account is inactive or suspended.');
        }

        if (!RoleMiddleware::isValidRole((string) ($user['role'] ?? ''))) {
            forbidden_response('Invalid account role.');
        }

        self::$currentUser = $user;
        self::$tokenPayload = $payload;
        $GLOBALS['auth_user'] = $user;

        return $user;
    }

    /**
     * Attempt authentication if a Bearer token is present, without failing when absent.
     *
     * @return array<string, mixed>|null
     */
    public static function optional(): ?array
    {
        $token = get_bearer_token();
        if ($token === null || $token === '') {
            return null;
        }

        return self::handle();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        return self::$currentUser;
    }

    public static function id(): ?int
    {
        return isset(self::$currentUser['id']) ? (int) self::$currentUser['id'] : null;
    }

    public static function role(): ?string
    {
        return isset(self::$currentUser['role']) ? (string) self::$currentUser['role'] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function tokenPayload(): ?array
    {
        return self::$tokenPayload;
    }

    public static function reset(): void
    {
        self::$currentUser = null;
        self::$tokenPayload = null;
        unset($GLOBALS['auth_user']);
    }
}
