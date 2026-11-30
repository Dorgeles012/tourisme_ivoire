<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class TouristSiteController extends BaseCrudController
{
    private TouristSiteRepository $siteRepo;

    public function __construct()
    {
        $this->siteRepo = new TouristSiteRepository();
        $this->repo = $this->siteRepo;
        $this->entityName = 'Site touristique';
        $this->entityType = 'tourist_site';
    }

    public function index(array $params = []): void { $this->listItems($params); }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->siteRepo->findWithDetails($id);
        if (!$item) not_found_response('Site touristique non trouvé.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }

    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = TouristSiteValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['name'])) validation_error_response(['name' => 'Nom requis.']);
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
        if (!empty($data['categories'])) $this->syncCategories($id, 'tourist_site', $data['categories']);
        $item = $this->siteRepo->findWithDetails($id);
        success_response($item, 'Site touristique créé.', 201);
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response();
        $data = request_body();
        $updateData = [];
        if (isset($data['name'])) { $updateData['name'] = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'); $updateData['slug'] = $this->generateSlug($data['name']); }
        foreach (['short_description','description','image','latitude','longitude','address','practical_info','schedule','pricing','status'] as $f) {
            if (isset($data[$f])) $updateData[$f] = $data[$f];
        }
        if (isset($data['region_id'])) $updateData['region_id'] = (int) $data['region_id'];
        if (!empty($updateData)) $this->repo->update($id, $updateData);
        if (isset($data['categories'])) $this->syncCategories($id, 'tourist_site', $data['categories']);
        success_response($this->siteRepo->findWithDetails($id), 'Site touristique mis à jour.');
    }

    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
    public function publish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'published'); }
    public function unpublish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'unpublished'); }
}
