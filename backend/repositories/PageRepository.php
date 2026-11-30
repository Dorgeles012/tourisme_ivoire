<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class PageRepository extends BaseRepository
{
    public function __construct() { parent::__construct('pages'); }

    public function findWithSections(int $id): ?array
    {
        $page = $this->findById($id);
        if (!$page) return null;
        $stmt = $this->db()->prepare("SELECT * FROM page_sections WHERE page_id = :id AND is_active = 1 ORDER BY display_order ASC");
        $stmt->execute(['id' => $id]);
        $page['sections'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $page;
    }

    public function findBySlugWithSections(string $slug): ?array
    {
        $page = $this->findBySlug($slug);
        if (!$page) return null;
        $stmt = $this->db()->prepare("SELECT * FROM page_sections WHERE page_id = :id AND is_active = 1 ORDER BY display_order ASC");
        $stmt->execute(['id' => $page['id']]);
        $page['sections'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $page;
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'title', 'slug', 'display_order', 'is_active', 'created_at'];
    }
}

