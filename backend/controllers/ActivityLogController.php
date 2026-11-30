<?php
declare(strict_types=1);

class ActivityLogController
{
    private ActivityLogRepository $repo;
    public function __construct() { $this->repo = new ActivityLogRepository(); }

    public function index(array $params = []): void
    {
        $page = (int) query_param('page', 1);
        $perPage = min((int) query_param('per_page', 50), 200);
        $result = $this->repo->paginate([], $page, $perPage, 'created_at', 'DESC');
        paginated_response($result['data'], $result['total'], $result['page'], $result['per_page']);
    }

    public function getByEntity(array $params = []): void
    {
        $type = $params['type'] ?? '';
        $id = (int) ($params['id'] ?? 0);
        $items = $this->repo->findByEntity($type, $id);
        success_response($items);
    }
}
