<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/admin/bootstrap.php';
require_once dirname(__DIR__, 2) . '/services/ContentNotificationService.php';
admin_require_module('destinations', true);

function tourism_content_public_base(): string {
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/admin/tourism_content.php'));
    $base = dirname(dirname($script));
    return $base === '/' || $base === '.' ? '' : rtrim($base, '/');
}

function tourism_content_upload(?array $upload): ?array {
    if ($upload === null) return null;
    $error = filter_var($upload['error'] ?? UPLOAD_ERR_NO_FILE, FILTER_VALIDATE_INT);
    if ($error === false) throw new InvalidArgumentException('Les informations du téléversement sont invalides.');
    if ($error === UPLOAD_ERR_NO_FILE) return null;
    if ($error !== UPLOAD_ERR_OK) {
        $message = match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La photo dépasse la taille maximale autorisée par le serveur.',
            UPLOAD_ERR_PARTIAL => 'La photo n’a été reçue que partiellement. Réessayez.',
            UPLOAD_ERR_NO_TMP_DIR => 'Le dossier temporaire PHP est absent.',
            UPLOAD_ERR_CANT_WRITE => 'PHP ne peut pas écrire le fichier temporaire.',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a interrompu le téléversement.',
            default => 'Le téléversement de la photo a échoué.',
        };
        throw new InvalidArgumentException($message);
    }
    $tmp = $upload['tmp_name'] ?? null;
    $size = filter_var($upload['size'] ?? null, FILTER_VALIDATE_INT);
    if (!is_string($tmp) || $tmp === '' || $size === false || !is_uploaded_file($tmp)) {
        throw new InvalidArgumentException('Le fichier reçu n’est pas un téléversement valide.');
    }
    if ($size < 1 || $size > 8 * 1024 * 1024) throw new InvalidArgumentException('La photo doit peser au maximum 8 Mo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
    $extensions = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    $image = @getimagesize($tmp);
    if (!isset($extensions[$mime]) || !$image || ($image['mime'] ?? '') !== $mime) {
        throw new InvalidArgumentException('Format refusé. Utilisez une image JPEG, PNG ou WebP valide.');
    }
    $width = (int)($image[0] ?? 0);
    $height = (int)($image[1] ?? 0);
    if ($width < 1 || $height < 1 || $width > 10000 || $height > 10000 || $width * $height > 40000000) {
        throw new InvalidArgumentException('La résolution de cette photo dépasse la limite autorisée.');
    }
    $directory = dirname(__DIR__) . '/uploads/articles';
    if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Impossible de créer le dossier de stockage des photos.');
    }
    if (!is_writable($directory)) throw new RuntimeException('Le dossier de stockage des photos n’est pas accessible en écriture.');
    $filename = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
    $diskPath = $directory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmp, $diskPath)) throw new RuntimeException('Le serveur n’a pas pu enregistrer cette photo.');
    $relativePath = 'uploads/articles/' . $filename;
    return [
        'url' => tourism_content_public_base() . '/' . $relativePath,
        'disk_path' => $diskPath,
    ];
}

