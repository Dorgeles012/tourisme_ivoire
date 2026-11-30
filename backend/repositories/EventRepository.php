<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseRepository.php';

class EventRepository extends BaseRepository
{
    public function __construct()
    {
        parent::__construct('events');
    }

    public function findUpcoming(int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db()->prepare(
            "SELECT * FROM events WHERE status = 'published' AND end_date >= NOW() ORDER BY start_date ASC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByDateRange(string $startDate, string $endDate): array
    {
        $stmt = $this->db()->prepare(
            "SELECT * FROM events WHERE status = 'published' AND start_date >= :start AND start_date <= :end ORDER BY start_date ASC"
        );
        $stmt->execute(['start' => $startDate, 'end' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
                $conditions[] = "(title LIKE :search OR description LIKE :search)";
                $params[':search'] = "%{$value}%";
            } elseif ($key === 'status') {
                $conditions[] = "status = :status";
                $params[':status'] = $value;
            }
        }
        return implode(' AND ', $conditions);
    }

    protected function getAllowedColumns(): array
    {
        return ['id', 'title', 'slug', 'status', 'start_date', 'end_date', 'created_at'];
    }
}

