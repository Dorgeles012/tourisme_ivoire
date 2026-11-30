<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class RegionRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('regions');
    }

    public function findWithStats(): array
    {
        $stmt = $this->db()->prepare(
            "SELECT r.*, 
                (SELECT COUNT(*) FROM destinations WHERE region_id = r.id AND status = 'published') as destinations_count,
                (SELECT COUNT(*) FROM tourist_sites WHERE region_id = r.id AND status = 'published') as tourist_sites_count
             FROM regions r
             WHERE r.is_active = 1
             ORDER BY r.display_order ASC, r.name ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findWithDestinations(int $id): ?array
    {
        $region = $this->findById($id);
        if (!$region) return null;

        $destStmt = $this->db()->prepare("SELECT * FROM destinations WHERE region_id = :id AND status = 'published' ORDER BY name ASC LIMIT 20");
        $destStmt->execute(['id' => $id]);
        $region['destinations'] = $destStmt->fetchAll(PDO::FETCH_ASSOC);

        $siteStmt = $this->db()->prepare("SELECT * FROM tourist_sites WHERE region_id = :id AND status = 'published' ORDER BY name ASC LIMIT 20");
        $siteStmt->execute(['id' => $id]);
        $region['tourist_sites'] = $siteStmt->fetchAll(PDO::FETCH_ASSOC);

        return $region;
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'slug', 'display_order', 'is_active', 'created_at'];
    }
}

