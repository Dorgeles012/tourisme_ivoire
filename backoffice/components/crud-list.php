<?php
/**
 * Back Office — Generic CRUD List Page Template
 * Reusable template for content listing pages
 */
function renderCrudListPage(array $config): void
{
    $title = $config['title'];
    $apiEndpoint = $config['apiEndpoint'];
    $columns = $config['columns'];
    $createUrl = $config['createUrl'] ?? null;
    $editUrl = $config['editUrl'] ?? '#';
    $hasStatus = $config['hasStatus'] ?? true;
    $hasFilters = $config['hasFilters'] ?? true;
    $filters = $config['filters'] ?? [];
    $publishEndpoint = $config['publishEndpoint'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - Tourisme Ivoire Admin</title>
    <link rel="stylesheet" href="/backoffice/assets/css/admin.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include dirname(__DIR__) . '/../components/sidebar.php'; ?>
    <div class="admin-main">
        <?php include dirname(__DIR__) . '/../components/header.php'; ?>
        <div class="admin-content">
            <div class="page-title">
                <h1><?= $title ?></h1>
            </div>

            <div class="toolbar">
                <div class="toolbar-filters">
                    <input type="text" id="searchInput" placeholder="Rechercher..." onkeyup="if(event.key==='Enter')loadData()">
                    <?php if ($hasStatus): ?>
                    <select id="statusFilter" onchange="loadData()">
                        <option value="">Tous les statuts</option>
                        <option value="published">Publié</option>
                        <option value="draft">Brouillon</option>
                        <option value="scheduled">Programmé</option>
                        <option value="archived">Archivé</option>
                    </select>
                    <?php endif; ?>
                    <?php foreach ($filters as $filter): ?>
                    <select id="<?= $filter['id'] ?>" onchange="loadData()">
                        <option value=""><?= $filter['placeholder'] ?></option>
                    </select>
                    <?php endforeach; ?>
                </div>
                <?php if ($createUrl): ?>
                <a href="<?= $createUrl ?>" class="btn btn-primary">+ Ajouter</a>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-body" style="overflow-x:auto;">
                    <table class="data-table" id="dataTable">
                        <thead>
                            <tr>
                                <?php foreach ($columns as $col): ?>
                                <th><?= $col['label'] ?></th>
                                <?php endforeach; ?>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <tr><td colspan="<?= count($columns) + 1 ?>" style="text-align:center;">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="paginationContainer"></div>
        </div>
    </div>
</div>

<script src="/backoffice/assets/js/admin.js"></script>
<script>
const CONFIG = {
    apiEndpoint: '<?= $apiEndpoint ?>',
    columns: <?= json_encode($columns) ?>,
    editUrl: '<?= $editUrl ?>',
    hasStatus: <?= $hasStatus ? 'true' : 'false' ?>,
    publishEndpoint: '<?= $publishEndpoint ?>',
};
let currentPage = 1;

async function loadData(page = 1) {
    currentPage = page;
    const search = document.getElementById('searchInput')?.value || '';
    const status = document.getElementById('statusFilter')?.value || '';
    let url = CONFIG.apiEndpoint + `?page=${page}&per_page=15`;
    if (search) url += `&search=${encodeURIComponent(search)}`;
    if (status) url += `&status=${status}`;

    <?php foreach ($filters as $f): ?>
    const <?= $f['id'] ?>Val = document.getElementById('<?= $f['id'] ?>')?.value || '';
    if (<?= $f['id'] ?>Val) url += `&<?= $f['param'] ?>=${<?= $f['id'] ?>Val}`;
    <?php endforeach; ?>

    const res = await AdminAPI.get(url);
    const tbody = document.getElementById('tableBody');

    if (!res?.success || !res.data?.length) {
        tbody.innerHTML = '<tr><td colspan="<?= count($columns) + 1 ?>" style="text-align:center;color:var(--text-muted);">Aucun résultat.</td></tr>';
        document.getElementById('paginationContainer').innerHTML = '';
        return;
    }

    tbody.innerHTML = res.data.map(item => {
        let cells = CONFIG.columns.map(col => {
            const val = item[col.field] ?? '';
            if (col.type === 'image') return `<td><img src="${val || '/client/assets/images/placeholder.svg'}" class="thumb" alt=""></td>`;
            if (col.type === 'status') return `<td>${statusBadge(val)}</td>`;
            if (col.type === 'active') return `<td>${activeBadge(val)}</td>`;
            if (col.type === 'date') return `<td>${val ? new Date(val).toLocaleDateString('fr-FR') : '-'}</td>`;
            return `<td>${val}</td>`;
        }).join('');

        let actions = `<td>
            <a href="${CONFIG.editUrl}?id=${item.id}" class="btn-icon-sm" title="Modifier">✏️</a>`;
        if (CONFIG.hasStatus && CONFIG.publishEndpoint) {
            if (item.status !== 'published') actions += ` <button class="btn-icon-sm" onclick="publishItem(${item.id})" title="Publier">📢</button>`;
            else actions += ` <button class="btn-icon-sm" onclick="unpublishItem(${item.id})" title="Dépublier">🔇</button>`;
        }
        actions += ` <button class="btn-icon-sm" onclick="deleteItem(${item.id})" title="Supprimer" style="color:var(--danger);">🗑️</button></td>`;
        return `<tr>${cells}${actions}</tr>`;
    }).join('');

    if (res.meta?.pagination) {
        const p = res.meta.pagination;
        renderPagination('paginationContainer', p.current_page, p.last_page, 'loadData');
    }
}

async function deleteItem(id) {
    if (!await confirmAction('Êtes-vous sûr de vouloir supprimer cet élément ?')) return;
    const res = await AdminAPI.del(CONFIG.apiEndpoint + '/' + id);
    if (res?.success) { Toast.success('Élément supprimé.'); loadData(currentPage); }
    else Toast.error(res?.message || 'Erreur.');
}

async function publishItem(id) {
    const res = await AdminAPI.put(CONFIG.publishEndpoint?.replace('{id}', id) || (CONFIG.apiEndpoint + '/' + id + '/publish'), {});
    if (res?.success) { Toast.success('Publié !'); loadData(currentPage); }
    else Toast.error(res?.message || 'Erreur.');
}

async function unpublishItem(id) {
    const res = await AdminAPI.put(CONFIG.apiEndpoint + '/' + id + '/unpublish', {});
    if (res?.success) { Toast.success('Dépublié.'); loadData(currentPage); }
    else Toast.error(res?.message || 'Erreur.');
}

loadData();
</script>
</body>
</html>
<?php } ?>
