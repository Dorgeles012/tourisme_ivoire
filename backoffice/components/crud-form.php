<?php
/**
 * Back Office — Generic CRUD Form Template
 * Reusable template for create/edit forms
 */
function renderCrudFormPage(array $config): void
{
    $title = $config['title'];
    $apiEndpoint = $config['apiEndpoint'];
    $listUrl = $config['listUrl'];
    $fields = $config['fields'];
    $isEdit = isset($_GET['id']) && $_GET['id'] !== '';
    $itemId = $isEdit ? (int) $_GET['id'] : null;
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Modifier' : 'Créer' ?> <?= $title ?> - Tourisme Ivoire Admin</title>
    <link rel="stylesheet" href="/backoffice/assets/css/admin.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include dirname(__DIR__) . '/../components/sidebar.php'; ?>
    <div class="admin-main">
        <?php include dirname(__DIR__) . '/../components/header.php'; ?>
        <div class="admin-content">
            <div class="page-title">
                <h1><?= $isEdit ? 'Modifier' : 'Créer' ?> — <?= $title ?></h1>
                <p><a href="<?= $listUrl ?>">← Retour à la liste</a></p>
            </div>

            <div class="card">
                <div class="card-body">
                    <form id="crudForm" onsubmit="saveItem(event)">
                        <?php foreach ($fields as $field): ?>
                        <?php if (($field['type'] ?? 'text') === 'row-start'): ?><div class="form-row"><?php continue; endif; ?>
                        <?php if (($field['type'] ?? 'text') === 'row-end'): ?></div><?php continue; endif; ?>

                        <div class="form-group">
                            <label for="<?= $field['name'] ?>"><?= $field['label'] ?><?= ($field['required'] ?? false) ? ' *' : '' ?></label>
                            <?php if (($field['type'] ?? 'text') === 'textarea'): ?>
                                <textarea class="form-control" id="<?= $field['name'] ?>" name="<?= $field['name'] ?>" <?= ($field['required'] ?? false) ? 'required' : '' ?> placeholder="<?= $field['placeholder'] ?? '' ?>"></textarea>
                            <?php elseif (($field['type'] ?? 'text') === 'select'): ?>
                                <select class="form-control" id="<?= $field['name'] ?>" name="<?= $field['name'] ?>" <?= ($field['required'] ?? false) ? 'required' : '' ?>>
                                    <option value="">— Sélectionner —</option>
                                    <?php if (!empty($field['options'])): foreach ($field['options'] as $opt): ?>
                                        <option value="<?= $opt['value'] ?>"><?= $opt['label'] ?></option>
                                    <?php endforeach; endif; ?>
                                </select>
                            <?php elseif (($field['type'] ?? 'text') === 'select-api'): ?>
                                <select class="form-control" id="<?= $field['name'] ?>" name="<?= $field['name'] ?>" data-api="<?= $field['api'] ?>" data-value-field="<?= $field['valueField'] ?? 'id' ?>" data-label-field="<?= $field['labelField'] ?? 'name' ?>">
                                    <option value="">— Chargement... —</option>
                                </select>
                            <?php elseif (($field['type'] ?? 'text') === 'file'): ?>
                                <input type="file" class="form-control" id="<?= $field['name'] ?>" name="<?= $field['name'] ?>" accept="<?= $field['accept'] ?? 'image/*' ?>" onchange="previewImage(this, '<?= $field['name'] ?>_preview')">
                                <div class="image-preview" style="margin-top:8px;"><img id="<?= $field['name'] ?>_preview" src="" style="display:none;" alt="Preview"></div>
                            <?php elseif (($field['type'] ?? 'text') === 'status'): ?>
                                <select class="form-control" id="<?= $field['name'] ?>" name="<?= $field['name'] ?>">
                                    <option value="draft">Brouillon</option>
                                    <option value="published">Publié</option>
                                    <option value="scheduled">Programmé</option>
                                    <option value="archived">Archivé</option>
                                </select>
                            <?php elseif (($field['type'] ?? 'text') === 'checkbox'): ?>
                                <div><input type="checkbox" id="<?= $field['name'] ?>" name="<?= $field['name'] ?>" value="1" checked> <label for="<?= $field['name'] ?>" style="display:inline;"><?= $field['checkLabel'] ?? 'Actif' ?></label></div>
                            <?php else: ?>
                                <input type="<?= $field['type'] ?? 'text' ?>" class="form-control" id="<?= $field['name'] ?>" name="<?= $field['name'] ?>" <?= ($field['required'] ?? false) ? 'required' : '' ?> placeholder="<?= $field['placeholder'] ?? '' ?>">
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" id="saveBtn">
                                <?= $isEdit ? 'Mettre à jour' : 'Créer' ?>
                            </button>
                            <a href="<?= $listUrl ?>" class="btn btn-outline">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/backoffice/assets/js/admin.js"></script>
<script>
const FORM_CONFIG = {
    apiEndpoint: '<?= $apiEndpoint ?>',
    listUrl: '<?= $listUrl ?>',
    isEdit: <?= $isEdit ? 'true' : 'false' ?>,
    itemId: <?= $itemId ?? 'null' ?>,
};

// Auto-generate slug from name/title
document.addEventListener('DOMContentLoaded', async () => {
    const nameInput = document.getElementById('name') || document.getElementById('title');
    const slugInput = document.getElementById('slug');
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', () => {
            if (!FORM_CONFIG.isEdit || slugInput.value === '') {
                slugInput.value = generateSlug(nameInput.value);
            }
        });
    }

    // Load API-driven selects
    const apiSelects = document.querySelectorAll('select[data-api]');
    for (const sel of apiSelects) {
        const res = await AdminAPI.get(sel.dataset.api);
        if (res?.success && res.data) {
            const items = Array.isArray(res.data) ? res.data : (res.data.data || []);
            sel.innerHTML = '<option value="">— Sélectionner —</option>' + items.map(item =>
                `<option value="${item[sel.dataset.valueField]}">${item[sel.dataset.labelField]}</option>`
            ).join('');
        }
    }

    // Load existing data for edit
    if (FORM_CONFIG.isEdit && FORM_CONFIG.itemId) {
        const res = await AdminAPI.get(FORM_CONFIG.apiEndpoint + '/' + FORM_CONFIG.itemId);
        if (res?.success && res.data) {
            const data = res.data;
            for (const [key, val] of Object.entries(data)) {
                const el = document.getElementById(key);
                if (!el) continue;
                if (el.type === 'checkbox') el.checked = !!val;
                else if (el.tagName === 'IMG') { el.src = val || ''; el.style.display = val ? 'block' : 'none'; }
                else el.value = val ?? '';
            }
            // Show existing image
            if (data.image) {
                const preview = document.getElementById('image_preview');
                if (preview) { preview.src = data.image; preview.style.display = 'block'; }
            }
        }
    }
});

