<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class ActivityController extends BaseCrudController
{
    public function __construct()
    {
        $this->repo = new ActivityRepository();
        $this->entityName = 'Activité';
        $this->entityType = 'activity';
    }
    public function index(array $params = []): void { $this->listItems($params); }
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->repo->findById($id);
        if (!$item) not_found_response('Activité non trouvée.');
        success_response($item);
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = ActivityValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['name'])) validation_error_response(['name' => 'Nom requis.']);
        $id = $this->repo->create([
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['name']),
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'image' => $data['image'] ?? null,
            'region_id' => !empty($data['region_id']) ? (int) $data['region_id'] : null,
            'duration' => $data['duration'] ?? null,
            'difficulty' => $data['difficulty'] ?? null,
            'pricing' => $data['pricing'] ?? null,
            'status' => $data['status'] ?? 'draft',
        ]);
        if (!empty($data['categories'])) $this->syncCategories($id, 'activity', $data['categories']);
        success_response($this->repo->findById($id), 'Activité créée.', 201);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response();
        $data = request_body();
        $u = [];
        if (isset($data['name'])) { $u['name'] = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'); $u['slug'] = $this->generateSlug($data['name']); }
        foreach (['short_description','description','image','duration','difficulty','pricing','status'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        if (isset($data['region_id'])) $u['region_id'] = (int) $data['region_id'];
        if (!empty($u)) $this->repo->update($id, $u);
        if (isset($data['categories'])) $this->syncCategories($id, 'activity', $data['categories']);
        success_response($this->repo->findById($id), 'Activité mise à jour.');
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
    public function publish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'published'); }
}
