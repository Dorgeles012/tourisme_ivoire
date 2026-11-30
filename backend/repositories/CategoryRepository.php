<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class CategoryRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('categories');
    }

    public function findByModule(string $module, bool $activeOnly = false): array
    {
        $sql = "SELECT * FROM categories WHERE module = :module";
        $params = ['module' => $module];
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY display_order ASC, name ASC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findWithContentCount(string $module = '', bool $activeOnly = false): array
    {
        $sql = "SELECT c.*, COALESCE(cc.content_count, 0) as content_count 
                FROM categories c 
                LEFT JOIN (SELECT category_id, COUNT(*) as content_count FROM category_content GROUP BY category_id) cc ON c.id = cc.category_id";
        $params = [];
        $conditions = [];
        if ($module !== '') {
            $conditions[] = 'c.module = :module';
            $params['module'] = $module;
        }
        if ($activeOnly) $conditions[] = 'c.is_active = 1';
        if ($conditions !== []) $sql .= ' WHERE ' . implode(' AND ', $conditions);
        $sql .= " ORDER BY c.display_order ASC, c.name ASC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hasAssociatedContent(int $id): bool
    {
        $stmt = $this->db()->prepare("SELECT 1 FROM category_content WHERE category_id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function slugExistsInModule(string $slug, string $module, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM categories WHERE slug = :slug AND module = :module";
        $params = ['slug' => $slug, 'module' => $module];
        if ($excludeId !== null) {
            $sql .= " AND id != :id";
            $params['id'] = $excludeId;
        }
        $stmt = $this->db()->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'module', 'slug', 'display_order', 'is_active', 'created_at'];
    }
}

