<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class NewsRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('news');
    }

    public function findPublished(int $page = 1, int $perPage = 15): array
    {
        return $this->findAll(['status' => 'published'], $page, $perPage, 'published_at', 'DESC');
    }

    public function findByAuthor(int $authorId, int $page = 1, int $perPage = 15): array
    {
        return $this->findAll(['author_id' => $authorId], $page, $perPage);
    }

    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            "SELECT n.*, u.first_name as author_first_name, u.last_name as author_last_name 
             FROM news n LEFT JOIN users u ON n.author_id = u.id WHERE n.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $news = $stmt->fetch(PDO::FETCH_ASSOC);
        return $news ?: null;
    }

    public function updateStatus(int $id, string $status): bool
    {
        $data = ['status' => $status];
        if ($status === 'published') $data['published_at'] = date('Y-m-d H:i:s');
        return $this->update($id, $data);
    }

    protected function buildWhereConditions(array $filters, array &$params): string
    {
        $conditions = [];
        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') continue;
            if ($key === 'search') {
                $conditions[] = "(title LIKE :search OR excerpt LIKE :search)";
                $params[':search'] = "%{$value}%";
            } elseif ($key === 'status') {
                $conditions[] = "status = :status";
                $params[':status'] = $value;
            } elseif ($key === 'author_id') {
                $conditions[] = "author_id = :author_id";
                $params[':author_id'] = (int) $value;
            }
        }
        return implode(' AND ', $conditions);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'title', 'slug', 'status', 'author_id', 'created_at', 'published_at'];
    }
}

