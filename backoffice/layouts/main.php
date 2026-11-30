<?php

declare(strict_types=1);

$config = require __DIR__ . '/../config/app.php';
$pageTitle = $pageTitle ?? 'Administration';
$pageSubtitle = $pageSubtitle ?? '';
$activeMenu = $activeMenu ?? '';
$breadcrumbs = $breadcrumbs ?? [];
$content = $content ?? '';
$pageScripts = $pageScripts ?? '';
$requireSuperAdmin = $requireSuperAdmin ?? false;
$currentUser = backoffice_current_user();

$adminConfig = [
    'apiBaseUrl' => $config['api_base_url'],
    'baseUrl' => backoffice_base_url(),
    'csrfToken' => backoffice_csrf_token(),
    'uploadMaxSize' => $config['upload_max_size'],
    'allowedUploadTypes' => $config['allowed_upload_types'],
    'roles' => ['super_admin', 'user'],
    'modules' => $config['modules'],
    'statuses' => $config['statuses'],
    'currentUser' => $currentUser,
    'requireSuperAdmin' => (bool) $requireSuperAdmin,
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= backoffice_e($pageTitle) ?> — <?= backoffice_e($config['app_name']) ?> Back Office</title>
    <link rel="stylesheet" href="<?= backoffice_e(backoffice_asset('css/admin.css')) ?>">
</head>
<body class="admin-body" data-active-menu="<?= backoffice_e($activeMenu) ?>">
    <div class="admin-shell">
        <?php require __DIR__ . '/../components/sidebar.php'; ?>

        <div class="admin-main-wrapper">
            <?php require __DIR__ . '/../components/header.php'; ?>

            <main class="admin-main" id="adminMain">
                <div id="globalAlertArea" class="global-alert-area" aria-live="polite"></div>

                <?php if ($requireSuperAdmin && $currentUser !== null && ($currentUser['role'] ?? '') !== 'super_admin') : ?>
                    <section class="card access-denied-card">
                        <div class="empty-state">
                            <div class="empty-icon">403</div>
                            <h2>Accès refusé</h2>
                            <p>Seul un utilisateur ayant le rôle <strong>super_admin</strong> peut accéder à la gestion des utilisateurs.</p>
                            <a href="<?= backoffice_e(backoffice_url('pages/destinations/index.php')) ?>" class="btn btn-primary">
                                Retour aux destinations
                            </a>
                        </div>
                    </section>
                <?php else : ?>
                    <?= $content ?>
                <?php endif; ?>
            </main>

            <?php require __DIR__ . '/../components/footer.php'; ?>
        </div>
    </div>

    <script>
        window.ADMIN_CONFIG = <?= json_encode($adminConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= backoffice_e(backoffice_asset('js/admin.js')) ?>"></script>
    <?php if ($pageScripts !== '') : ?>
        <?= $pageScripts ?>
    <?php endif; ?>
</body>
</html>