async function saveItem(e) {
    e.preventDefault();
    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    btn.textContent = 'Enregistrement...';

    const form = document.getElementById('crudForm');
    const formData = new FormData(form);
    const data = {};
    for (const [key, val] of formData.entries()) {
        if (val !== '' && val !== undefined) data[key] = val;
    }

    // Handle checkboxes (unchecked = not in FormData)
    form.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        data[cb.name] = cb.checked ? 1 : 0;
    });

    let res;
    if (FORM_CONFIG.isEdit) {
        res = await AdminAPI.put(FORM_CONFIG.apiEndpoint + '/' + FORM_CONFIG.itemId, data);
    } else {
        res = await AdminAPI.post(FORM_CONFIG.apiEndpoint, data);
    }

    btn.disabled = false;
    btn.textContent = FORM_CONFIG.isEdit ? 'Mettre à jour' : 'Créer';

    if (res?.success) {
        Toast.success(res.message || 'Enregistré !');
        setTimeout(() => window.location.href = FORM_CONFIG.listUrl, 1000);
    } else {
        Toast.error(res?.message || 'Erreur lors de l\'enregistrement.');
        if (res?.errors) {
            for (const [field, msg] of Object.entries(res.errors)) {
                const el = document.getElementById(field);
                if (el) el.style.borderColor = 'var(--danger)';
            }
        }
    }
}
</script>
</body>
</html>
<?php } ?>
