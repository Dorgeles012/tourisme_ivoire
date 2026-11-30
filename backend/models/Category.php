<?php

declare(strict_types=1);

class Category
{
    protected ?int $id = null;
    protected ?int $parent_id = null;
    protected string $module = '';
    protected string $name = '';
    protected string $slug = '';
    protected ?string $description = null;
    protected ?string $icon = null;
    protected ?string $image_url = null;
    protected ?string $color = null;
    protected int $sort_order = 0;
    protected bool $is_active = true;
    protected ?string $meta_title = null;
    protected ?string $meta_description = null;
    protected ?string $created_at = null;
    protected ?string $updated_at = null;

    protected ?Category $parent = null;
    /** @var Category[] */
    protected array $children = [];
    protected ?int $content_count = null;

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
        if (array_key_exists('parent_id', $data)) {
            $this->setParentId($data['parent_id'] !== null ? (int) $data['parent_id'] : null);
        }
        if (array_key_exists('module', $data) && $data['module'] !== null) {
            $this->setModule((string) $data['module']);
        }
        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $this->setName((string) $data['name']);
        }
        if (array_key_exists('slug', $data) && $data['slug'] !== null) {
            $this->setSlug((string) $data['slug']);
        }
        if (array_key_exists('description', $data)) {
            $this->setDescription($data['description'] !== null ? (string) $data['description'] : null);
        }
        if (array_key_exists('icon', $data)) {
            $this->setIcon($data['icon'] !== null ? (string) $data['icon'] : null);
        }
        if (array_key_exists('image_url', $data)) {
            $this->setImageUrl($data['image_url'] !== null ? (string) $data['image_url'] : null);
        }
        if (array_key_exists('color', $data)) {
            $this->setColor($data['color'] !== null ? (string) $data['color'] : null);
        }
        if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
            $this->setSortOrder((int) $data['sort_order']);
        }
        if (array_key_exists('is_active', $data)) {
            $this->setIsActive((bool) $data['is_active']);
        }
        if (array_key_exists('meta_title', $data)) {
            $this->setMetaTitle($data['meta_title'] !== null ? (string) $data['meta_title'] : null);
        }
        if (array_key_exists('meta_description', $data)) {
            $this->setMetaDescription($data['meta_description'] !== null ? (string) $data['meta_description'] : null);
        }
        if (array_key_exists('content_count', $data)) {
            $this->setContentCount($data['content_count'] !== null ? (int) $data['content_count'] : null);
        }
        if (array_key_exists('created_at', $data)) {
            $this->setCreatedAt($data['created_at'] !== null ? (string) $data['created_at'] : null);
        }
        if (array_key_exists('updated_at', $data)) {
            $this->setUpdatedAt($data['updated_at'] !== null ? (string) $data['updated_at'] : null);
        }

        if (isset($data['parent'])) {
            if ($data['parent'] instanceof self) {
                $this->setParent($data['parent']);
            } elseif (is_array($data['parent'])) {
                $this->setParent(self::fromArray($data['parent']));
            }
        }

        if (isset($data['children']) && is_array($data['children'])) {
            $children = [];
            foreach ($data['children'] as $child) {
                if ($child instanceof self) {
                    $children[] = $child;
                } elseif (is_array($child)) {
                    $children[] = self::fromArray($child);
                }
            }
            $this->setChildren($children);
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

    public function getParentId(): ?int
    {
        return $this->parent_id;
    }

    public function setParentId(?int $parentId): self
    {
        $this->parent_id = $parentId;
        return $this;
    }

    public function getModule(): string
    {
        return $this->module;
    }

    public function setModule(string $module): self
    {
        $this->module = $module;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;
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

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function setIcon(?string $icon): self
    {
        $this->icon = $icon;
        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->image_url;
    }

    public function setImageUrl(?string $imageUrl): self
    {
        $this->image_url = $imageUrl;
        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): self
    {
        $this->color = $color;
        return $this;
    }

    public function getSortOrder(): int
    {
        return $this->sort_order;
    }

    public function setSortOrder(int $sortOrder): self
    {
        $this->sort_order = $sortOrder;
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

    public function getMetaTitle(): ?string
    {
        return $this->meta_title;
    }

    public function setMetaTitle(?string $metaTitle): self
    {
        $this->meta_title = $metaTitle;
        return $this;
    }

    public function getMetaDescription(): ?string
    {
        return $this->meta_description;
    }

    public function setMetaDescription(?string $metaDescription): self
    {
        $this->meta_description = $metaDescription;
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

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        $this->parent = $parent;
        if ($parent !== null && $parent->getId() !== null) {
            $this->parent_id = $parent->getId();
        }
        return $this;
    }

    /**
     * @return Category[]
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    /**
     * @param Category[] $children
     */
    public function setChildren(array $children): self
    {
        $this->children = $children;
        return $this;
    }

    public function addChild(self $child): self
    {
        $this->children[] = $child;
        return $this;
    }

    public function getContentCount(): ?int
    {
        return $this->content_count;
    }

    public function setContentCount(?int $contentCount): self
    {
        $this->content_count = $contentCount;
        return $this;
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'module' => $this->module,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'icon' => $this->icon,
            'image_url' => $this->image_url,
            'color' => $this->color,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->content_count !== null) {
            $data['content_count'] = $this->content_count;
        }
        if ($this->parent !== null) {
            $data['parent'] = $this->parent->toArray();
        }
        if ($this->children !== []) {
            $data['children'] = array_map(static fn (self $child): array => $child->toArray(), $this->children);
        }

        return $data;
    }
}
