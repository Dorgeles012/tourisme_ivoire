<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class GalleryRepository extends BaseRepository
{
    public function __construct() { parent::__construct('galleries'); }

    public function findWithMedia(int $id): ?array
    {
        $gallery = $this->findById($id);
        if (!$gallery) return null;
        $stmt = $this->db()->prepare("SELECT * FROM media WHERE gallery_id = :id ORDER BY created_at DESC");
        $stmt->execute(['id' => $id]);
        $gallery['media'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $gallery;
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'slug', 'type', 'is_active', 'created_at'];
    }
}

