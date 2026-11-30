<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class FavoriteRepository extends BaseRepository
{
    public function __construct() { parent::__construct('favorites'); }

    public function findByUser(int $userId, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare("SELECT * FROM favorites WHERE user_id = :uid ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isFavorited(int $userId, string $contentType, int $contentId): bool
    {
        $stmt = $this->db()->prepare("SELECT 1 FROM favorites WHERE user_id = :uid AND content_type = :type AND content_id = :cid LIMIT 1");
        $stmt->execute(['uid' => $userId, 'type' => $contentType, 'cid' => $contentId]);
        return $stmt->fetch() !== false;
    }

    public function toggle(int $userId, string $contentType, int $contentId): bool
    {
        if ($this->isFavorited($userId, $contentType, $contentId)) {
            $stmt = $this->db()->prepare("DELETE FROM favorites WHERE user_id = :uid AND content_type = :type AND content_id = :cid");
            $stmt->execute(['uid' => $userId, 'type' => $contentType, 'cid' => $contentId]);
            return false; // removed
        }
        $this->create(['user_id' => $userId, 'content_type' => $contentType, 'content_id' => $contentId]);
        return true; // added
    }
}

