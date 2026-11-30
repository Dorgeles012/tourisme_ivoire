<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class CarouselSlideRepository extends BaseRepository
{
    public function __construct() { parent::__construct('carousel_slides'); }

    public function findByCarousel(int $carouselId): array
    {
        $stmt = $this->db()->prepare("SELECT * FROM carousel_slides WHERE carousel_id = :cid ORDER BY display_order ASC");
        $stmt->execute(['cid' => $carouselId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'carousel_id', 'title', 'display_order', 'is_active', 'created_at'];
    }
}

