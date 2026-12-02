<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class ActivityLogRepository extends BaseRepository
{
    public function __construct() { parent::__construct('activity_logs'); }

    public function log(int $userId, string $action, string $entityType, ?int $entityId = null, ?array $oldValues = null, ?array $newValues = null): int
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO activity_logs
                (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent)
             VALUES
                (:user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip_address, :user_agent)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);

        return (int) $this->db()->lastInsertId();
    }

    public function findByEntity(string $entityType, int $entityId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT al.*, u.first_name, u.last_name FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id 
             WHERE al.entity_type = :type AND al.entity_id = :eid ORDER BY al.created_at DESC"
        );
        $stmt->execute(['type' => $entityType, 'eid' => $entityId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findRecent(int $limit = 50): array
    {
        $stmt = $this->db()->prepare(
            "SELECT al.*, u.first_name, u.last_name FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'user_id', 'action', 'entity_type', 'created_at'];
    }
}

