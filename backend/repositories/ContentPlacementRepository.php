<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class ContentPlacementRepository extends BaseRepository
{
    public function __construct() { parent::__construct('content_placements'); }

    public function findByPlatformAndPage(string $platform, int $pageId): array
    {
        $stmt = $this->db()->prepare(
            "SELECT cp.*, ps.title as section_title FROM content_placements cp 
             LEFT JOIN page_sections ps ON cp.section_id = ps.id
             WHERE (cp.platform = :platform OR cp.platform = 'both') AND cp.page_id = :pid AND cp.is_active = 1
             ORDER BY cp.position ASC"
        );
        $stmt->execute(['platform' => $platform, 'pid' => $pageId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByContent(string $contentType, int $contentId): array
    {
        $stmt = $this->db()->prepare("SELECT * FROM content_placements WHERE content_type = :type AND content_id = :cid ORDER BY platform, page_id");
        $stmt->execute(['type' => $contentType, 'cid' => $contentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'platform', 'page_id', 'section_id', 'content_type', 'position', 'is_active', 'created_at'];
    }
}

