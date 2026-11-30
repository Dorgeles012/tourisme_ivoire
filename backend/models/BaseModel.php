<?php

declare(strict_types=1);

/** Common immutable-by-convention row model for API entities. */
abstract class BaseModel implements JsonSerializable
{
    /** @var array<string, mixed> */
    protected array $attributes = [];

    /** @param array<string, mixed> $data */
    public function __construct(array $data = [])
    {
        $this->attributes = $data;
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        return new static($data);
    }

    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    public function getId(): ?int
    {
        return isset($this->attributes['id']) ? (int) $this->attributes['id'] : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->attributes;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
