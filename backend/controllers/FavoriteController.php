<?php
declare(strict_types=1);

class FavoriteController
{
    private FavoriteRepository $repo;
    public function __construct() { $this->repo = new FavoriteRepository(); }

    public function index(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $page = (int) query_param('page', 1);
        $items = $this->repo->findByUser($userId, $page);
        $tables = ['destination'=>'destinations','tourist_site'=>'tourist_sites','activity'=>'activities','heritage'=>'heritage','news'=>'news','event'=>'events','gallery'=>'galleries'];
        $pdo = Connection::getInstance();
        foreach ($items as &$favorite) {
            $table = $tables[$favorite['content_type']] ?? null;
            if ($table === null) continue;
            $visibility = $table === 'galleries' ? 'is_active = 1' : "status = 'published'";
            $stmt = $pdo->prepare("SELECT * FROM `{$table}` WHERE id = :id AND {$visibility} LIMIT 1");
            $stmt->execute([':id'=>(int)$favorite['content_id']]);
            $content = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($content) $favorite['content'] = $content;
        }
        unset($favorite);
        $items = array_values(array_filter($items, static fn(array $item): bool => isset($item['content'])));
        success_response($items);
    }

    public function toggle(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $data = request_body();
        $validation = FavoriteValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['content_type']) || empty($data['content_id'])) error_response('Type et ID de contenu requis.', 400);
        $added = $this->repo->toggle($userId, $data['content_type'], (int) $data['content_id']);
        success_response(['is_favorited' => $added], $added ? 'Ajouté aux favoris.' : 'Retiré des favoris.');
    }

    public function check(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $type = query_param('content_type', '');
        $contentId = (int) query_param('content_id', 0);
        $isFav = $this->repo->isFavorited($userId, $type, $contentId);
        success_response(['is_favorited' => $isFav]);
    }
}
