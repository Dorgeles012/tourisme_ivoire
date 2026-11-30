<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class MediaRepository extends BaseRepository
{
    public function __construct() { parent::__construct('media'); }

    public function findByGallery(int $galleryId): array
    {
        $stmt = $this->db()->prepare("SELECT * FROM media WHERE gallery_id = :gid ORDER BY created_at DESC");
        $stmt->execute(['gid' => $galleryId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByType(string $mimePrefix, int $page = 1, int $perPage = 30): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare("SELECT * FROM media WHERE mime_type LIKE :mime ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':mime', "{$mimePrefix}%");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findUnused(): array
    {
        $stmt = $this->db()->prepare(
            "SELECT m.* FROM media m 
             LEFT JOIN content_media cm ON m.id = cm.media_id 
             LEFT JOIN carousel_slides cs ON m.url = cs.image
             WHERE cm.id IS NULL AND cs.id IS NULL
             ORDER BY m.created_at DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findUsageCount(int $id): int
    {
        $stmt = $this->db()->prepare("SELECT COUNT(*) as cnt FROM content_media WHERE media_id = :id");
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'filename', 'original_name', 'mime_type', 'size', 'gallery_id', 'created_at'];
    }
}

