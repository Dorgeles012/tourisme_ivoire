<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class PublicationHistoryRepository extends BaseRepository
{
    public function __construct() { parent::__construct('publication_history'); }

    public function findByContent(string $contentType, int $contentId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT ph.*, u.first_name, u.last_name FROM publication_history ph 
             LEFT JOIN users u ON ph.user_id = u.id 
             WHERE ph.content_type = :type AND ph.content_id = :cid ORDER BY ph.created_at DESC"
        );
        $stmt->execute(['type' => $contentType, 'cid' => $contentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function logChange(string $contentType, int $contentId, string $action, ?string $oldStatus, string $newStatus, int $userId, ?string $notes = null): int
    {
        return $this->create([
            'content_type' => $contentType,
            'content_id' => $contentId,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'user_id' => $userId,
            'notes' => $notes,
        ]);
    }
}

