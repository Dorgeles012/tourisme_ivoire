<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseCrudController.php';

class EventController extends BaseCrudController
{
    private EventRepository $eventRepo;
    public function __construct()
    {
        $this->eventRepo = new EventRepository();
        $this->repo = $this->eventRepo;
        $this->entityName = 'Événement';
        $this->entityType = 'event';
    }
    public function index(array $params = []): void { $this->listItems($params); }
    public function show(array $params = []): void { $this->showItem((int) ($params['id'] ?? 0)); }
    public function upcoming(array $params = []): void
    {
        $page = (int) query_param('page', 1);
        $perPage = min((int) query_param('per_page', 15), 100);
        $items = $this->eventRepo->findUpcoming($page, $perPage);
        success_response($items);
    }
    public function store(array $params = []): void
    {
        $data = request_body();
        $validation = EventValidator::validate($data);
        if (!$validation['valid']) validation_error_response($validation['errors']);
        if (empty($data['title'])) validation_error_response(['title' => 'Titre requis.']);
        $this->createItem([
            'title' => htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'),
            'slug' => $this->generateSlug($data['title']),
            'description' => $data['description'] ?? null,
            'image' => $data['image'] ?? null,
            'location' => $data['location'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'pricing' => $data['pricing'] ?? null,
            'organizer' => $data['organizer'] ?? null,
            'status' => $data['status'] ?? 'draft',
        ]);
    }
    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $data = request_body();
        $u = [];
        if (isset($data['title'])) { $u['title'] = htmlspecialchars(trim($data['title']), ENT_QUOTES, 'UTF-8'); $u['slug'] = $this->generateSlug($data['title']); }
        foreach (['description','image','location','latitude','longitude','start_date','end_date','pricing','organizer','status'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        $this->updateItem($id, $u);
    }
    public function destroy(array $params = []): void { $this->deleteItem((int) ($params['id'] ?? 0)); }
    public function publish(array $params = []): void { $this->publishItem((int) ($params['id'] ?? 0), 'published'); }
}
