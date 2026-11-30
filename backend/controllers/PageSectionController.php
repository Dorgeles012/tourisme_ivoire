<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class PageSectionController extends BaseCrudController
{
    private PageSectionRepository $sectionRepo;
    public function __construct()
    {
        $this->sectionRepo = new PageSectionRepository();
        $this->repo = $this->sectionRepo;
        $this->entityName = 'Section';
        $this->entityType = 'page_section';
    }
    public function index(array $params = []): void
    {
        $pageId = query_param('page_id');
        if ($pageId) {
            $items = $this->sectionRepo->findByPage((int) $pageId);
            success_response($items);
        } else {
            $this->listItems($params);
        }
    }
    public function show(array $params = []): void { $this->showItem((int) ($params['id'] ?? 0)); }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = PageSectionValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        $errors = [];
        if (empty($data['page_id'])) $errors['page_id'] = 'Page requise.';
        if (empty($data['title'])) $errors['title'] = 'Titre requis.';
        $validTypes = ['presentation','destinations','tourist_sites','regions','activities','heritage','news','events','galleries','banner','carousel','custom'];
        if (empty($data['type']) || !in_array($data['type'], $validTypes)) $errors['type'] = 'Type invalide.';
        if (!empty($errors)) validation_error_response($errors);

        $this->createItem([
            'page_id' => (int) $data['page_id'],
            'title' => htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'),
            'subtitle' => $data['subtitle'] ?? null,
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'content_config' => isset($data['content_config']) ? json_encode($data['content_config']) : null,
            'display_order' => (int) ($data['display_order'] ?? 0),
            'items_count' => (int) ($data['items_count'] ?? 6),
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        foreach (['title','subtitle','description','type','display_order','items_count','is_active'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        if (isset($data['content_config'])) $u['content_config'] = json_encode($data['content_config']);
        if (isset($data['page_id'])) $u['page_id'] = (int) $data['page_id'];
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
