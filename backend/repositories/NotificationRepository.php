<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class NotificationRepository extends BaseRepository
{
    public function __construct() { parent::__construct('notifications'); }

    public function findByUser(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare("SELECT * FROM notifications WHERE user_id = :uid OR user_id IS NULL ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markAsRead(int $id, int $userId): bool
    {
        $stmt = $this->db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND (user_id = :uid OR user_id IS NULL)');
        return $stmt->execute([':id' => $id, ':uid' => $userId]);
    }

    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db()->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
        return $stmt->execute(['uid' => $userId]);
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db()->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE (user_id = :uid OR user_id IS NULL) AND is_read = 0");
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
    }
}

