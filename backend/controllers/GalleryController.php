<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class GalleryController extends BaseCrudController
{
    private GalleryRepository $galleryRepo;
    public function __construct()
    {
        $this->galleryRepo = new GalleryRepository();
        $this->repo = $this->galleryRepo;
        $this->entityName = 'Galerie';
        $this->entityType = 'gallery';
    }
    public function index(array $params = []): void { $this->listItems($params); }
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->galleryRepo->findWithMedia($id);
        if (!$item) not_found_response('Galerie non trouvée.');
        success_response($item);
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = GalleryValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['name'])) validation_error_response(['name' => 'Nom requis.']);
        $this->createItem([
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['name']),
            'description' => $data['description'] ?? null,
            'cover_image' => $data['cover_image'] ?? null,
            'type' => $data['type'] ?? 'photo',
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        if (isset($data['name'])) { $u['name'] = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'); $u['slug'] = $this->generateSlug($data['name']); }
        foreach (['description','cover_image','type','is_active'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        $this->updateItem($id, $u);
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
}
