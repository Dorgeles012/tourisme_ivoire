<?php

declare(strict_types=1);

class Role
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_USER = 'user';
    public const VALID_ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_USER];

    protected ?int $id = null;
    protected string $name = self::ROLE_USER;
    protected string $display_name = '';
    protected ?string $description = null;
    protected array $permissions = [];
    protected ?string $created_at = null;
    protected ?string $updated_at = null;

    public function __construct(array $data = [])
    {
        if ($data !== []) {
            $this->hydrate($data);
        }
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public static function isValidRoleName(string $name): bool
    {
        return in_array($name, self::VALID_ROLES, true);
    }

    protected function hydrate(array $data): void
    {
        if (array_key_exists('id', $data)) {
            $this->setId($data['id'] !== null ? (int) $data['id'] : null);
        }
        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $this->setName((string) $data['name']);
        }
        if (array_key_exists('display_name', $data) && $data['display_name'] !== null) {
            $this->setDisplayName((string) $data['display_name']);
        }
        if (array_key_exists('description', $data)) {
            $this->setDescription($data['description'] !== null ? (string) $data['description'] : null);
        }
        if (array_key_exists('permissions', $data)) {
            $this->setPermissions($this->decodeJsonArray($data['permissions']));
        }
        if (array_key_exists('created_at', $data)) {
            $this->setCreatedAt($data['created_at'] !== null ? (string) $data['created_at'] : null);
        }
        if (array_key_exists('updated_at', $data)) {
            $this->setUpdatedAt($data['updated_at'] !== null ? (string) $data['updated_at'] : null);
        }
    }

    protected function decodeJsonArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        if (!self::isValidRoleName($name)) {
            throw new InvalidArgumentException(
                sprintf('Invalid role "%s". Allowed roles: %s.', $name, implode(', ', self::VALID_ROLES))
            );
        }
        $this->name = $name;
        return $this;
    }

    public function getDisplayName(): string
    {
        return $this->display_name;
    }

    public function setDisplayName(string $displayName): self
    {
        $this->display_name = $displayName;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getPermissions(): array
    {
        return $this->permissions;
    }

    public function setPermissions(array $permissions): self
    {
        $this->permissions = $permissions;
        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }

    public function setCreatedAt(?string $createdAt): self
    {
        $this->created_at = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?string $updatedAt): self
    {
        $this->updated_at = $updatedAt;
        return $this;
    }

    public function isSuperAdmin(): bool
    {
        return $this->name === self::ROLE_SUPER_ADMIN;
    }

    public function isUser(): bool
    {
        return $this->name === self::ROLE_USER;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin() || in_array('*', $this->permissions, true)) {
            return true;
        }
        return in_array($permission, $this->permissions, true);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'description' => $this->description,
            'permissions' => $this->permissions,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
