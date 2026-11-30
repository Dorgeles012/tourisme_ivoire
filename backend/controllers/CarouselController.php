<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class CarouselController extends BaseCrudController
{
    private CarouselRepository $carouselRepo;
    public function __construct()
    {
        $this->carouselRepo = new CarouselRepository();
        $this->repo = $this->carouselRepo;
        $this->entityName = 'Carrousel';
        $this->entityType = 'carousel';
    }
    public function index(array $params = []): void { $this->listItems($params); }
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->carouselRepo->findWithSlides($id);
        if (!$item) not_found_response('Carrousel non trouvé.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }
    public function showBySlug(array $params = []): void
    {
        $slug = $params['slug'] ?? '';
        $item = $this->carouselRepo->findBySlugWithSlides($slug);
        if (!$item) not_found_response('Carrousel non trouvé.');
        $this->ensurePublicVisibility($item);
        success_response($item);
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = CarouselValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['name'])) validation_error_response(['name' => 'Nom requis.']);
        $this->createItem([
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['name']),
            'description' => $data['description'] ?? null,
            'transition_duration' => (int) ($data['transition_duration'] ?? 5000),
            'animation_type' => $data['animation_type'] ?? 'slide',
            'autoplay' => (int) ($data['autoplay'] ?? 1),
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        if (isset($data['name'])) { $u['name'] = htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'); $u['slug'] = $this->generateSlug($data['name']); }
        foreach (['description','transition_duration','animation_type','autoplay','is_active'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        $this->updateItem($id, $u);
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
}

class CarouselSlideController extends BaseCrudController
{
    public function __construct()
    {
        $this->repo = new CarouselSlideRepository();
        $this->entityName = 'Diapositive';
        $this->entityType = 'carousel_slide';
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = CarouselSlideValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['carousel_id'])) validation_error_response(['carousel_id' => 'Carrousel requis.']);
        $this->createItem([
            'carousel_id' => (int) $data['carousel_id'],
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'description' => $data['description'] ?? null,
            'image' => $data['image'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'button_link' => $data['button_link'] ?? null,
            'display_order' => (int) ($data['display_order'] ?? 0),
            'is_active' => (int) ($data['is_active'] ?? 1),
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        foreach (['title','subtitle','description','image','button_text','button_link','display_order','is_active','start_date','end_date'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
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
