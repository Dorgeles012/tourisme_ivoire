<?php

declare(strict_types=1);

require_once __DIR__ . '/../database/Connection.php';

class BaseRepository
{
    protected string $table;
    protected string $primaryKey = 'id';

    public function __construct(string $table)
    {
        $this->table = $table;
    }

    protected function db(): PDO
    {
        return Connection::getInstance();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db()->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findAll(array $filters = [], int $page = 1, int $perPage = 15, string $orderBy = 'id', string $direction = 'DESC'): array
    {
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $allowedColumns = $this->getAllowedColumns();
        if (!in_array($orderBy, $allowedColumns, true)) {
            $orderBy = 'id';
        }

        $where = '';
        $params = [];
        $conditions = $this->buildWhereConditions($filters, $params);
        if ($conditions !== '') {
            $where = "WHERE {$conditions}";
        }

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM {$this->table} {$where} ORDER BY {$orderBy} {$direction} LIMIT :limit OFFSET :offset";
        $stmt = $this->db()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(array $filters = []): int
    {
        $where = '';
        $params = [];
        $conditions = $this->buildWhereConditions($filters, $params);
        if ($conditions !== '') {
            $where = "WHERE {$conditions}";
        }

        $stmt = $this->db()->prepare("SELECT COUNT(*) as total FROM {$this->table} {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }

    public function create(array $data): int
    {
        $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
        $data['updated_at'] = $data['updated_at'] ?? date('Y-m-d H:i:s');

        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(fn($k) => ":{$k}", array_keys($data)));
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($data);
        return (int) $this->db()->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $sets = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($data)));
        $data['id'] = $id;
        $sql = "UPDATE {$this->table} SET {$sets} WHERE {$this->primaryKey} = :id";
        $stmt = $this->db()->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db()->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db()->prepare("SELECT 1 FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db()->prepare("SELECT * FROM {$this->table} WHERE slug = :slug LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findActive(int $page = 1, int $perPage = 15): array
    {
        return $this->findAll(['is_active' => 1], $page, $perPage);
    }

    public function findPublished(int $page = 1, int $perPage = 15): array
    {
        return $this->findAll(['status' => 'published'], $page, $perPage);
    }

    public function toggleActive(int $id): bool
    {
        $item = $this->findById($id);
        if (!$item) return false;
        $newStatus = ($item['is_active'] ?? 1) ? 0 : 1;
        return $this->update($id, ['is_active' => $newStatus]);
    }

    public function reorder(array $orderedIds): bool
    {
        $db = $this->db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE {$this->table} SET display_order = :order WHERE id = :id");
            foreach ($orderedIds as $order => $id) {
                $stmt->execute(['order' => $order + 1, 'id' => $id]);
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            return false;
        }
    }

    protected function buildWhereConditions(array $filters, array &$params): string
    {
        $conditions = [];
        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') continue;
            if ($key === 'search') {
                $conditions[] = "(name LIKE :search OR slug LIKE :search)";
                $params[':search'] = "%{$value}%";
            } elseif ($key === 'status') {
                $conditions[] = "status = :status";
                $params[':status'] = $value;
            } elseif ($key === 'is_active') {
                $conditions[] = "is_active = :is_active";
                $params[':is_active'] = (int) $value;
            } elseif ($key === 'region_id') {
                $conditions[] = "region_id = :region_id";
                $params[':region_id'] = (int) $value;
            } elseif ($key === 'module') {
                $conditions[] = "module = :module";
                $params[':module'] = $value;
            } else {
                $conditions[] = "{$key} = :{$key}";
                $params[":{$key}"] = $value;
            }
        }
        return implode(' AND ', $conditions);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'name', 'created_at', 'updated_at', 'display_order', 'status'];
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15, string $orderBy = 'id', string $direction = 'DESC'): array
    {
        $items = $this->findAll($filters, $page, $perPage, $orderBy, $direction);
        $total = $this->count($filters);
        return [
            'data' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }
}

