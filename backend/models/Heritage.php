<?php

declare(strict_types=1);

class Heritage
{
    protected ?int $id = null;
    protected ?int $region_id = null;
    protected ?int $category_id = null;
    protected ?int $created_by = null;
    protected ?int $updated_by = null;
    protected string $title = '';
    protected string $slug = '';
    protected ?string $short_description = null;
    protected ?string $description = null;
    protected ?string $heritage_type = null;
    protected ?string $ethnic_group = null;
    protected ?string $historical_period = null;
    protected ?string $origin_location = null;
    protected ?string $unesco_status = null;
    protected ?int $unesco_year = null;
    protected ?string $cover_image = null;
    protected array $gallery = [];
    protected ?string $audio_url = null;
    protected ?string $video_url = null;
    protected ?float $latitude = null;
    protected ?float $longitude = null;
    protected ?string $significance = null;
    protected ?string $preservation_status = null;
    protected string $status = 'draft';
    protected bool $is_featured = false;
    protected int $views_count = 0;
    protected ?string $published_at = null;
    protected ?string $meta_title = null;
    protected ?string $meta_description = null;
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

    protected function hydrate(array $data): void
    {
        if (array_key_exists('id', $data)) {
            $this->setId($data['id'] !== null ? (int) $data['id'] : null);
        }
        if (array_key_exists('region_id', $data)) {
            $this->setRegionId($data['region_id'] !== null ? (int) $data['region_id'] : null);
        }
        if (array_key_exists('category_id', $data)) {
            $this->setCategoryId($data['category_id'] !== null ? (int) $data['category_id'] : null);
        }
        if (array_key_exists('created_by', $data)) {
            $this->setCreatedBy($data['created_by'] !== null ? (int) $data['created_by'] : null);
        }
        if (array_key_exists('updated_by', $data)) {
            $this->setUpdatedBy($data['updated_by'] !== null ? (int) $data['updated_by'] : null);
        }
        if (array_key_exists('title', $data) && $data['title'] !== null) {
            $this->setTitle((string) $data['title']);
        } elseif (array_key_exists('name', $data) && $data['name'] !== null) {
            $this->setTitle((string) $data['name']);
        }
        if (array_key_exists('slug', $data) && $data['slug'] !== null) {
            $this->setSlug((string) $data['slug']);
        }
        if (array_key_exists('short_description', $data)) {
            $this->setShortDescription($data['short_description'] !== null ? (string) $data['short_description'] : null);
        }
        if (array_key_exists('description', $data)) {
            $this->setDescription($data['description'] !== null ? (string) $data['description'] : null);
        }
        if (array_key_exists('heritage_type', $data)) {
            $this->setHeritageType($data['heritage_type'] !== null ? (string) $data['heritage_type'] : null);
        }
        if (array_key_exists('ethnic_group', $data)) {
            $this->setEthnicGroup($data['ethnic_group'] !== null ? (string) $data['ethnic_group'] : null);
        }
        if (array_key_exists('historical_period', $data)) {
            $this->setHistoricalPeriod($data['historical_period'] !== null ? (string) $data['historical_period'] : null);
        }
        if (array_key_exists('origin_location', $data)) {
            $this->setOriginLocation($data['origin_location'] !== null ? (string) $data['origin_location'] : null);
        }
        if (array_key_exists('unesco_status', $data)) {
            $this->setUnescoStatus($data['unesco_status'] !== null ? (string) $data['unesco_status'] : null);
        }
        if (array_key_exists('unesco_year', $data)) {
            $this->setUnescoYear($data['unesco_year'] !== null ? (int) $data['unesco_year'] : null);
        }
        if (array_key_exists('cover_image', $data)) {
            $this->setCoverImage($data['cover_image'] !== null ? (string) $data['cover_image'] : null);
        }
        if (array_key_exists('gallery', $data)) {
            $this->setGallery($this->decodeJsonArray($data['gallery']));
        }
        if (array_key_exists('audio_url', $data)) {
            $this->setAudioUrl($data['audio_url'] !== null ? (string) $data['audio_url'] : null);
        }
        if (array_key_exists('video_url', $data)) {
            $this->setVideoUrl($data['video_url'] !== null ? (string) $data['video_url'] : null);
        }
        if (array_key_exists('latitude', $data)) {
            $this->setLatitude($data['latitude'] !== null ? (float) $data['latitude'] : null);
        }
        if (array_key_exists('longitude', $data)) {
            $this->setLongitude($data['longitude'] !== null ? (float) $data['longitude'] : null);
        }
        if (array_key_exists('significance', $data)) {
            $this->setSignificance($data['significance'] !== null ? (string) $data['significance'] : null);
        }
        if (array_key_exists('preservation_status', $data)) {
            $this->setPreservationStatus($data['preservation_status'] !== null ? (string) $data['preservation_status'] : null);
        }
        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $this->setStatus((string) $data['status']);
        }
        if (array_key_exists('is_featured', $data)) {
            $this->setIsFeatured((bool) $data['is_featured']);
        }
        if (array_key_exists('views_count', $data) && $data['views_count'] !== null) {
            $this->setViewsCount((int) $data['views_count']);
        }
        if (array_key_exists('published_at', $data)) {
            $this->setPublishedAt($data['published_at'] !== null ? (string) $data['published_at'] : null);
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

    public function getRegionId(): ?int
    {
        return $this->region_id;
    }

    public function setRegionId(?int $regionId): self
    {
        $this->region_id = $regionId;
        return $this;
    }

    public function getCategoryId(): ?int
    {
        return $this->category_id;
    }

    public function setCategoryId(?int $categoryId): self
    {
        $this->category_id = $categoryId;
        return $this;
    }

    public function getCreatedBy(): ?int
    {
        return $this->created_by;
    }

    public function setCreatedBy(?int $createdBy): self
    {
        $this->created_by = $createdBy;
        return $this;
    }

    public function getUpdatedBy(): ?int
    {
        return $this->updated_by;
    }

    public function setUpdatedBy(?int $updatedBy): self
    {
        $this->updated_by = $updatedBy;
        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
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

    public function getHeritageType(): ?string
    {
        return $this->heritage_type;
    }

    public function setHeritageType(?string $heritageType): self
    {
        $this->heritage_type = $heritageType;
        return $this;
    }

    public function getEthnicGroup(): ?string
    {
        return $this->ethnic_group;
    }

    public function setEthnicGroup(?string $ethnicGroup): self
    {
        $this->ethnic_group = $ethnicGroup;
        return $this;
    }

    public function getHistoricalPeriod(): ?string
    {
        return $this->historical_period;
    }

    public function setHistoricalPeriod(?string $historicalPeriod): self
    {
        $this->historical_period = $historicalPeriod;
        return $this;
    }

    public function getOriginLocation(): ?string
    {
        return $this->origin_location;
    }

    public function setOriginLocation(?string $originLocation): self
    {
        $this->origin_location = $originLocation;
        return $this;
    }

    public function getUnescoStatus(): ?string
    {
        return $this->unesco_status;
    }

    public function setUnescoStatus(?string $unescoStatus): self
    {
        $this->unesco_status = $unescoStatus;
        return $this;
    }

    public function getUnescoYear(): ?int
    {
        return $this->unesco_year;
    }

    public function setUnescoYear(?int $unescoYear): self
    {
        $this->unesco_year = $unescoYear;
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

    public function getAudioUrl(): ?string
    {
        return $this->audio_url;
    }

    public function setAudioUrl(?string $audioUrl): self
    {
        $this->audio_url = $audioUrl;
        return $this;
    }

    public function getVideoUrl(): ?string
    {
        return $this->video_url;
    }

    public function setVideoUrl(?string $videoUrl): self
    {
        $this->video_url = $videoUrl;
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

    public function getSignificance(): ?string
    {
        return $this->significance;
    }

    public function setSignificance(?string $significance): self
    {
        $this->significance = $significance;
        return $this;
    }

    public function getPreservationStatus(): ?string
    {
        return $this->preservation_status;
    }

    public function setPreservationStatus(?string $preservationStatus): self
    {
        $this->preservation_status = $preservationStatus;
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

    public function isFeatured(): bool
    {
        return $this->is_featured;
    }

    public function setIsFeatured(bool $isFeatured): self
    {
        $this->is_featured = $isFeatured;
        return $this;
    }

    public function getViewsCount(): int
    {
        return $this->views_count;
    }

    public function setViewsCount(int $viewsCount): self
    {
        $this->views_count = $viewsCount;
        return $this;
    }

    public function getPublishedAt(): ?string
    {
        return $this->published_at;
    }

    public function setPublishedAt(?string $publishedAt): self
    {
        $this->published_at = $publishedAt;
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

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'region_id' => $this->region_id,
            'category_id' => $this->category_id,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'title' => $this->title,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'heritage_type' => $this->heritage_type,
            'ethnic_group' => $this->ethnic_group,
            'historical_period' => $this->historical_period,
            'origin_location' => $this->origin_location,
            'unesco_status' => $this->unesco_status,
            'unesco_year' => $this->unesco_year,
            'cover_image' => $this->cover_image,
            'gallery' => $this->gallery,
            'audio_url' => $this->audio_url,
            'video_url' => $this->video_url,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'significance' => $this->significance,
            'preservation_status' => $this->preservation_status,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'views_count' => $this->views_count,
            'published_at' => $this->published_at,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
