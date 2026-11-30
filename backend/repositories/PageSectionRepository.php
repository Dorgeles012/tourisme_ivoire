<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class PageSectionRepository extends BaseRepository
{
    public function __construct() { parent::__construct('page_sections'); }

    public function findByPage(int $pageId): array
    {
        $stmt = $this->db()->prepare("SELECT * FROM page_sections WHERE page_id = :pid ORDER BY display_order ASC");
        $stmt->execute(['pid' => $pageId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'page_id', 'title', 'type', 'display_order', 'is_active', 'created_at'];
    }
}

