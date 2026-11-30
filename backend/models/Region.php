<?php

declare(strict_types=1);

class Region
{
    protected ?int $id = null;
    protected string $name = '';
    protected string $slug = '';
    protected ?string $code = null;
    protected ?string $capital = null;
    protected ?string $short_description = null;
    protected ?string $description = null;
    protected ?string $cover_image = null;
    protected array $gallery = [];
    protected ?float $latitude = null;
    protected ?float $longitude = null;
    protected ?float $area_km2 = null;
    protected ?int $population = null;
    protected ?string $climate = null;
    protected ?string $best_season = null;
    protected array $highlights = [];
    protected int $sort_order = 0;
    protected bool $is_active = true;
    protected bool $is_featured = false;
    protected ?string $meta_title = null;
    protected ?string $meta_description = null;
    protected ?string $created_at = null;
    protected ?string $updated_at = null;

    /** @var Destination[] */
    protected array $destinations = [];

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
        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $this->setName((string) $data['name']);
        }
        if (array_key_exists('slug', $data) && $data['slug'] !== null) {
            $this->setSlug((string) $data['slug']);
        }
        if (array_key_exists('code', $data)) {
            $this->setCode($data['code'] !== null ? (string) $data['code'] : null);
        }
        if (array_key_exists('capital', $data)) {
            $this->setCapital($data['capital'] !== null ? (string) $data['capital'] : null);
        }
        if (array_key_exists('short_description', $data)) {
            $this->setShortDescription($data['short_description'] !== null ? (string) $data['short_description'] : null);
        }
        if (array_key_exists('description', $data)) {
            $this->setDescription($data['description'] !== null ? (string) $data['description'] : null);
        }
        if (array_key_exists('cover_image', $data)) {
            $this->setCoverImage($data['cover_image'] !== null ? (string) $data['cover_image'] : null);
        }
        if (array_key_exists('gallery', $data)) {
            $this->setGallery($this->decodeJsonArray($data['gallery']));
        }
        if (array_key_exists('latitude', $data)) {
            $this->setLatitude($data['latitude'] !== null ? (float) $data['latitude'] : null);
        }
        if (array_key_exists('longitude', $data)) {
            $this->setLongitude($data['longitude'] !== null ? (float) $data['longitude'] : null);
        }
        if (array_key_exists('area_km2', $data)) {
            $this->setAreaKm2($data['area_km2'] !== null ? (float) $data['area_km2'] : null);
        }
        if (array_key_exists('population', $data)) {
            $this->setPopulation($data['population'] !== null ? (int) $data['population'] : null);
        }
        if (array_key_exists('climate', $data)) {
            $this->setClimate($data['climate'] !== null ? (string) $data['climate'] : null);
        }
        if (array_key_exists('best_season', $data)) {
            $this->setBestSeason($data['best_season'] !== null ? (string) $data['best_season'] : null);
        }
        if (array_key_exists('highlights', $data)) {
            $this->setHighlights($this->decodeJsonArray($data['highlights']));
        }
        if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
            $this->setSortOrder((int) $data['sort_order']);
        }
        if (array_key_exists('is_active', $data)) {
            $this->setIsActive((bool) $data['is_active']);
        }
        if (array_key_exists('is_featured', $data)) {
            $this->setIsFeatured((bool) $data['is_featured']);
        }
        if (array_key_exists('meta_title', $data)) {
            $this->setMetaTitle($data['meta_title'] !== null ? (string) $data['meta_title'] : null);
        }
        if (array_key_exists('meta_description', $data)) {
            $this->setMetaDescription($data['meta_description'] !== null ? (string) $data['meta_description'] : null);
        }
        if (array_key_exists('created_at', $data)) {
            $this->setCreatedAt($data['created_at'] !== null ? (string) $data['created_at'] : null);
        }
        if (array_key_exists('updated_at', $data)) {
            $this->setUpdatedAt($data['updated_at'] !== null ? (string) $data['updated_at'] : null);
        }
        if (isset($data['destinations']) && is_array($data['destinations'])) {
            $this->setDestinations($data['destinations']);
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

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): self
    {
        $this->code = $code;
        return $this;
    }

    public function getCapital(): ?string
    {
        return $this->capital;
    }

    public function setCapital(?string $capital): self
    {
        $this->capital = $capital;
        return $this;
    }

    public function getShortDescription(): ?string
    {
        return $this->short_description;
    }

    public function setShortDescription(?string $shortDescription): self
    {
        $this->short_description = $shortDescription;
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

    public function getCoverImage(): ?string
    {
        return $this->cover_image;
    }

    public function setCoverImage(?string $coverImage): self
    {
        $this->cover_image = $coverImage;
        return $this;
    }

    public function getGallery(): array
    {
        return $this->gallery;
    }

    public function setGallery(array $gallery): self
    {
        $this->gallery = $gallery;
        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): self
    {
        $this->latitude = $latitude;
        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): self
    {
        $this->longitude = $longitude;
        return $this;
    }

    public function getAreaKm2(): ?float
    {
        return $this->area_km2;
    }

    public function setAreaKm2(?float $areaKm2): self
    {
        $this->area_km2 = $areaKm2;
        return $this;
    }

    public function getPopulation(): ?int
    {
        return $this->population;
    }

    public function setPopulation(?int $population): self
    {
        $this->population = $population;
        return $this;
    }

    public function getClimate(): ?string
    {
        return $this->climate;
    }

    public function setClimate(?string $climate): self
    {
        $this->climate = $climate;
        return $this;
    }

    public function getBestSeason(): ?string
    {
        return $this->best_season;
    }

    public function setBestSeason(?string $bestSeason): self
    {
        $this->best_season = $bestSeason;
        return $this;
    }

    public function getHighlights(): array
    {
        return $this->highlights;
    }

    public function setHighlights(array $highlights): self
    {
        $this->highlights = $highlights;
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

    public function isFeatured(): bool
    {
        return $this->is_featured;
    }

    public function setIsFeatured(bool $isFeatured): self
    {
        $this->is_featured = $isFeatured;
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

    public function getDestinations(): array
    {
        return $this->destinations;
    }

    public function setDestinations(array $destinations): self
    {
        $this->destinations = $destinations;
        return $this;
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'code' => $this->code,
            'capital' => $this->capital,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'cover_image' => $this->cover_image,
            'gallery' => $this->gallery,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'area_km2' => $this->area_km2,
            'population' => $this->population,
            'climate' => $this->climate,
            'best_season' => $this->best_season,
            'highlights' => $this->highlights,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->destinations !== []) {
            $data['destinations'] = array_map(
                static fn ($destination): array => is_object($destination) && method_exists($destination, 'toArray')
                    ? $destination->toArray()
                    : (array) $destination,
                $this->destinations
            );
        }

        return $data;
    }
}
