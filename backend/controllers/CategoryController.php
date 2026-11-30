<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class CategoryController extends BaseCrudController
{
    private CategoryRepository $catRepo;

    public function __construct()
    {
        $this->catRepo = new CategoryRepository();
        $this->repo = $this->catRepo;
        $this->entityName = 'Catégorie';
        $this->entityType = 'category';
    }

    public function index(array $params = []): void
    {
        $module = query_param('module');
        $user = App\Middlewares\AuthMiddleware::optional();
        $activeOnly = ($user['role'] ?? '') !== 'super_admin';
        if ($module) {
            $items = $this->catRepo->findWithContentCount($module, $activeOnly);
            success_response($items);
        } elseif ($activeOnly) {
            success_response($this->catRepo->findWithContentCount('', true));
        } else {
            $this->listItems($params);
        }
    }

    public function show(array $params = []): void { $this->showItem((int) ($params['id'] ?? 0)); }

    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = CategoryValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        $errors = [];
        if (empty($data['name'])) $errors['name'] = 'Nom requis.';
        if (empty($data['module'])) $errors['module'] = 'Module requis.';
        $validModules = ['destinations', 'tourist_sites', 'activities', 'heritage', 'news', 'events'];
        if (!empty($data['module']) && !in_array($data['module'], $validModules)) $errors['module'] = 'Module invalide.';
        if (!empty($errors)) validation_error_response($errors);

        $slug = $this->generateSlug($data['name']);
        if ($this->catRepo->slugExistsInModule($slug, $data['module'])) {
            $slug .= '-' . time();
        }

        $this->createItem([
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'image' => $data['image'] ?? null,
            'icon' => $data['icon'] ?? null,
            'module' => $data['module'],
            'parent_id' => !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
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
        foreach (['description', 'image', 'icon', 'module', 'display_order', 'is_active'] as $f) {
            if (isset($data[$f])) $updateData[$f] = $data[$f];
        }
        if (isset($data['parent_id'])) $updateData['parent_id'] = $data['parent_id'] ? (int) $data['parent_id'] : null;
        $this->updateItem($id, $updateData);
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($this->catRepo->hasAssociatedContent($id)) {
            error_response('Impossible de supprimer une catégorie associée à du contenu. Retirez les associations d\'abord.', 409);
        }
        $this->deleteItem($id);
    }

    public function toggleActive(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response();
        $this->repo->toggleActive($id);
        success_response(null, 'Statut de la catégorie modifié.');
    }

    public function reorder(array $params = []): void
    {
        $data = request_body();
        if (empty($data['ordered_ids']) || !is_array($data['ordered_ids'])) {
            error_response('Liste d\'identifiants requise.', 400);
        }
        $this->repo->reorder($data['ordered_ids']);
        success_response(null, 'Ordre mis à jour.');
    }
}