$modules = [
    'actualites' => ['label'=>'Actualités', 'table'=>'actualites', 'name'=>'titre', 'fields'=>['titre'=>'Titre','slug'=>'Slug','resume'=>'Résumé','contenu'=>'Contenu','categorie'=>'Catégorie','image_url'=>'Photo','published_at'=>'Publication'], 'text'=>['resume','contenu']],
    'promotions' => ['label'=>'Promotions', 'table'=>'promotions', 'name'=>'titre', 'fields'=>['titre'=>'Titre','slug'=>'Slug','description'=>'Description','reduction'=>'Réduction','date_debut'=>'Début','date_fin'=>'Fin','image_url'=>'Photo'], 'text'=>['description']],
    'hebergements' => ['label'=>'Hébergements', 'table'=>'hebergements', 'name'=>'nom', 'fields'=>['nom'=>'Nom','slug'=>'Slug','type'=>'Type','description'=>'Description','localite'=>'Localité','adresse'=>'Adresse','telephone'=>'Téléphone','prix_min'=>'Prix minimum / nuit','devise'=>'Devise','image_url'=>'Photo'], 'text'=>['description']],
    'activites' => ['label'=>'Activités', 'table'=>'activites_touristiques', 'name'=>'nom', 'fields'=>['nom'=>'Nom','slug'=>'Slug','type'=>'Type','description'=>'Description','localite'=>'Localité','adresse'=>'Adresse','duree'=>'Durée','prix'=>'Prix','devise'=>'Devise','image_url'=>'Photo'], 'text'=>['description']],
];
$type = (string)($_GET['type'] ?? $_POST['type'] ?? 'actualites');
if (!isset($modules[$type])) $type = 'actualites';
$config = $modules[$type];
$pdo = db();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_check_csrf();
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? 'save');
    if ($action === 'delete' && $id) {
        $pdo->prepare('UPDATE '.$config['table'].' SET deleted_at=NOW() WHERE id=?')->execute([$id]);
        admin_flash('Contenu retiré.');
        header('Location: tourism_content.php?type='.$type);
        exit;
    }
    $wasPublished = false;
    $currentImage = null;
    if ($id) {
        $current = $pdo->prepare('SELECT statut,image_url FROM '.$config['table'].' WHERE id=? AND deleted_at IS NULL');
        $current->execute([$id]);
        $currentRow = $current->fetch();
        if (!$currentRow) throw new InvalidArgumentException('Contenu introuvable.');
        $wasPublished = $currentRow['statut'] === 'publie';
        $currentImage = $currentRow['image_url'];
    }
    $values = [];
    foreach ($config['fields'] as $key => $label) {
        if ($key === 'image_url') continue;
        $value = trim((string)($_POST[$key] ?? ''));
        if ($key === 'slug' && $value === '') {
            $source = (string)($_POST[$config['name']] ?? 'contenu');
            $source = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $source) ?: $source;
            $value = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $source) ?? '', '-'));
        }
        if ($key === 'slug' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            throw new InvalidArgumentException('Slug invalide. Utilisez des lettres minuscules, chiffres et tirets.');
        }
        if ($value === '') $value = null;
        if (in_array($key, ['published_at','date_debut','date_fin'], true) && $value !== null) {
            $value = str_replace('T', ' ', $value) . (strlen($value) === 16 ? ':00' : '');
        }
        $values[$key] = $value;
    }
    $uploadData = $_FILES['photo'] ?? null;
    if ($uploadData !== null && !is_array($uploadData)) {
        throw new InvalidArgumentException('Les informations du téléversement sont invalides.');
    }
    $upload = tourism_content_upload($uploadData);
    $values['image_url'] = $upload['url'] ?? $currentImage;
    $status = (string)($_POST['statut'] ?? 'brouillon');
    if (!in_array($status, ['brouillon','publie','archive'], true)) $status = 'brouillon';
    $values['statut'] = $status;
    try {
        if ($id) {
            $set = implode(',', array_map(static fn($key) => '`'.$key.'`=?', array_keys($values)));
            $pdo->prepare('UPDATE '.$config['table'].' SET '.$set.' WHERE id=? AND deleted_at IS NULL')
                ->execute([...array_values($values), $id]);
        } else {
            $columns = array_keys($values);
            $sql = 'INSERT INTO '.$config['table'].' (`'.implode('`,`', $columns).'`) VALUES ('.implode(',', array_fill(0, count($columns), '?')).')';
            $pdo->prepare($sql)->execute(array_values($values));
        }
    } catch (Throwable $e) {
        if ($upload !== null && is_file($upload['disk_path'])) @unlink($upload['disk_path']);
        throw $e;
    }
    $availableNow = true;
    if ($type === 'actualites' && !empty($values['published_at'])) {
        $publishTime = strtotime((string)$values['published_at']);
        $availableNow = $publishTime !== false && $publishTime <= time();
    }
    if ($type === 'promotions') {
        $startTime = strtotime((string)$values['date_debut']);
        $endTime = strtotime((string)$values['date_fin']);
        $availableNow = $startTime !== false && $endTime !== false && $startTime <= time() && $endTime >= time();
    }
    if ($status === 'publie' && !$wasPublished && $availableNow) {
        $title = (string)($values[$config['name']] ?? 'Nouveau contenu');
        $summary = (string)($values['resume'] ?? $values['description'] ?? $values['contenu'] ?? 'Découvrez ce nouveau contenu sur Tourisme Ivoire.');
        ContentNotificationService::broadcast($title, $summary, $type, (string)$values['slug']);
    }
    admin_flash($status === 'publie' ? 'Contenu publié pour le Web Client et Flutter.' : 'Contenu enregistré.');
    header('Location: tourism_content.php?type='.$type);
    exit;
}
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$editing = null;
if ($id) {
    $q = $pdo->prepare('SELECT * FROM '.$config['table'].' WHERE id=? AND deleted_at IS NULL');
    $q->execute([$id]);
    $editing = $q->fetch() ?: null;
}
$rows = $pdo->query('SELECT id,'.$config['name'].' AS titre,slug,statut,updated_at FROM '.$config['table'].' WHERE deleted_at IS NULL ORDER BY updated_at DESC LIMIT 200')->fetchAll();
$message = admin_flash();
$csrf = admin_csrf();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Contenus touristiques — Administration</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #e67e22;
      --primary-dark: #d35400;
      --primary-soft: rgba(230,126,34,0.10);
      --primary-soft-2: rgba(230,126,34,0.06);
      --ink: #1a1d29;
      --muted: #8892a6;
      --bg-body: #f4f6f9;
      --border-color: #e9ecef;
      --border-soft: #f0f2f5;
      --sidebar-width: 260px;
      --topbar-height: 64px;
      --radius: 14px;
      --radius-sm: 10px;
      --radius-lg: 18px;
      --success: #2ecc71;
      --success-dark: #1e8449;
      --font-scale: 0.85;
    }
    * { font-family: 'Inter', sans-serif; box-sizing: border-box; }
    html { font-size: calc(1rem * var(--font-scale)); }
    html, body { overflow-x: hidden; max-width: 100vw; }
    body { background: var(--bg-body); min-height: 100vh; margin: 0; }
    .sidebar {
      position: fixed !important;
      top: 0 !important;
      left: 0 !important;
      bottom: 0 !important;
      height: 100vh !important;
      overflow-y: auto;
      z-index: 1000;
    }
    .topbar {
      position: fixed;
      top: 0;
      left: var(--sidebar-width);
      right: 0;
      height: var(--topbar-height);
      background: rgba(255,255,255,0.92);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border-color);
      padding: 0 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      z-index: 900;
    }
    .topbar strong {
      font-weight: 700;
      letter-spacing: 0.5px;
      color: var(--ink);
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .topbar a {
      color: #4a5568;
      text-decoration: none;
      font-size: 0.82rem;
      font-weight: 500;
      padding: 0.45rem 0.95rem;
      border-radius: 999px;
      border: 1px solid var(--border-color);
      background: #fff;
      transition: all 0.2s;
    }
    .topbar a:hover { background: #f8f9fb; border-color: #d0d5dd; color: var(--ink); }
    .content {
      margin-left: var(--sidebar-width);
      padding: calc(var(--topbar-height) + 1.75rem) 2rem 2rem;
      min-height: 100vh;
    }
    .content-inner { max-width: 1080px; margin: 0 auto; }
    .content h1 {
      font-size: 1.5rem;
      font-weight: 800;
      color: var(--ink);
      margin-bottom: 0.2rem;
      letter-spacing: -0.02em;
    }
    .muted { color: var(--muted); font-size: 0.85rem; margin-bottom: 1.25rem; }
    .panel {
      background: #fff;
      border-radius: var(--radius-lg);
      padding: 1.5rem 1.6rem;
      border: 1px solid var(--border-color);
      box-shadow: 0 1px 2px rgba(16,24,40,0.04), 0 8px 24px -12px rgba(16,24,40,0.08);
    }
    .panel-title {
      font-size: 0.95rem;
      font-weight: 800;
      color: var(--ink);
      margin: 0 0 1.1rem;
      padding-bottom: 0.7rem;
      border-bottom: 1px solid var(--border-soft);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .module-tabs {
      display: flex;
      gap: 0.35rem;
      margin-bottom: 1.1rem;
      overflow-x: auto;
      padding: 0.15rem 0.1rem 0.5rem;
      scrollbar-width: thin;
    }
    .module-tabs::-webkit-scrollbar { height: 3px; }
    .module-tabs::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.1); border-radius: 3px; }
    .module-tab {
      display: inline-flex;
      align-items: center;
      flex: 0 0 auto;
      padding: 0.45rem 0.95rem;
      font-size: 0.78rem;
      font-weight: 600;
      color: #4a5568;
      background: #fff;
      border: 1px solid var(--border-color);
      border-radius: 999px;
      text-decoration: none;
      white-space: nowrap;
      transition: all 0.2s ease;
    }
    .module-tab:hover { background: #f8f9fb; border-color: #d0d5dd; color: var(--ink); }
    .module-tab.is-active {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      border-color: transparent;
      color: #fff;
      box-shadow: 0 4px 12px rgba(230,126,34,0.28);
    }
    .notice.success {
      background: #eafaf1;
      color: var(--success-dark);
      border-left: 4px solid var(--success);
      padding: 0.85rem 1.1rem;
      border-radius: 10px;
      font-size: 0.82rem;
      font-weight: 500;
      margin-bottom: 1.25rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .admin-grid {
      display: grid;
      grid-template-columns: minmax(360px, 460px) 1fr;
      gap: 1.25rem;
      align-items: start;
    }
    @media (max-width: 992px) {
      .admin-grid { grid-template-columns: 1fr; }
    }
    .form-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      margin-bottom: 1.1rem;
      padding-bottom: 0.9rem;
      border-bottom: 1px solid var(--border-soft);
    }
    .form-header-title {
      font-size: 0.98rem;
      font-weight: 800;
      color: var(--ink);
      margin: 0;
      letter-spacing: -0.01em;
    }
    .form-header-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.25rem 0.7rem;
      font-size: 0.68rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      border-radius: 999px;
      background: var(--primary-soft);
      color: var(--primary-dark);
    }
    .form-header-badge::before {
      content: "";
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: var(--primary);
    }
    .steps-nav {
      display: flex;
      gap: 0.25rem;
      margin-bottom: 1.35rem;
      padding: 0.3rem;
      background: #f8f9fb;
      border-radius: 12px;
      overflow-x: auto;
      scrollbar-width: none;
    }
    .steps-nav::-webkit-scrollbar { display: none; }
    .step-btn {
      flex: 1;
      min-width: 110px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
      padding: 0.55rem 0.75rem;
      font-size: 0.74rem;
      font-weight: 700;
      color: var(--muted);
      background: transparent;
      border: none;
      border-radius: 9px;
      cursor: pointer;
      font-family: inherit;
      transition: all 0.2s ease;
      white-space: nowrap;
    }
    .step-btn:hover:not(.is-locked) { color: var(--ink); }
    .step-btn .step-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 20px;
      height: 20px;
      border-radius: 50%;
      font-size: 0.65rem;
      font-weight: 800;
      background: rgba(0,0,0,0.06);
      color: var(--muted);
      transition: all 0.2s ease;
    }
    .step-btn.is-active {
      background: #fff;
      color: var(--primary-dark);
      box-shadow: 0 2px 8px -2px rgba(230,126,34,0.25);
    }
    .step-btn.is-active .step-num {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff;
    }
    .step-btn.is-done .step-num {
      background: var(--success);
      color: #fff;
    }
    .step-btn.is-done .step-num::after { content: "✓"; font-size: 0.65rem; }
    .step-btn.is-locked { opacity: 0.4; cursor: not-allowed; pointer-events: none; }
    .step-btn.is-locked .step-num { background: rgba(0,0,0,0.04); color: #b8c0cc; }
    .form-step-pane { display: none; }
    .form-step-pane.is-active { display: block; }
    .swipe-in-forward  { animation: slideInRight 0.5s cubic-bezier(.22,.61,.36,1) both; }
    .swipe-in-backward { animation: slideInLeft  0.5s cubic-bezier(.22,.61,.36,1) both; }
    .swipe-out-forward  { animation: slideOutLeft  0.3s ease both; }
    .swipe-out-backward { animation: slideOutRight 0.3s ease both; }
    @keyframes slideInRight  { from { opacity:0; transform: translateX(40px); }  to { opacity:1; transform: translateX(0); } }
    @keyframes slideInLeft   { from { opacity:0; transform: translateX(-40px); } to { opacity:1; transform: translateX(0); } }
    @keyframes slideOutLeft  { from { opacity:1; transform: translateX(0); }  to { opacity:0; transform: translateX(-40px); } }
    @keyframes slideOutRight { from { opacity:1; transform: translateX(0); }  to { opacity:0; transform: translateX(40px); } }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem 1rem; }
    .form-grid .wide { grid-column: 1 / -1; }
    @media (max-width: 600px) { .form-grid { grid-template-columns: 1fr; } }
    .form-grid .field { display: flex; flex-direction: column; }
    .field-label {
      display: flex;
      align-items: center;
      gap: 0.35rem;
      font-size: 0.76rem;
      font-weight: 700;
      color: #34495e;
      margin-bottom: 0.35rem;
      letter-spacing: 0.01em;
    }
    .field-label .required { color: #e74c3c; font-weight: 700; }
    .field-input, .field-select, .field-textarea {
      width: 100%;
      border: 1.5px solid var(--border-color);
      border-radius: var(--radius-sm);
      padding: 0.65rem 0.85rem;
      font-size: 0.85rem;
      color: var(--ink);
      background: #fafbfc;
      transition: all 0.2s ease;
      font-family: inherit;
    }
    .field-input::placeholder, .field-textarea::placeholder { color: #b8c0cc; }
    .field-input:focus, .field-select:focus, .field-textarea:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 4px var(--primary-soft-2);
      background: #fff;
    }
    .field-textarea { resize: vertical; line-height: 1.6; min-height: 92px; }
    .field-hint {
      font-size: 0.7rem;
      color: var(--muted);
      margin-top: 0.32rem;
      display: flex;
      align-items: center;
      gap: 0.3rem;
    }
    .upload-zone {
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0.2rem;
      padding: 0.75rem 0.8rem;
      border: 1.5px dashed var(--border-color);
      border-radius: 9px;
      background: #fafbfc;
      text-align: center;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .upload-zone:hover { border-color: var(--primary); background: var(--primary-soft-2); }
    .upload-zone.has-preview {
      padding: 0;
      border-style: solid;
      border-color: var(--border-color);
      background: #fff;
    }
    .upload-zone input[type="file"] {
      position: absolute;
      inset: 0;
      opacity: 0;
      cursor: pointer;
    }
    .upload-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      background: var(--primary-soft);
      color: var(--primary-dark);
      font-size: 0.75rem;
    }
    .upload-text { font-size: 0.72rem; font-weight: 600; color: var(--ink); }
    .upload-hint { font-size: 0.64rem; color: var(--muted); }
    .upload-preview {
      position: relative;
      width: 100%;
      aspect-ratio: 16 / 9;
      max-height: 130px;
      overflow: hidden;
      border-radius: 8px;
    }
    .upload-preview img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .upload-preview-overlay {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(0,0,0,0);
      color: transparent;
      font-size: 0.7rem;
      font-weight: 700;
      transition: all 0.2s ease;
      pointer-events: none;
    }
    .upload-zone.has-preview:hover .upload-preview-overlay {
      background: rgba(0,0,0,0.55);
      color: #fff;
    }
    .publish-section { display: flex; flex-direction: column; gap: 1rem; }
    .publish-status-group { display: flex; flex-direction: column; gap: 0.5rem; }
    .status-pills { display: flex; gap: 0.4rem; flex-wrap: wrap; }
    .status-pill {
      flex: 1;
      min-width: 100px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      padding: 0.55rem 0.75rem;
      font-size: 0.74rem;
      font-weight: 700;
      color: var(--muted);
      background: #fff;
      border: 1.5px solid var(--border-color);
      border-radius: 9px;
      cursor: pointer;
      font-family: inherit;
      transition: all 0.2s ease;
    }
    .status-pill:hover { border-color: #cbd5e1; color: var(--ink); }
    .status-pill input { position: absolute; opacity: 0; pointer-events: none; }
    .status-pill.is-selected {
      background: var(--primary-soft);
      color: var(--primary-dark);
      border-color: var(--primary);
    }
    .status-pill.is-selected[data-status="publie"] {
      background: rgba(46,125,50,0.1);
      color: var(--success-dark);
      border-color: var(--success);
    }
    .status-pill.is-selected[data-status="archive"] {
      background: rgba(108,117,125,0.1);
      color: #6c757d;
      border-color: #adb5bd;
    }
    .status-pill .status-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: currentColor;
      opacity: 0.5;
    }
    .status-pill.is-selected .status-dot { opacity: 1; }
    .info-box {
      display: flex;
      gap: 0.6rem;
      background: linear-gradient(135deg, #fffaf5, #fff5eb);
      border: 1px solid #f5cba7;
      border-radius: 10px;
      padding: 0.8rem 0.95rem;
      font-size: 0.78rem;
      line-height: 1.5;
      color: #7e5109;
    }
    .info-box-icon {
      flex-shrink: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 24px;
      height: 24px;
      border-radius: 50%;
      background: rgba(230,126,34,0.15);
      color: var(--primary-dark);
      font-size: 0.8rem;
      font-weight: 800;
    }
    .form-actions {
      display: flex;
      gap: 0.55rem;
      flex-wrap: wrap;
      margin-top: 1.35rem;
      padding-top: 1rem;
      border-top: 1px solid var(--border-soft);
    }
    .form-actions .btn-form { flex: 1; min-width: 140px; }
    .btn-form {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
      padding: 0.7rem 1.35rem;
      font-size: 0.82rem;
      font-weight: 700;
      border-radius: var(--radius-sm);
      border: 1.5px solid var(--border-color);
      background: #fff;
      color: #4a5568;
      cursor: pointer;
      font-family: inherit;
      text-decoration: none;
      transition: all 0.2s ease;
    }
    .btn-form:hover:not(:disabled) { background: #f8f9fb; border-color: #cbd5e1; color: var(--ink); }
    .btn-form.primary {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff;
      border: none;
      box-shadow: 0 4px 14px -4px rgba(230,126,34,0.45);
    }
    .btn-form.primary:hover:not(:disabled) {
      transform: translateY(-1px);
      box-shadow: 0 8px 20px -6px rgba(230,126,34,0.55);
    }
    .btn-form .btn-icon { font-size: 0.9rem; line-height: 1; }
    .btn-form:disabled {
      opacity: 0.5;
      cursor: not-allowed;
      transform: none !important;
      box-shadow: none !important;
    }
    .button {
      display: inline-block;
      text-decoration: none;
      border-radius: 8px;
      padding: 0.35rem 0.7rem;
      font-size: 0.74rem;
      font-weight: 600;
      border: 1px solid var(--border-color);
      background: #fff;
      color: #4a5568;
      transition: all 0.2s;
      cursor: pointer;
      font-family: inherit;
      text-align: center;
    }
    .button:hover { background: #f8f9fb; border-color: #d0d5dd; color: var(--ink); }
    .button.danger { color: #c0392b; border-color: rgba(192,57,43,0.3); background: transparent; }
    .button.danger:hover { background: rgba(192,57,43,0.06); border-color: rgba(192,57,43,0.5); color: #c0392b; }
    .table-wrap { overflow-x: auto; border-radius: 10px; border: 1px solid var(--border-color); }
    .data-table { width: 100%; font-size: 0.78rem; border-collapse: collapse; min-width: 420px; }
    .data-table th {
      font-size: 0.64rem;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.06em;
      padding: 0.65rem 0.8rem;
      background: #fafbfc;
      border-bottom: 1px solid var(--border-color);
      text-align: left;
      white-space: nowrap;
    }
    .data-table td {
      padding: 0.6rem 0.8rem;
      border-bottom: 1px solid var(--border-soft);
      color: var(--ink);
      vertical-align: middle;
    }
    .data-table tr:last-child td { border-bottom: none; }
    .data-table tr:hover td { background: #fafbfc; }
    .data-table .row-title {
      font-weight: 600;
      color: var(--ink);
      margin: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      max-width: 200px;
    }
    .data-table .row-slug {
      font-size: 0.7rem;
      color: var(--muted);
      display: block;
      margin-top: 0.1rem;
      font-family: 'JetBrains Mono', ui-monospace, monospace;
    }
    .data-table .row-actions { display: flex; gap: 0.25rem; justify-content: flex-end; }
    .status-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.18rem 0.5rem;
      font-size: 0.64rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      border-radius: 6px;
    }
    .status-badge.is-publie    { background: rgba(46, 125, 50, 0.12);   color: #1e8449; }
    .status-badge.is-brouillon { background: rgba(212, 160, 23, 0.12);  color: #b8860b; }
    .status-badge.is-archive   { background: rgba(138, 114, 102, 0.15); color: #6c757d; }
    .empty-state { text-align: center; padding: 1.75rem 1rem; color: var(--muted); }
    .empty-state p { font-size: 0.82rem; margin: 0; }
    @media (max-width: 992px) {
      .sidebar { position: static !important; height: auto !important; width: 100% !important; }
      .topbar { position: static; left: 0; height: auto; padding: 0.8rem 1rem; }
      .content { margin-left: 0; padding: 1.25rem 1rem; }
      .panel { padding: 1.15rem; }
    }
    @media (prefers-reduced-motion: reduce) {
      *, .button, .module-tab, .step-btn, .btn-form { transition: none !important; }
      .swipe-in-forward, .swipe-in-backward, .swipe-out-forward, .swipe-out-backward { animation: none !important; }
    }
  </style>
</head>
<body class="admin-page">
<?php require __DIR__ . '/_sidebar.php'; ?>
<header class="topbar">
  <strong>TOURISME IVOIRE · ADMIN</strong>
  <a href="index.php?module=destinations">Retour au tableau de bord</a>
</header>
<main class="content">
  <div class="content-inner">
    <h1>Contenus touristiques</h1>
    <p class="muted">Publiez ici les contenus visibles dans l’espace client Web et l’application Flutter.</p>
    <?php if ($message): ?>
      <div class="notice success">
        <span aria-hidden="true">✓</span>
        <?= admin_escape($message) ?>
      </div>
    <?php endif; ?>
    <nav class="module-tabs" aria-label="Types de contenu">
      <?php foreach ($modules as $key => $item): ?>
        <a class="module-tab <?= $key === $type ? 'is-active' : '' ?>"
           href="?type=<?= admin_escape($key) ?>"
           <?= $key === $type ? 'aria-current="page"' : '' ?>>
          <?= admin_escape($item['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-grid">
      <section class="panel">
        <div class="form-header">
          <h2 class="form-header-title">
            <?= $editing ? 'Modifier' : 'Nouveau' ?> · <?= admin_escape($config['label']) ?>
          </h2>
          <span class="form-header-badge">
            <?= $editing ? 'Édition' : 'Création' ?>
          </span>
        </div>
        <form method="post" id="contentForm" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= admin_escape($csrf) ?>">
          <input type="hidden" name="type" value="<?= admin_escape($type) ?>">
          <input type="hidden" name="id" value="<?= admin_escape($editing['id'] ?? '') ?>">
          <?php $essentialKeys = [$config['name']]; ?>
          <div class="steps-nav" role="tablist">
            <button type="button" class="step-btn is-active" data-step="1" role="tab" aria-selected="true">
              <span class="step-num">1</span>
              <span>Essentiel</span>
            </button>
            <button type="button" class="step-btn is-locked" data-step="2" role="tab" aria-selected="false">
              <span class="step-num">2</span>
              <span>Contenu</span>
            </button>
            <button type="button" class="step-btn is-locked" data-step="3" role="tab" aria-selected="false">
              <span class="step-num">3</span>
              <span>Publication</span>
            </button>
          </div>
          <div class="form-step-pane is-active" data-step-pane="1">
            <div class="form-grid">
              <?php foreach ($config['fields'] as $key => $label):
                if (!in_array($key, $essentialKeys, true)) continue;
                $value = (string)($editing[$key] ?? '');
                $isRequired = ($key === $config['name']);
              ?>
                <div class="field wide">
                  <label class="field-label" for="f-<?= admin_escape($key) ?>">
                    <?= admin_escape($label) ?>
                    <?php if ($isRequired): ?><span class="required">*</span><?php endif; ?>
                  </label>
                  <input class="field-input"
                         id="f-<?= admin_escape($key) ?>"
                         name="<?= admin_escape($key) ?>"
                         type="text"
                         placeholder="Saisissez <?= mb_strtolower(admin_escape($label)) ?>…"
                         value="<?= admin_escape($value) ?>"
                         <?= $isRequired ? 'required' : '' ?>>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="form-step-pane" data-step-pane="2">
            <div class="form-grid">
              <?php foreach ($config['fields'] as $key => $label):
                if (in_array($key, $essentialKeys, true)) continue;
                if ($key === 'slug') continue;
                if ($key === 'published_at' || $key === 'date_debut' || $key === 'date_fin') continue;
                $value  = (string)($editing[$key] ?? '');
                $isText = in_array($key, $config['text'], true);
              ?>
                <div class="field <?= $isText ? 'wide' : '' ?>">
                  <label class="field-label" for="f-<?= admin_escape($key) ?>">
                    <?= admin_escape($label) ?>
                  </label>
                  <?php if ($isText): ?>
                    <textarea class="field-textarea"
                              id="f-<?= admin_escape($key) ?>"
                              name="<?= admin_escape($key) ?>"
                              rows="4"
                              placeholder="Décrivez ici…"
                              <?= $key === 'contenu' || $key === 'description' ? 'required' : '' ?>><?= admin_escape($value) ?></textarea>
                  <?php elseif ($key === 'image_url'): ?>
                    <?php if ($value !== ''): ?>
                      <div class="upload-zone has-preview" id="uploadZone">
                        <div class="upload-preview">
                          <img src="<?= admin_escape($value) ?>" alt="Photo actuelle" loading="lazy">
                          <div class="upload-preview-overlay">Cliquer pour remplacer</div>
                        </div>
                        <input id="f-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                      </div>
                    <?php else: ?>
                      <div class="upload-zone" id="uploadZone">
                        <span class="upload-icon">📷</span>
                        <span class="upload-text">Ajouter une photo</span>
                        <span class="upload-hint">JPEG, PNG ou WebP · 8 Mo max</span>
                        <input id="f-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                      </div>
                    <?php endif; ?>
                  <?php else: ?>
                    <input class="field-input"
                           id="f-<?= admin_escape($key) ?>"
                           name="<?= admin_escape($key) ?>"
                           type="<?= in_array($key, ['prix','prix_min'], true) ? 'number' : 'text' ?>"
                           value="<?= admin_escape($value) ?>">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="form-step-pane" data-step-pane="3">
            <div class="publish-section">
              <div class="form-grid">
                <?php foreach ($config['fields'] as $key => $label):
                  if ($key !== 'published_at' && $key !== 'date_debut' && $key !== 'date_fin') continue;
                  $value = (string)($editing[$key] ?? '');
                  if ($value !== '') $value = str_replace(' ', 'T', substr($value, 0, 16));
                ?>
                  <div class="field wide">
                    <label class="field-label" for="f-<?= admin_escape($key) ?>">
                      <?= admin_escape($label) ?>
                    </label>
                    <input class="field-input"
                           id="f-<?= admin_escape($key) ?>"
                           name="<?= admin_escape($key) ?>"
                           type="datetime-local"
                           value="<?= admin_escape($value) ?>">
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="publish-status-group">
                <label class="field-label">Statut de publication</label>
                <div class="status-pills" role="radiogroup">
                  <?php foreach (['brouillon'=>'Brouillon','publie'=>'Publié','archive'=>'Archivé'] as $val => $lbl):
                    $checked = ($editing['statut'] ?? 'brouillon') === $val;
                  ?>
                    <label class="status-pill <?= $checked ? 'is-selected' : '' ?>" data-status="<?= $val ?>">
                      <input type="radio" name="statut" value="<?= $val ?>" <?= $checked ? 'checked' : '' ?>>
                      <span class="status-dot"></span>
                      <span><?= $lbl ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <div class="form-actions">
              <button class="btn-form primary" type="submit" id="submitBtn">
                <span class="btn-icon">✓</span>
                <?= $editing ? 'Enregistrer les modifications' : 'Publier le contenu' ?>
              </button>
              <?php if ($editing): ?>
                <a class="btn-form" href="?type=<?= admin_escape($type) ?>">
                  <span class="btn-icon">✕</span> Annuler
                </a>
              <?php endif; ?>
            </div>
          </div>
        </form>
      </section>
      <section class="panel">
        <h2 class="panel-title">
          <span>Contenus récents</span>
          <span style="font-size:0.72rem; font-weight:500; color:var(--muted);">
            <?= count($rows) ?> au total
          </span>
        </h2>
        <?php if (!$rows): ?>
          <div class="empty-state">
            <p>Aucun contenu pour le moment. Ajoutez-en un avec le formulaire.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Titre</th>
                  <th>Statut</th>
                  <th>Modifié</th>
                  <th style="text-align:right;">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $row): ?>
                  <tr>
                    <td>
                      <p class="row-title"><?= admin_escape($row['titre']) ?></p>
                      <code class="row-slug"><?= admin_escape($row['slug']) ?></code>
                    </td>
                    <td>
                      <span class="status-badge is-<?= admin_escape($row['statut']) ?>">
                        <?= admin_escape($row['statut']) ?>
                      </span>
                    </td>
                    <td style="white-space:nowrap;">
                      <?= admin_escape(date('d/m/Y H:i', strtotime((string)$row['updated_at']))) ?>
                    </td>
                    <td>
                      <div class="row-actions">
                        <a class="button" href="?type=<?= admin_escape($type) ?>&id=<?= (int)$row['id'] ?>">
                          Modifier
                        </a>
                        <form method="post" style="display:inline;"
                              onsubmit="return confirm('Retirer ce contenu ?');">
                          <input type="hidden" name="csrf" value="<?= admin_escape($csrf) ?>">
                          <input type="hidden" name="type" value="<?= admin_escape($type) ?>">
                          <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button class="button danger" type="submit">Retirer</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</main>
<script>
(function () {
  const form = document.getElementById('contentForm');
  if (!form) return;
  const steps     = Array.from(form.querySelectorAll('.step-btn'));
  const panes     = Array.from(form.querySelectorAll('.form-step-pane'));
  const submitBtn = document.getElementById('submitBtn');
  let currentStep  = 1;
  let swipeTimer   = null;
  let isAnimating  = false;
  function getPane(n) {
    return panes.find(p => p.dataset.stepPane === String(n));
  }
  function isPaneRequiredFilled(pane) {
    if (!pane) return false;
    const requiredFields = Array.from(pane.querySelectorAll('[required]'))
      .filter(f => f.type !== 'hidden' && f.type !== 'radio');
    if (requiredFields.length === 0) return true;
    for (const field of requiredFields) {
      const val = (field.value || '').trim();
      if (val === '') return false;
    }
    return true;
  }
  function updateStepStates() {
    const validity = steps.map(btn => {
      const pane = getPane(Number(btn.dataset.step));
      return isPaneRequiredFilled(pane);
    });
    steps.forEach(function (btn, idx) {
      const n = Number(btn.dataset.step);
      const isActive = n === currentStep;
      const canAccess = idx === 0 || validity.slice(0, idx).every(Boolean);
      btn.classList.toggle('is-active', isActive);
      btn.classList.toggle('is-locked', !canAccess && !isActive);
      btn.classList.toggle('is-done', n < currentStep && validity[idx]);
      btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
      btn.setAttribute('aria-disabled', canAccess ? 'false' : 'true');
    });
    if (submitBtn) {
      const allValid = validity.every(Boolean);
      submitBtn.disabled = !allValid;
    }
  }
  function goTo(stepNumber, animate = true) {
    stepNumber = Math.min(Math.max(stepNumber, 1), steps.length);
    const targetBtn = steps[stepNumber - 1];
    if (targetBtn.classList.contains('is-locked')) return;
    const direction = stepNumber > currentStep ? 'forward' : 'backward';
    const oldPane   = getPane(currentStep);
    const newPane   = getPane(stepNumber);
    if (!newPane) return;
    if (oldPane === newPane || !animate) {
      panes.forEach(p => p.classList.remove('is-active','swipe-in-forward','swipe-in-backward','swipe-out-forward','swipe-out-backward'));
      newPane.classList.add('is-active');
      currentStep = stepNumber;
      updateStepStates();
      return;
    }
    isAnimating = true;
    oldPane.classList.add(direction === 'forward' ? 'swipe-out-forward' : 'swipe-out-backward');
    setTimeout(function () {
      panes.forEach(p => p.classList.remove('is-active','swipe-in-forward','swipe-in-backward','swipe-out-forward','swipe-out-backward'));
      newPane.classList.add('is-active');
      void newPane.offsetWidth;
      newPane.classList.add(direction === 'forward' ? 'swipe-in-forward' : 'swipe-in-backward');
      currentStep = stepNumber;
      updateStepStates();
      setTimeout(function () {
        newPane.classList.remove('swipe-in-forward','swipe-in-backward');
        isAnimating = false;
      }, 500);
    }, 300);
  }
  function scheduleAutoAdvance() {
    if (isAnimating) return;
    if (currentStep >= steps.length) return;
    const pane = getPane(currentStep);
    if (!isPaneRequiredFilled(pane)) {
      if (swipeTimer) { clearTimeout(swipeTimer); swipeTimer = null; }
      return;
    }
    if (swipeTimer) clearTimeout(swipeTimer);
    swipeTimer = setTimeout(function () {
      swipeTimer = null;
      if (!isAnimating && currentStep < steps.length && isPaneRequiredFilled(getPane(currentStep))) {
        goTo(currentStep + 1, true);
      }
    }, 1400);
  }
  steps.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (btn.classList.contains('is-locked')) return;
      if (isAnimating) return;
      if (swipeTimer) { clearTimeout(swipeTimer); swipeTimer = null; }
      goTo(Number(btn.dataset.step), true);
    });
  });
  panes.forEach(function (pane) {
    pane.querySelectorAll('input, textarea, select').forEach(function (field) {
      const handler = function () {
        updateStepStates();
        const paneStep = Number(pane.dataset.stepPane);
        if (paneStep !== currentStep) return;
        scheduleAutoAdvance();
      };
      field.addEventListener('input', handler);
      field.addEventListener('change', handler);
      field.addEventListener('blur', handler);
    });
  });
  form.querySelectorAll('.status-pill').forEach(function (pill) {
    pill.addEventListener('click', function () {
      form.querySelectorAll('.status-pill').forEach(p => p.classList.remove('is-selected'));
      pill.classList.add('is-selected');
      pill.querySelector('input').checked = true;
    });
  });
  const uploadZone = document.getElementById('uploadZone');
  const photoInput = document.getElementById('f-photo');
  if (uploadZone && photoInput) {
    photoInput.addEventListener('change', function () {
      const file = photoInput.files && photoInput.files[0];
      if (!file || !file.type.startsWith('image/')) return;
      const reader = new FileReader();
      reader.onload = function (e) {
        uploadZone.classList.add('has-preview');
        uploadZone.innerHTML =
          '<div class="upload-preview">' +
            '<img src="' + e.target.result + '" alt="Aperçu">' +
            '<div class="upload-preview-overlay">Cliquer pour remplacer</div>' +
          '</div>' +
          '<input id="f-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">';
        const newInput = uploadZone.querySelector('#f-photo');
        newInput.addEventListener('change', function () { newInput.dispatchEvent(new Event('change')); });
      };
      reader.readAsDataURL(file);
    });
  }
  updateStepStates();
})();
</script>
</body>
</html>