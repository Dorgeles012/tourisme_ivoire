<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class CarouselRepository extends BaseRepository
{
    public function __construct() { parent::__construct('carousels'); }

    public function findWithSlides(int $id): ?array
    {
        $carousel = $this->findById($id);
        if (!$carousel) return null;
        $stmt = $this->db()->prepare(
            "SELECT * FROM carousel_slides WHERE carousel_id = :id AND is_active = 1 
             AND (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW())
             ORDER BY display_order ASC"
        );
        $stmt->execute(['id' => $id]);
        $carousel['slides'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $carousel;
    }

    public function findBySlugWithSlides(string $slug): ?array
    {
        $carousel = $this->findBySlug($slug);
        if (!$carousel) return null;
        return $this->findWithSlides((int) $carousel['id']);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'slug', 'is_active', 'created_at'];
    }
}

