<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class HeritageRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('heritage');
    }

    public function search(string $query, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare(
            "SELECT * FROM heritage WHERE (name LIKE :q OR short_description LIKE :q) AND status = 'published' ORDER BY name ASC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':q', "%{$query}%");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $data = ['status' => $status];
        if ($status === 'published') $data['published_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'slug', 'status', 'region_id', 'historical_period', 'created_at'];
    }
}

