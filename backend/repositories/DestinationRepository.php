<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class DestinationRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('destinations');
    }

    public function findByRegion(int $regionId, int $page = 1, int $perPage = 15): array
    {
        return $this->findAll(['region_id' => $regionId], $page, $perPage);
    }

    public function findByCategory(int $categoryId, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare(
            "SELECT d.* FROM destinations d
             INNER JOIN category_content cc ON d.id = cc.content_id AND cc.content_type = 'destination'
             WHERE cc.category_id = :cat_id AND d.status = 'published'
             ORDER BY d.created_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':cat_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search(string $query, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare(
            "SELECT d.*, r.name as region_name FROM destinations d 
             LEFT JOIN regions r ON d.region_id = r.id
             WHERE (d.name LIKE :query OR d.short_description LIKE :query OR d.description LIKE :query) 
             AND d.status = 'published'
             ORDER BY d.name ASC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':query', "%{$query}%");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            "SELECT d.*, r.name as region_name, r.slug as region_slug
             FROM destinations d
             LEFT JOIN regions r ON d.region_id = r.id
             WHERE d.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $dest = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$dest) return null;

        // Get categories
        $catStmt = $this->db()->prepare(
            "SELECT c.* FROM categories c 
             INNER JOIN category_content cc ON c.id = cc.category_id 
             WHERE cc.content_type = 'destination' AND cc.content_id = :id"
        );
        $catStmt->execute(['id' => $id]);
        $dest['categories'] = $catStmt->fetchAll(PDO::FETCH_ASSOC);

        // Get media
        $mediaStmt = $this->db()->prepare(
            "SELECT m.* FROM media m 
             INNER JOIN content_media cm ON m.id = cm.media_id 
             WHERE cm.content_type = 'destination' AND cm.content_id = :id
             ORDER BY cm.display_order ASC"
        );
        $mediaStmt->execute(['id' => $id]);
        $dest['media'] = $mediaStmt->fetchAll(PDO::FETCH_ASSOC);

        return $dest;
    }

    public function findByStatus(string $status, int $page = 1, int $perPage = 15): array
    {
        return $this->findAll(['status' => $status], $page, $perPage);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $data = ['status' => $status];
        if ($status === 'published') {
            $data['published_at'] = date('Y-m-d H:i:s');
        }
        return $this->update($id, $data);
    }

    public function findScheduledForPublish(): array
    {
        $stmt = $this->db()->prepare(
            "SELECT * FROM destinations WHERE status = 'scheduled' AND scheduled_at <= NOW()"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function buildWhereConditions(array $filters, array &$params): string
    {
        $conditions = [];
        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') continue;
            if ($key === 'search') {
                $conditions[] = "(name LIKE :search OR short_description LIKE :search)";
                $params[':search'] = "%{$value}%";
            } elseif ($key === 'status') {
                $conditions[] = "status = :status";
                $params[':status'] = $value;
            } elseif ($key === 'region_id') {
                $conditions[] = "region_id = :region_id";
                $params[':region_id'] = (int) $value;
            } else {
                $conditions[] = "{$key} = :{$key}";
                $params[":{$key}"] = $value;
            }
        }
        return implode(' AND ', $conditions);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'slug', 'status', 'region_id', 'created_at', 'updated_at', 'published_at'];
    }
}

