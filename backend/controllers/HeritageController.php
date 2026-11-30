<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class HeritageController extends BaseCrudController
{
    public function __construct()
    {
        $this->repo = new HeritageRepository();
        $this->entityName = 'Patrimoine';
        $this->entityType = 'heritage';
    }
    public function index(array $params = []): void { $this->listItems($params); }
    public function show(array $params = []): void { $this->showItem((int) ($params['id'] ?? 0)); }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = HeritageValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['name'])) validation_error_response(['name' => 'Nom requis.']);
        $this->createItem([
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['name']),
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'image' => $data['image'] ?? null,
            'region_id' => !empty($data['region_id']) ? (int) $data['region_id'] : null,
            'historical_period' => $data['historical_period'] ?? null,
            'significance' => $data['significance'] ?? null,
            'status' => $data['status'] ?? 'draft',
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        if (isset($data['name'])) { $u['name'] = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'); $u['slug'] = $this->generateSlug($data['name']); }
        foreach (['short_description','description','image','historical_period','significance','status'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        if (isset($data['region_id'])) $u['region_id'] = (int) $data['region_id'];
        $this->updateItem($id, $u);
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
    public function publish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'published'); }
}
