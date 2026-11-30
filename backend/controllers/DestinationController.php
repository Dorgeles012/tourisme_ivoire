<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class DestinationController extends BaseCrudController
{
    private DestinationRepository $destRepo;

    public function __construct()
    {
        $this->destRepo = new DestinationRepository();
        $this->repo = $this->destRepo;
        $this->entityName = 'Destination';
        $this->entityType = 'destination';
    }

    public function index(array $params = []): void { $this->listItems($params); }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->destRepo->findWithDetails($id);
        if (!$item) not_found_response('Destination non trouvée.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }

    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = DestinationValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        $errors = [];
        if (empty($data['name'])) $errors['name'] = 'Nom requis.';
        if (!empty($errors)) validation_error_response($errors);

        $slug = $this->generateSlug($data['name']);
        $createData = [
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'slug' => $slug,
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'region_id' => !empty($data['region_id']) ? (int) $data['region_id'] : null,
            'image' => $data['image'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'address' => $data['address'] ?? null,
            'practical_info' => $data['practical_info'] ?? null,
            'schedule' => $data['schedule'] ?? null,
            'pricing' => $data['pricing'] ?? null,
            'status' => $data['status'] ?? 'draft',
        ];

        $id = $this->repo->create($createData);
        if (!empty($data['categories'])) $this->syncCategories($id, 'destination', $data['categories']);

        $item = $this->destRepo->findWithDetails($id);
        $logRepo = new ActivityLogRepository();
        $logRepo->log(App\Middlewares\AuthMiddleware::id() ?? 0, 'create', 'destination', $id);
        success_response($item, 'Destination créée.', 201);
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response('Destination non trouvée.');
        
        $data = request_body();
        $updateData = [];
        if (isset($data['name'])) {
            $updateData['name'] = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8');
            $updateData['slug'] = $this->generateSlug($data['name']);
        }
        foreach (['short_description', 'description', 'image', 'latitude', 'longitude', 'address', 'practical_info', 'schedule', 'pricing', 'status'] as $field) {
            if (isset($data[$field])) $updateData[$field] = $data[$field];
        }
        if (isset($data['region_id'])) $updateData['region_id'] = (int) $data['region_id'];

        if (!empty($updateData)) $this->repo->update($id, $updateData);
        if (isset($data['categories'])) $this->syncCategories($id, 'destination', $data['categories']);

        $item = $this->destRepo->findWithDetails($id);
        success_response($item, 'Destination mise à jour.');
    }

    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
    public function publish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'published'); }
    public function unpublish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'unpublished'); }
    public function schedule(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        if (empty($data['scheduled_at'])) error_response('Date de programmation requise.', 400);
        $this->repo->update($id, ['status' => 'scheduled', 'scheduled_at' => $data['scheduled_at']]);
        success_response(null, 'Publication programmée.');
    }
    public function archive(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'archived'); }
}
