<?php
declare(strict_types=1);
$modules = require __DIR__ . '/crud-modules.php';
$moduleKey = $moduleKey ?? '';
$module = $modules[$moduleKey] ?? null;
if (!$module) { http_response_code(404); exit('Module inconnu'); }
$editing = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'form.php';
$id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
$base = '/backoffice/pages/' . $moduleKey;
$title = ($editing ? ($id ? 'Modifier : ' : 'Créer : ') : 'Gestion : ') . $module['label'];
?>
<!doctype html><html lang="fr" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> · Tourisme Ivoire</title><link rel="stylesheet" href="/backoffice/assets/css/admin.css"></head><body>
<div class="admin-wrapper"><?php include __DIR__ . '/sidebar.php'; ?><div class="admin-main"><?php include __DIR__ . '/header.php'; ?><main class="admin-content">
<div class="page-title"><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1><p>Les données sont chargées et enregistrées via l’API Tourisme Ivoire.</p></div>
<?php if ($editing): ?>
<section class="card"><div class="card-body"><div id="crudError" class="alert alert-error" hidden></div><form id="crudForm" class="crud-form"><div id="crudFields" class="form-row"></div><div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn btn-outline" href="<?= $base ?>/index.php">Annuler</a></div></form></div></section>
<?php if ($moduleKey === 'carousels' && $id > 0): ?><section class="card" style="margin-top:22px"><div class="card-header"><h3>Diapositives</h3><button id="addSlide" class="btn btn-primary btn-sm" type="button">Ajouter une diapositive</button></div><div id="carouselSlidesPanel" class="card-body"><p>Chargement des diapositives…</p></div></section><?php endif; ?>
<?php else: ?>
<div class="toolbar"><div class="toolbar-filters"><input id="crudSearch" type="search" placeholder="Rechercher…" aria-label="Rechercher"><select id="crudStatus"><option value="">Tous les statuts</option><?php foreach (['draft'=>'Brouillon','pending'=>'En attente','validated'=>'Validé','scheduled'=>'Programmé','published'=>'Publié','unpublished'=>'Dépublié','archived'=>'Archivé'] as $k=>$v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select><button class="btn btn-outline" id="crudFilter" type="button">Filtrer</button></div><a class="btn btn-primary" href="<?= $base ?>/form.php">+ Ajouter</a></div>
<section class="card"><div class="card-body" style="overflow-x:auto"><table class="data-table"><thead><tr><?php foreach ($module['columns'] as $label): ?><th><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></th><?php endforeach; ?><th>Actions</th></tr></thead><tbody id="crudRows"><tr><td colspan="<?= count($module['columns'])+1 ?>">Chargement…</td></tr></tbody></table><div id="crudPagination"></div></div></section>
<?php endif; ?>
</main></div></div>
<script src="/backoffice/assets/js/admin.js"></script><script>window.CRUD_CONFIG=<?= json_encode(['module'=>$moduleKey,'endpoint'=>$module['endpoint'],'title'=>$module['title'],'fields'=>$module['fields'],'columns'=>$module['columns'],'base'=>$base,'id'=>$id,'editing'=>$editing], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;</script><script src="/backoffice/assets/js/crud-pages.js"></script></body></html>
