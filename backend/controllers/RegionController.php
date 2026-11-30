<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class RegionController extends BaseCrudController
{
    private RegionRepository $regionRepo;
    public function __construct()
    {
        $this->regionRepo = new RegionRepository();
        $this->repo = $this->regionRepo;
        $this->entityName = 'Région';
        $this->entityType = 'region';
    }
    public function index(array $params = []): void
    {
        if (query_param('with_stats')) {
            success_response($this->regionRepo->findWithStats());
        } else {
            $this->listItems($params);
        }
    }
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->regionRepo->findWithDestinations($id);
        if (!$item) not_found_response('Région non trouvée.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = RegionValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['name'])) validation_error_response(['name' => 'Nom requis.']);
        $this->createItem([
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['name']),
            'description' => $data['description'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'image' => $data['image'] ?? null,
            'map_coordinates' => $data['map_coordinates'] ?? null,
            'display_order' => (int) ($data['display_order'] ?? 0),
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $updateData = [];
        if (isset($data['name'])) { $updateData['name'] = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'); $updateData['slug'] = $this->generateSlug($data['name']); }
        foreach (['description','short_description','image','map_coordinates','display_order','is_active'] as $f) { if (isset($data[$f])) $updateData[$f] = $data[$f]; }
        $this->updateItem($id, $updateData);
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
}
