<?php
declare(strict_types=1);

class ContentPlacementController
{
    private ContentPlacementRepository $repo;
    public function __construct() { $this->repo = new ContentPlacementRepository(); }

    public function index(array $params = []): void
    {
        $platform = query_param('platform');
        $pageId = query_param('page_id');
        if ($platform && $pageId) {
            $items = $this->repo->findByPlatformAndPage($platform, (int) $pageId);
            success_response($items);
        } else {
            $page = (int) query_param('page', 1);
            $result = $this->repo->paginate([], $page, 50);
            paginated_response($result['data'], $result['total'], $result['page'], $result['per_page']);
        }
    }

    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = ContentPlacementValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        $errors = [];
        if (empty($data['platform']) || !in_array($data['platform'], ['web', 'flutter', 'both'])) $errors['platform'] = 'Plateforme invalide.';
        if (empty($data['page_id'])) $errors['page_id'] = 'Page requise.';
        if (empty($data['content_type'])) $errors['content_type'] = 'Type de contenu requis.';
        if (empty($data['content_id'])) $errors['content_id'] = 'Contenu requis.';
        if (!empty($errors)) validation_error_response($errors);

        $id = $this->repo->create([
            'platform' => $data['platform'],
            'page_id' => (int) $data['page_id'],
            'section_id' => !empty($data['section_id']) ? (int) $data['section_id'] : null,
            'content_type' => $data['content_type'],
            'content_id' => (int) $data['content_id'],
            'position' => (int) ($data['position'] ?? 1),
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);

        success_response($this->repo->findById($id), 'Placement créé.', 201);
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response('Placement non trouvé.');
        $data = request_body();
        $u = [];
        foreach (['platform','page_id','section_id','content_type','content_id','position','is_active'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        $this->repo->update($id, $u);
        success_response($this->repo->findById($id), 'Placement mis à jour.');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response();
        $this->repo->delete($id);
        success_response(null, 'Placement supprimé.');
    }
}
