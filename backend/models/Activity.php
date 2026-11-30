<?php

declare(strict_types=1);

class Activity
{
    protected ?int $id = null;
    protected ?int $destination_id = null;
    protected ?int $tourist_site_id = null;
    protected ?int $region_id = null;
    protected ?int $category_id = null;
    protected ?int $created_by = null;
    protected ?int $updated_by = null;
    protected string $name = '';
    protected string $slug = '';
    protected ?string $short_description = null;
    protected ?string $description = null;
    protected ?string $activity_type = null;
    protected ?string $duration = null;
    protected ?string $difficulty_level = null;
    protected ?string $price_range = null;
    protected ?float $min_price = null;
    protected ?float $max_price = null;
    protected string $currency = 'XOF';
    protected ?string $cover_image = null;
    protected array $gallery = [];
    protected ?float $latitude = null;
    protected ?float $longitude = null;
    protected ?string $location_name = null;
    protected array $included_items = [];
    protected array $requirements = [];
    protected ?string $best_season = null;
    protected ?string $contact_info = null;
    protected ?string $booking_url = null;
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
        if (array_key_exists('destination_id', $data)) {
            $this->setDestinationId($data['destination_id'] !== null ? (int) $data['destination_id'] : null);
        }
        if (array_key_exists('tourist_site_id', $data)) {
            $this->setTouristSiteId($data['tourist_site_id'] !== null ? (int) $data['tourist_site_id'] : null);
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
        if (array_key_exists('activity_type', $data)) {
            $this->setActivityType($data['activity_type'] !== null ? (string) $data['activity_type'] : null);
        }
        if (array_key_exists('duration', $data)) {
            $this->setDuration($data['duration'] !== null ? (string) $data['duration'] : null);
        }
        if (array_key_exists('difficulty_level', $data)) {
            $this->setDifficultyLevel($data['difficulty_level'] !== null ? (string) $data['difficulty_level'] : null);
        }
        if (array_key_exists('price_range', $data)) {
            $this->setPriceRange($data['price_range'] !== null ? (string) $data['price_range'] : null);
        }
        if (array_key_exists('min_price', $data)) {
            $this->setMinPrice($data['min_price'] !== null ? (float) $data['min_price'] : null);
        }
        if (array_key_exists('max_price', $data)) {
            $this->setMaxPrice($data['max_price'] !== null ? (float) $data['max_price'] : null);
        }
        if (array_key_exists('currency', $data) && $data['currency'] !== null) {
            $this->setCurrency((string) $data['currency']);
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
        if (array_key_exists('location_name', $data)) {
            $this->setLocationName($data['location_name'] !== null ? (string) $data['location_name'] : null);
        }
        if (array_key_exists('included_items', $data)) {
            $this->setIncludedItems($this->decodeJsonArray($data['included_items']));
        }
        if (array_key_exists('requirements', $data)) {
            $this->setRequirements($this->decodeJsonArray($data['requirements']));
        }
        if (array_key_exists('best_season', $data)) {
            $this->setBestSeason($data['best_season'] !== null ? (string) $data['best_season'] : null);
        }
        if (array_key_exists('contact_info', $data)) {
            $this->setContactInfo($data['contact_info'] !== null ? (string) $data['contact_info'] : null);
        }
        if (array_key_exists('booking_url', $data)) {
            $this->setBookingUrl($data['booking_url'] !== null ? (string) $data['booking_url'] : null);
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

    public function getDestinationId(): ?int
    {
        return $this->destination_id;
    }

    public function setDestinationId(?int $destinationId): self
    {
        $this->destination_id = $destinationId;
        return $this;
    }

    public function getTouristSiteId(): ?int
    {
        return $this->tourist_site_id;
    }

    public function setTouristSiteId(?int $touristSiteId): self
    {
        $this->tourist_site_id = $touristSiteId;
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

    public function getActivityType(): ?string
    {
        return $this->activity_type;
    }

    public function setActivityType(?string $activityType): self
    {
        $this->activity_type = $activityType;
        return $this;
    }

    public function getDuration(): ?string
    {
        return $this->duration;
    }

    public function setDuration(?string $duration): self
    {
        $this->duration = $duration;
        return $this;
    }

    public function getDifficultyLevel(): ?string
    {
        return $this->difficulty_level;
    }

    public function setDifficultyLevel(?string $difficultyLevel): self
    {
        $this->difficulty_level = $difficultyLevel;
        return $this;
    }

    public function getPriceRange(): ?string
    {
        return $this->price_range;
    }

    public function setPriceRange(?string $priceRange): self
    {
        $this->price_range = $priceRange;
        return $this;
    }

    public function getMinPrice(): ?float
    {
        return $this->min_price;
    }

    public function setMinPrice(?float $minPrice): self
    {
        $this->min_price = $minPrice;
        return $this;
    }

    public function getMaxPrice(): ?float
    {
        return $this->max_price;
    }

    public function setMaxPrice(?float $maxPrice): self
    {
        $this->max_price = $maxPrice;
        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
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

    public function getLocationName(): ?string
    {
        return $this->location_name;
    }

    public function setLocationName(?string $locationName): self
    {
        $this->location_name = $locationName;
        return $this;
    }

    public function getIncludedItems(): array
    {
        return $this->included_items;
    }

    public function setIncludedItems(array $includedItems): self
    {
        $this->included_items = $includedItems;
        return $this;
    }

    public function getRequirements(): array
    {
        return $this->requirements;
    }

    public function setRequirements(array $requirements): self
    {
        $this->requirements = $requirements;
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

    public function getContactInfo(): ?string
    {
        return $this->contact_info;
    }

    public function setContactInfo(?string $contactInfo): self
    {
        $this->contact_info = $contactInfo;
        return $this;
    }

    public function getBookingUrl(): ?string
    {
        return $this->booking_url;
    }

    public function setBookingUrl(?string $bookingUrl): self
    {
        $this->booking_url = $bookingUrl;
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
            'destination_id' => $this->destination_id,
            'tourist_site_id' => $this->tourist_site_id,
            'region_id' => $this->region_id,
            'category_id' => $this->category_id,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'activity_type' => $this->activity_type,
            'duration' => $this->duration,
            'difficulty_level' => $this->difficulty_level,
            'price_range' => $this->price_range,
            'min_price' => $this->min_price,
            'max_price' => $this->max_price,
            'currency' => $this->currency,
            'cover_image' => $this->cover_image,
            'gallery' => $this->gallery,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'location_name' => $this->location_name,
            'included_items' => $this->included_items,
            'requirements' => $this->requirements,
            'best_season' => $this->best_season,
            'contact_info' => $this->contact_info,
            'booking_url' => $this->booking_url,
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
