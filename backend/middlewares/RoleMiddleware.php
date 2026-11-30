<?php

declare(strict_types=1);

namespace App\Middlewares;

use InvalidArgumentException;

final class RoleMiddleware
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_USER = 'user';

    /**
     * Strictly enforced platform roles.
     *
     * @var array<int, string>
     */
    public const ALLOWED_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_USER,
    ];

    public static function isValidRole(string $role): bool
    {
        return in_array($role, self::ALLOWED_ROLES, true);
    }

    /**
     * Ensure the authenticated user holds one of the specified allowed roles.
     *
     * @return array<string, mixed>
     */
    public static function handle(string ...$requiredRoles): array
    {
        if ($requiredRoles === []) {
            throw new InvalidArgumentException('At least one role must be specified.');
        }

        foreach ($requiredRoles as $role) {
            if (!self::isValidRole($role)) {
                throw new InvalidArgumentException(sprintf(
                    'Unsupported role "%s". Allowed roles are: %s.',
                    $role,
                    implode(', ', self::ALLOWED_ROLES)
                ));
            }
        }

        $user = AuthMiddleware::user() ?? AuthMiddleware::handle();
        $userRole = (string) ($user['role'] ?? '');

        if (!self::isValidRole($userRole) || !in_array($userRole, $requiredRoles, true)) {
            forbidden_response('Insufficient permissions for this resource.');
        }

        return $user;
    }

    /**
     * Shortcut guard requiring super_admin role.
     *
     * @return array<string, mixed>
     */
    public static function requireSuperAdmin(): array
    {
        return self::handle(self::ROLE_SUPER_ADMIN);
    }

    /**
     * Shortcut guard allowing any valid authenticated role (super_admin or user).
     *
     * @return array<string, mixed>
     */
    public static function requireAuthenticatedUser(): array
    {
        return self::handle(self::ROLE_SUPER_ADMIN, self::ROLE_USER);
    }
}
