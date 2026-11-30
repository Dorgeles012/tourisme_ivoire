<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class PageController extends BaseCrudController
{
    private PageRepository $pageRepo;
    public function __construct()
    {
        $this->pageRepo = new PageRepository();
        $this->repo = $this->pageRepo;
        $this->entityName = 'Page';
        $this->entityType = 'page';
    }
    public function index(array $params = []): void { $this->listItems($params); }
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->pageRepo->findWithSections($id);
        if (!$item) not_found_response('Page non trouvée.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }
    public function showBySlug(array $params = []): void
    {
        $slug = $params['slug'] ?? '';
        $item = $this->pageRepo->findBySlugWithSections($slug);
        if (!$item) not_found_response('Page non trouvée.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = PageValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['title'])) validation_error_response(['title' => 'Titre requis.']);
        $this->createItem([
            'title' => htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['title']),
            'subtitle' => $data['subtitle'] ?? null,
            'description' => $data['description'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
            'featured_image' => $data['featured_image'] ?? null,
            'template' => $data['template'] ?? 'default',
            'display_order' => (int) ($data['display_order'] ?? 0),
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        if (isset($data['title'])) { $u['title'] = htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'); $u['slug'] = $this->generateSlug($data['title']); }
        foreach (['subtitle','description','meta_title','meta_description','meta_keywords','featured_image','template','display_order','is_active'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        $this->updateItem($id, $u);
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
    public function reorder(array $params = []): void
    {
        $data = request_body();
        if (empty($data['ordered_ids'])) error_response('Liste requise.', 400);
        $this->repo->reorder($data['ordered_ids']);
        success_response(null, 'Ordre mis à jour.');
    }
}
