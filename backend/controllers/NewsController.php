<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class NewsController extends BaseCrudController
{
    private NewsRepository $newsRepo;
    public function __construct()
    {
        $this->newsRepo = new NewsRepository();
        $this->repo = $this->newsRepo;
        $this->entityName = 'Actualité';
        $this->entityType = 'news';
    }
    public function index(array $params = []): void { $this->listItems($params); }
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->newsRepo->findWithDetails($id);
        if (!$item) not_found_response('Actualité non trouvée.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = NewsValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['title'])) validation_error_response(['title' => 'Titre requis.']);
        $this->createItem([
            'title' => htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['title']),
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'] ?? null,
            'image' => $data['image'] ?? null,
            'author_id' => App\Middlewares\AuthMiddleware::id(),
            'status' => $data['status'] ?? 'draft',
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        if (isset($data['title'])) { $u['title'] = htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'); $u['slug'] = $this->generateSlug($data['title']); }
        foreach (['excerpt','content','image','status'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        $this->updateItem($id, $u);
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
    public function publish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'published'); }
}
