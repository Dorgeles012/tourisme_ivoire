<?php

declare(strict_types=1);

class TouristSite
{
    protected ?int $id = null;
    protected ?int $destination_id = null;
    protected ?int $region_id = null;
    protected ?int $category_id = null;
    protected ?int $created_by = null;
    protected ?int $updated_by = null;
    protected string $name = '';
    protected string $slug = '';
    protected ?string $short_description = null;
    protected ?string $description = null;
    protected ?string $site_type = null;
    protected ?string $cover_image = null;
    protected array $gallery = [];
    protected ?float $latitude = null;
    protected ?float $longitude = null;
    protected ?string $address = null;
    protected ?string $opening_hours = null;
    protected ?string $entry_fee = null;
    protected ?string $contact_phone = null;
    protected ?string $contact_email = null;
    protected ?string $website = null;
    protected ?string $accessibility_info = null;
    protected array $amenities = [];
    protected string $status = 'draft';
    protected bool $is_featured = false;
    protected bool $is_unesco = false;
    protected int $views_count = 0;
    protected ?float $rating = null;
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
        if (array_key_exists('destination_id', $data)) {
            $this->setDestinationId($data['destination_id'] !== null ? (int) $data['destination_id'] : null);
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
        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $this->setName((string) $data['name']);
        } elseif (array_key_exists('title', $data) && $data['title'] !== null) {
            $this->setName((string) $data['title']);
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
        if (array_key_exists('site_type', $data)) {
            $this->setSiteType($data['site_type'] !== null ? (string) $data['site_type'] : null);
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
        if (array_key_exists('address', $data)) {
            $this->setAddress($data['address'] !== null ? (string) $data['address'] : null);
        }
        if (array_key_exists('opening_hours', $data)) {
            $this->setOpeningHours($data['opening_hours'] !== null ? (string) $data['opening_hours'] : null);
        }
        if (array_key_exists('entry_fee', $data)) {
            $this->setEntryFee($data['entry_fee'] !== null ? (string) $data['entry_fee'] : null);
        }
        if (array_key_exists('contact_phone', $data)) {
            $this->setContactPhone($data['contact_phone'] !== null ? (string) $data['contact_phone'] : null);
        }
        if (array_key_exists('contact_email', $data)) {
            $this->setContactEmail($data['contact_email'] !== null ? (string) $data['contact_email'] : null);
        }
        if (array_key_exists('website', $data)) {
            $this->setWebsite($data['website'] !== null ? (string) $data['website'] : null);
        }
        if (array_key_exists('accessibility_info', $data)) {
            $this->setAccessibilityInfo($data['accessibility_info'] !== null ? (string) $data['accessibility_info'] : null);
        }
        if (array_key_exists('amenities', $data)) {
            $this->setAmenities($this->decodeJsonArray($data['amenities']));
        }
        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $this->setStatus((string) $data['status']);
        }
        if (array_key_exists('is_featured', $data)) {
            $this->setIsFeatured((bool) $data['is_featured']);
        }
        if (array_key_exists('is_unesco', $data)) {
            $this->setIsUnesco((bool) $data['is_unesco']);
        }
        if (array_key_exists('views_count', $data) && $data['views_count'] !== null) {
            $this->setViewsCount((int) $data['views_count']);
        }
        if (array_key_exists('rating', $data)) {
            $this->setRating($data['rating'] !== null ? (float) $data['rating'] : null);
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

    public function getDestinationId(): ?int
    {
        return $this->destination_id;
    }

    public function setDestinationId(?int $destinationId): self
    {
        $this->destination_id = $destinationId;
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

    public function getSiteType(): ?string
    {
        return $this->site_type;
    }

    public function setSiteType(?string $siteType): self
    {
        $this->site_type = $siteType;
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

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): self
    {
        $this->address = $address;
        return $this;
    }

    public function getOpeningHours(): ?string
    {
        return $this->opening_hours;
    }

    public function setOpeningHours(?string $openingHours): self
    {
        $this->opening_hours = $openingHours;
        return $this;
    }

    public function getEntryFee(): ?string
    {
        return $this->entry_fee;
    }

    public function setEntryFee(?string $entryFee): self
    {
        $this->entry_fee = $entryFee;
        return $this;
    }

    public function getContactPhone(): ?string
    {
        return $this->contact_phone;
    }

    public function setContactPhone(?string $contactPhone): self
    {
        $this->contact_phone = $contactPhone;
        return $this;
    }

    public function getContactEmail(): ?string
    {
        return $this->contact_email;
    }

    public function setContactEmail(?string $contactEmail): self
    {
        $this->contact_email = $contactEmail;
        return $this;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): self
    {
        $this->website = $website;
        return $this;
    }

    public function getAccessibilityInfo(): ?string
    {
        return $this->accessibility_info;
    }

    public function setAccessibilityInfo(?string $accessibilityInfo): self
    {
        $this->accessibility_info = $accessibilityInfo;
        return $this;
    }

    public function getAmenities(): array
    {
        return $this->amenities;
    }

    public function setAmenities(array $amenities): self
    {
        $this->amenities = $amenities;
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

    public function isUnesco(): bool
    {
        return $this->is_unesco;
    }

    public function setIsUnesco(bool $isUnesco): self
    {
        $this->is_unesco = $isUnesco;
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

    public function getRating(): ?float
    {
        return $this->rating;
    }

    public function setRating(?float $rating): self
    {
        $this->rating = $rating;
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
            'destination_id' => $this->destination_id,
            'region_id' => $this->region_id,
            'category_id' => $this->category_id,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'site_type' => $this->site_type,
            'cover_image' => $this->cover_image,
            'gallery' => $this->gallery,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'address' => $this->address,
            'opening_hours' => $this->opening_hours,
            'entry_fee' => $this->entry_fee,
            'contact_phone' => $this->contact_phone,
            'contact_email' => $this->contact_email,
            'website' => $this->website,
            'accessibility_info' => $this->accessibility_info,
            'amenities' => $this->amenities,
            'status' => $this->status,
            'is_featured' => $this->is_featured,
            'is_unesco' => $this->is_unesco,
            'views_count' => $this->views_count,
            'rating' => $this->rating,
            'published_at' => $this->published_at,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
