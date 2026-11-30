<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class TouristSiteRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('tourist_sites');
    }

    public function findByRegion(int $regionId, int $page = 1, int $perPage = 15): array
    {
        return $this->findAll(['region_id' => $regionId], $page, $perPage);
    }

    public function findByCategory(int $categoryId, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare(
            "SELECT ts.* FROM tourist_sites ts
             INNER JOIN category_content cc ON ts.id = cc.content_id AND cc.content_type = 'tourist_site'
             WHERE cc.category_id = :cat_id AND ts.status = 'published'
             ORDER BY ts.created_at DESC LIMIT :limit OFFSET :offset"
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
            "SELECT ts.*, r.name as region_name FROM tourist_sites ts
             LEFT JOIN regions r ON ts.region_id = r.id
             WHERE (ts.name LIKE :q OR ts.short_description LIKE :q) AND ts.status = 'published'
             ORDER BY ts.name ASC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':q', "%{$query}%");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            "SELECT ts.*, r.name as region_name FROM tourist_sites ts LEFT JOIN regions r ON ts.region_id = r.id WHERE ts.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $site = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$site) return null;

        $catStmt = $this->db()->prepare("SELECT c.* FROM categories c INNER JOIN category_content cc ON c.id = cc.category_id WHERE cc.content_type = 'tourist_site' AND cc.content_id = :id");
        $catStmt->execute(['id' => $id]);
        $site['categories'] = $catStmt->fetchAll(PDO::FETCH_ASSOC);

        $mediaStmt = $this->db()->prepare("SELECT m.* FROM media m INNER JOIN content_media cm ON m.id = cm.media_id WHERE cm.content_type = 'tourist_site' AND cm.content_id = :id ORDER BY cm.display_order ASC");
        $mediaStmt->execute(['id' => $id]);
        $site['media'] = $mediaStmt->fetchAll(PDO::FETCH_ASSOC);

        return $site;
    }

    public function updateStatus(int $id, string $status): bool
    {
        $data = ['status' => $status];
        if ($status === 'published') $data['published_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'slug', 'status', 'region_id', 'created_at', 'updated_at', 'published_at'];
    }
}

