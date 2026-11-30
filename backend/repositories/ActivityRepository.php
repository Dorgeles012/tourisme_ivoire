<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class ActivityRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('activities');
    }

    public function search(string $query, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare(
            "SELECT * FROM activities WHERE (name LIKE :q OR short_description LIKE :q) AND status = 'published' ORDER BY name ASC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':q', "%{$query}%");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db()->prepare("SELECT a.*, r.name as region_name FROM activities a LEFT JOIN regions r ON a.region_id = r.id WHERE a.id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$activity) return null;

        $catStmt = $this->db()->prepare("SELECT c.* FROM categories c INNER JOIN category_content cc ON c.id = cc.category_id WHERE cc.content_type = 'activity' AND cc.content_id = :id");
        $catStmt->execute(['id' => $id]);
        $activity['categories'] = $catStmt->fetchAll(PDO::FETCH_ASSOC);

        return $activity;
    }

    public function updateStatus(int $id, string $status): bool
    {
        $data = ['status' => $status];
        if ($status === 'published') $data['published_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'slug', 'status', 'region_id', 'difficulty', 'created_at', 'updated_at'];
    }
}

