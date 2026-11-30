<?php
declare(strict_types=1);

class MediaController
{
    private MediaRepository $repo;
    public function __construct() { $this->repo = new MediaRepository(); }

    public function index(array $params = []): void
    {
        $page = (int) query_param('page', 1);
        $perPage = min((int) query_param('per_page', 30), 100);
        $filters = array_filter(['search' => query_param('search'), 'gallery_id' => query_param('gallery_id')], fn($v) => $v !== null);
        $result = $this->repo->paginate($filters, $page, $perPage, 'created_at', 'DESC');
        paginated_response($result['data'], $result['total'], $result['page'], $result['per_page']);
    }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = $this->repo->findById($id);
        if (!$item) not_found_response('Média non trouvé.');
        $item['usage_count'] = $this->repo->findUsageCount($id);
        success_response($item);
    }

    public function upload(array $params = []): void
    {
        if (empty($_FILES['file'])) error_response('Aucun fichier fourni.', 400);
        
        $file = $_FILES['file'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'application/pdf'];
        if (!in_array($file['type'], $allowedTypes)) error_response('Type de fichier non autorisé.', 400);
        
        $maxSize = env_int('UPLOAD_MAX_SIZE', 10485760);
        if ($file['size'] > $maxSize) error_response('Fichier trop volumineux.', 400);

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('media_', true) . '.' . $ext;
        $subDir = str_starts_with($file['type'], 'image') ? 'images' : (str_starts_with($file['type'], 'video') ? 'videos' : 'documents');
        $uploadDir = __DIR__ . '/../storage/uploads/' . $subDir;
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
        $uploadPath = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            error_response('Erreur lors du téléchargement.', 500);
        }

        // Get image dimensions if applicable
        $width = null; $height = null;
        if (str_starts_with($file['type'], 'image')) {
            $imageInfo = @getimagesize($uploadPath);
            if ($imageInfo) { $width = $imageInfo[0]; $height = $imageInfo[1]; }
        }

        $url = "/storage/uploads/{$subDir}/{$filename}";
        $mediaId = $this->repo->create([
            'filename' => $filename,
            'original_name' => $file['name'],
            'path' => $uploadPath,
            'url' => $url,
            'mime_type' => $file['type'],
            'size' => $file['size'],
            'width' => $width,
            'height' => $height,
            'alt_text' => $_POST['alt_text'] ?? null,
            'description' => $_POST['description'] ?? null,
            'gallery_id' => !empty($_POST['gallery_id']) ? (int) $_POST['gallery_id'] : null,
            'uploaded_by' => App\Middlewares\AuthMiddleware::id(),
        ]);

        success_response($this->repo->findById($mediaId), 'Fichier importé.', 201);
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if (!$this->repo->exists($id)) not_found_response();
        $data = request_body();
        $u = [];
        foreach (['alt_text', 'description', 'gallery_id'] as $f) { if (isset($data[$f])) $u[$f] = $data[$f]; }
        if (!empty($u)) $this->repo->update($id, $u);
        success_response($this->repo->findById($id), 'Média mis à jour.');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $media = $this->repo->findById($id);
        if (!$media) not_found_response();
        if ($this->repo->findUsageCount($id) > 0) {
            error_response('Ce média est utilisé par du contenu. Retirez les associations d\'abord.', 409);
        }
        if (!empty($media['path']) && file_exists($media['path'])) @unlink($media['path']);
        $this->repo->delete($id);
        success_response(null, 'Média supprimé.');
    }

    public function unused(array $params = []): void
    {
        $items = $this->repo->findUnused();
        success_response($items);
    }
}
