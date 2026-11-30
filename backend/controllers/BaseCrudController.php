<?php
declare(strict_types=1);

/**
 * Generic CRUD Controller used as base for content controllers.
 */
class BaseCrudController
{
    protected BaseRepository $repo;
    protected string $entityName = 'élément';
    protected string $entityType = 'entity';

    protected function listItems(array $params = []): void
    {
        $page = (int) query_param('page', 1);
        $perPage = min((int) query_param('per_page', 15), 100);
        $orderBy = query_param('order_by', 'id');
        $direction = query_param('direction', 'DESC');
        $filters = $this->getFilters();
        $currentUser = App\Middlewares\AuthMiddleware::optional();
        if (($currentUser['role'] ?? '') !== 'super_admin') {
            if (in_array($this->entityType, ['destination', 'tourist_site', 'activity', 'heritage', 'news', 'event'], true)) {
                $filters['status'] = 'published';
            } else {
                $filters['is_active'] = 1;
            }
        }
        $result = $this->repo->paginate($filters, $page, $perPage, $orderBy, $direction);
        paginated_response($result['data'], $result['total'], $result['page'], $result['per_page']);
    }

    protected function showItem(int $id): void
    {
        $item = $this->repo->findById($id);
        if (!$item) not_found_response("{$this->entityName} non trouvé(e).");
        $this->ensurePublicVisibility($item);
        success_response($item);
    }

    /** Hide unpublished content from public API requests. */
    protected function ensurePublicVisibility(array $item): void
    {
        $currentUser = App\Middlewares\AuthMiddleware::optional();
        if (($currentUser['role'] ?? '') === 'super_admin') return;
        if (array_key_exists('status', $item) && $item['status'] !== 'published') not_found_response();
        if (array_key_exists('is_active', $item) && !(bool) $item['is_active']) not_found_response();
    }

    protected function createItem(array $data): void
    {
        $id = $this->repo->create($data);
        $item = $this->repo->findById($id);
        $logRepo = new ActivityLogRepository();
        $logRepo->log(App\Middlewares\AuthMiddleware::id() ?? 0, 'create', $this->entityType, $id);
        success_response($item, "{$this->entityName} créé(e).", 201);
    }

    protected function updateItem(int $id, array $data): void
    {
        if (!$this->repo->exists($id)) not_found_response("{$this->entityName} non trouvé(e).");
        $this->repo->update($id, $data);
        $item = $this->repo->findById($id);
        $logRepo = new ActivityLogRepository();
        $logRepo->log(App\Middlewares\AuthMiddleware::id() ?? 0, 'update', $this->entityType, $id);
        success_response($item, "{$this->entityName} mis(e) à jour.");
    }

    protected function deleteItem(int $id): void
    {
        if (!$this->repo->exists($id)) not_found_response("{$this->entityName} non trouvé(e).");
        $this->repo->delete($id);
        $logRepo = new ActivityLogRepository();
        $logRepo->log(App\Middlewares\AuthMiddleware::id() ?? 0, 'delete', $this->entityType, $id);
        success_response(null, "{$this->entityName} supprimé(e).");
    }

    protected function publishItem(int $id, string $status = 'published'): void
    {
        $item = $this->repo->findById($id);
        if (!$item) not_found_response("{$this->entityName} non trouvé(e).");
        $oldStatus = $item['status'] ?? 'draft';
        $data = ['status' => $status];
        if ($status === 'published') $data['published_at'] = date('Y-m-d H:i:s');
        $this->repo->update($id, $data);

        $pubRepo = new PublicationHistoryRepository();
        $pubRepo->logChange($this->entityType, $id, $status, $oldStatus, $status, App\Middlewares\AuthMiddleware::id() ?? 0);

        success_response(null, "{$this->entityName} " . ($status === 'published' ? 'publié(e)' : $status) . ".");
    }

    public function publish(array $params = []): void
    {
        $this->publishItem((int) ($params['id'] ?? 0), 'published');
    }

    public function unpublish(array $params = []): void
    {
        $this->publishItem((int) ($params['id'] ?? 0), 'unpublished');
    }

    public function archive(array $params = []): void
    {
        $this->publishItem((int) ($params['id'] ?? 0), 'archived');
    }

    public function schedule(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response();
        $data = request_body();
        $scheduledAt = trim((string) ($data['scheduled_at'] ?? ''));
        $date = DateTime::createFromFormat('Y-m-d H:i:s', $scheduledAt)
            ?: DateTime::createFromFormat('Y-m-d\\TH:i', $scheduledAt);
        if ($date === false) error_response('Date de programmation invalide.', 400);
        $this->repo->update($id, ['status' => 'scheduled', 'scheduled_at' => $date->format('Y-m-d H:i:s')]);
        success_response(null, 'Publication programmée.');
    }

    protected function getFilters(): array
    {
        return array_filter([
            'search' => query_param('search'),
            'status' => query_param('status'),
            'is_active' => query_param('is_active'),
            'region_id' => query_param('region_id'),
            'module' => query_param('module'),
        ], fn($v) => $v !== null && $v !== '');
    }

    protected function generateSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[àáâãäå]/', 'a', $slug);
        $slug = preg_replace('/[èéêë]/', 'e', $slug);
        $slug = preg_replace('/[ìíîï]/', 'i', $slug);
        $slug = preg_replace('/[òóôõö]/', 'o', $slug);
        $slug = preg_replace('/[ùúûü]/', 'u', $slug);
        $slug = preg_replace('/[ç]/', 'c', $slug);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug ?: 'item-' . time();
    }

    protected function syncCategories(int $contentId, string $contentType, array $categoryIds): void
    {
        $db = Connection::getInstance();
        $db->prepare("DELETE FROM category_content WHERE content_type = :type AND content_id = :id")
            ->execute(['type' => $contentType, 'id' => $contentId]);
        
        $stmt = $db->prepare("INSERT INTO category_content (category_id, content_type, content_id, created_at) VALUES (:cat, :type, :id, NOW())");
        foreach ($categoryIds as $catId) {
            $stmt->execute(['cat' => (int) $catId, 'type' => $contentType, 'id' => $contentId]);
        }
    }
}
