<?php

declare(strict_types=1);

if (!class_exists('Role', false)) {
    require_once __DIR__ . '/Role.php';
}

class User
{
    protected ?int $id = null;
    protected int $role_id = 2;
    protected string $first_name = '';
    protected string $last_name = '';
    protected ?string $username = null;
    protected string $email = '';
    protected ?string $password_hash = null;
    protected ?string $phone = null;
    protected ?string $avatar_url = null;
    protected ?string $bio = null;
    protected string $preferred_language = 'fr';
    protected string $status = 'active';
    protected bool $is_active = true;
    protected ?string $email_verified_at = null;
    protected ?string $last_login_at = null;
    protected ?string $created_at = null;
    protected ?string $updated_at = null;

    protected ?Role $role = null;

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

    protected function hydrate(array $data): void
    {
        if (array_key_exists('id', $data)) {
            $this->setId($data['id'] !== null ? (int) $data['id'] : null);
        }
        if (array_key_exists('role_id', $data) && $data['role_id'] !== null) {
            $this->setRoleId((int) $data['role_id']);
        }
        if (array_key_exists('first_name', $data) && $data['first_name'] !== null) {
            $this->setFirstName((string) $data['first_name']);
        }
        if (array_key_exists('last_name', $data) && $data['last_name'] !== null) {
            $this->setLastName((string) $data['last_name']);
        }
        if (array_key_exists('username', $data)) {
            $this->setUsername($data['username'] !== null ? (string) $data['username'] : null);
        }
        if (array_key_exists('email', $data) && $data['email'] !== null) {
            $this->setEmail((string) $data['email']);
        }
        if (array_key_exists('password_hash', $data)) {
            $this->setPasswordHash($data['password_hash'] !== null ? (string) $data['password_hash'] : null);
        } elseif (array_key_exists('password', $data)) {
            $this->setPasswordHash($data['password'] !== null ? (string) $data['password'] : null);
        }
        if (array_key_exists('phone', $data)) {
            $this->setPhone($data['phone'] !== null ? (string) $data['phone'] : null);
        }
        if (array_key_exists('avatar_url', $data)) {
            $this->setAvatarUrl($data['avatar_url'] !== null ? (string) $data['avatar_url'] : null);
        }
        if (array_key_exists('bio', $data)) {
            $this->setBio($data['bio'] !== null ? (string) $data['bio'] : null);
        }
        if (array_key_exists('preferred_language', $data) && $data['preferred_language'] !== null) {
            $this->setPreferredLanguage((string) $data['preferred_language']);
        }
        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $this->setStatus((string) $data['status']);
        }
        if (array_key_exists('is_active', $data)) {
            $this->setIsActive((bool) $data['is_active']);
        }
        if (array_key_exists('email_verified_at', $data)) {
            $this->setEmailVerifiedAt($data['email_verified_at'] !== null ? (string) $data['email_verified_at'] : null);
        }
        if (array_key_exists('last_login_at', $data)) {
            $this->setLastLoginAt($data['last_login_at'] !== null ? (string) $data['last_login_at'] : null);
        }
        if (array_key_exists('created_at', $data)) {
            $this->setCreatedAt($data['created_at'] !== null ? (string) $data['created_at'] : null);
        }
        if (array_key_exists('updated_at', $data)) {
            $this->setUpdatedAt($data['updated_at'] !== null ? (string) $data['updated_at'] : null);
        }

        if (isset($data['role'])) {
            if ($data['role'] instanceof Role) {
                $this->setRole($data['role']);
            } elseif (is_array($data['role'])) {
                $this->setRole(Role::fromArray($data['role']));
            }
        } elseif (isset($data['role_name'])) {
            $this->setRole(Role::fromArray([
                'id' => $this->role_id,
                'name' => $data['role_name'],
                'display_name' => $data['role_display_name'] ?? '',
                'description' => $data['role_description'] ?? null,
                'permissions' => $data['role_permissions'] ?? [],
            ]));
        }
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

    public function getRoleId(): int
    {
        return $this->role_id;
    }

    public function setRoleId(int $roleId): self
    {
        $this->role_id = $roleId;
        return $this;
    }

    public function getFirstName(): string
    {
        return $this->first_name;
    }

    public function setFirstName(string $firstName): self
    {
        $this->first_name = $firstName;
        return $this;
    }

    public function getLastName(): string
    {
        return $this->last_name;
    }

    public function setLastName(string $lastName): self
    {
        $this->last_name = $lastName;
        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): self
    {
        $this->username = $username;
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPasswordHash(): ?string
    {
        return $this->password_hash;
    }

    public function setPasswordHash(?string $passwordHash): self
    {
        $this->password_hash = $passwordHash;
        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $this->phone = $phone;
        return $this;
    }

    public function getAvatarUrl(): ?string
    {
        return $this->avatar_url;
    }

    public function setAvatarUrl(?string $avatarUrl): self
    {
        $this->avatar_url = $avatarUrl;
        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): self
    {
        $this->bio = $bio;
        return $this;
    }

    public function getPreferredLanguage(): string
    {
        return $this->preferred_language;
    }

    public function setPreferredLanguage(string $preferredLanguage): self
    {
        $this->preferred_language = $preferredLanguage;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->is_active = $isActive;
        return $this;
    }

    public function getEmailVerifiedAt(): ?string
    {
        return $this->email_verified_at;
    }

    public function setEmailVerifiedAt(?string $emailVerifiedAt): self
    {
        $this->email_verified_at = $emailVerifiedAt;
        return $this;
    }

    public function getLastLoginAt(): ?string
    {
        return $this->last_login_at;
    }

    public function setLastLoginAt(?string $lastLoginAt): self
    {
        $this->last_login_at = $lastLoginAt;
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

    public function getRole(): ?Role
    {
        return $this->role;
    }

    public function setRole(?Role $role): self
    {
        $this->role = $role;
        if ($role !== null && $role->getId() !== null) {
            $this->role_id = $role->getId();
        }
        return $this;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role !== null && $this->role->isSuperAdmin();
    }

    public function isUser(): bool
    {
        return $this->role !== null ? $this->role->isUser() : true;
    }

    public function toArray(bool $includeSensitive = false): array
    {
        $data = [
            'id' => $this->id,
            'role_id' => $this->role_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->getFullName(),
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'bio' => $this->bio,
            'preferred_language' => $this->preferred_language,
            'status' => $this->status,
            'is_active' => $this->is_active,
            'email_verified_at' => $this->email_verified_at,
            'last_login_at' => $this->last_login_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($includeSensitive) {
            $data['password_hash'] = $this->password_hash;
        }

        if ($this->role !== null) {
            $data['role'] = $this->role->toArray();
        }

        return $data;
    }
}
