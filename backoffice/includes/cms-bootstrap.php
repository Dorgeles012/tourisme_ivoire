<?php

declare(strict_types=1);

/**
 * Shared CMS Bootstrap, Authentication Guard (super_admin only),
 * API Helper, and Back Office Shell Layout for Tourisme Ivoire.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$projectRoot = dirname(__DIR__, 2);
$appConfigFile = $projectRoot . '/backend/config/app.php';
$authConfigFile = $projectRoot . '/backend/config/auth.php';

$appConfig = file_exists($appConfigFile) ? require $appConfigFile : [];
$authConfig = file_exists($authConfigFile) ? require $authConfigFile : [];

if (!defined('TI_APP_NAME')) {
    define('TI_APP_NAME', (string) ($appConfig['name'] ?? 'Tourisme Ivoire'));
}
if (!defined('TI_API_BASE_URL')) {
    $envApi = getenv('API_BASE_URL');
    $baseUrl = is_string($envApi) && $envApi !== ''
        ? rtrim($envApi, '/')
        : rtrim((string) ($appConfig['url'] ?? 'http://localhost:8000'), '/') . '/api/v1';
    define('TI_API_BASE_URL', $baseUrl);
}
if (!defined('TI_UPLOAD_CONFIG')) {
    define('TI_UPLOAD_CONFIG', $appConfig['upload'] ?? [
        'max_size' => 10485760,
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'pdf'],
        'image_max_width' => 1920,
        'image_max_height' => 1080,
        'image_quality' => 82,
    ]);
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('cms_backoffice_base_url')) {
    function cms_backoffice_base_url(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $pos = strpos($scriptName, '/pages/');
        if ($pos !== false) {
            return substr($scriptName, 0, $pos);
        }
        $posBo = strpos($scriptName, '/backoffice');
        if ($posBo !== false) {
            return substr($scriptName, 0, $posBo + strlen('/backoffice'));
        }
        return '../..';
    }
}

if (!function_exists('cms_url')) {
    function cms_url(string $path): string
    {
        $base = rtrim(cms_backoffice_base_url(), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('cms_csrf_token')) {
    function cms_csrf_token(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('cms_verify_csrf')) {
    function cms_verify_csrf(?string $token): bool
    {
        if ($token === null || $token === '' || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('cms_current_user')) {
    function cms_current_user(): ?array
    {
        $user = $_SESSION['user'] ?? null;
        return is_array($user) ? $user : null;
    }
}

if (!function_exists('cms_access_token')) {
    function cms_access_token(): string
    {
        return (string) ($_SESSION['access_token'] ?? $_SESSION['token'] ?? '');
    }
}

if (!function_exists('cms_allowed_roles')) {
    function cms_allowed_roles(): array
    {
        return ['super_admin', 'user'];
    }
}

if (!function_exists('cms_api_request')) {
    /**
     * Perform a server-side HTTP request to the backend REST API.
     *
     * @return array{ok: bool, status: int, data: mixed, message: string, raw?: string}
     */
    function cms_api_request(string $method, string $endpoint, ?array $payload = null): array
    {
        $url = str_starts_with($endpoint, 'http')
            ? $endpoint
            : TI_API_BASE_URL . '/' . ltrim($endpoint, '/');

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];
        $token = cms_access_token();
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $body = $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }
            $response = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($response === false) {
                return ['ok' => false, 'status' => 0, 'data' => null, 'message' => $error ?: 'API unreachable'];
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => strtoupper($method),
                    'header' => implode("\r\n", $headers),
                    'content' => $body ?? '',
                    'ignore_errors' => true,
                    'timeout' => 15,
                ],
            ]);
            $response = @file_get_contents($url, false, $context);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $status = (int) $m[1];
            }
            if ($response === false) {
                return ['ok' => false, 'status' => 0, 'data' => null, 'message' => 'API unreachable'];
            }
        }

        $decoded = json_decode((string) $response, true);
        $ok = $status >= 200 && $status < 300;
        $message = is_array($decoded) ? (string) ($decoded['message'] ?? ($ok ? 'OK' : 'Request failed')) : 'Invalid JSON response';

        return [
            'ok' => $ok && (($decoded['success'] ?? true) !== false),
            'status' => $status,
            'data' => is_array($decoded) ? ($decoded['data'] ?? $decoded) : null,
            'message' => $message,
            'raw' => (string) $response,
        ];
    }
}

if (!function_exists('cms_handle_session_actions')) {
    function cms_handle_session_actions(): ?string
    {
        if (isset($_GET['action']) && $_GET['action'] === 'logout') {
            unset($_SESSION['user'], $_SESSION['access_token'], $_SESSION['token']);
            $cleanUrl = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?') ?: './';
            header('Location: ' . $cleanUrl);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_cms_auth_action']) && $_POST['_cms_auth_action'] === 'login') {
            if (!cms_verify_csrf($_POST['_csrf_token'] ?? null)) {
                return 'Jeton CSRF invalide. Veuillez réessayer.';
            }

            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if ($email === '' || $password === '') {
                return 'Veuillez saisir votre email et votre mot de passe.';
            }

            $res = cms_api_request('POST', '/auth/login', [
                'email' => $email,
                'password' => $password,
            ]);

            if (!$res['ok'] || !is_array($res['data'])) {
                return $res['message'] !== '' ? $res['message'] : 'Échec de connexion au serveur API.';
            }

            $user = $res['data']['user'] ?? $res['data'];
            $token = (string) ($res['data']['access_token'] ?? $res['data']['token'] ?? '');
            $role = (string) ($user['role'] ?? '');

            if (!in_array($role, cms_allowed_roles(), true) || $role !== 'super_admin') {
                return 'Accès refusé : seul un compte super_admin peut accéder au CMS.';
            }

            $_SESSION['user'] = $user;
            if ($token !== '') {
                $_SESSION['access_token'] = $token;
            }
            session_regenerate_id(true);

            $redirect = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '#') ?: './';
            header('Location: ' . $redirect);
            exit;
        }

        return null;
    }
}

if (!function_exists('cms_require_super_admin')) {
    /**
     * Enforce super_admin role for all CMS pages.
     * Allowed roles in app: super_admin, user. Only super_admin accesses CMS.
     */
    function cms_require_super_admin(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        $loginError = cms_handle_session_actions();
        $user = cms_current_user();

        if ($user === null) {
            $loginPage = dirname(__DIR__) . '/pages/auth/login.php';
            if (file_exists($loginPage)) {
                header('Location: ' . cms_url('pages/auth/login.php'));
                exit;
            }

            http_response_code(401);
            cms_render_login_screen($loginError);
            exit;
        }

        $role = (string) ($user['role'] ?? '');
        if ($role !== 'super_admin') {
            http_response_code(403);
            cms_render_forbidden_screen($role);
            exit;
        }
    }
}

if (!function_exists('cms_render_login_screen')) {
    function cms_render_login_screen(?string $error = null): void
    {
        $csrf = cms_csrf_token();
        ?>
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Connexion Super Admin — <?= e(TI_APP_NAME) ?> CMS</title>
            <link rel="stylesheet" href="<?= e(cms_url('assets/css/cms.css')) ?>">
        </head>
        <body class="cms-auth-body">
            <div class="cms-auth-card">
                <div class="cms-auth-brand">
                    <span class="cms-brand-badge">TI</span>
                    <div>
                        <h1><?= e(TI_APP_NAME) ?></h1>
                        <p>Back Office CMS — Accès Super Admin</p>
                    </div>
                </div>
                <?php if ($error !== null): ?>
                    <div class="cms-alert cms-alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="POST" class="cms-form-stack">
                    <input type="hidden" name="_cms_auth_action" value="login">
                    <input type="hidden" name="_csrf_token" value="<?= e($csrf) ?>">
                    <div class="cms-field">
                        <label for="loginEmail">Adresse email</label>
                        <input id="loginEmail" type="email" name="email" required autocomplete="username" placeholder="admin@tourisme-ivoire.ci">
                    </div>
                    <div class="cms-field">
                        <label for="loginPassword">Mot de passe</label>
                        <input id="loginPassword" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                    </div>
                    <button type="submit" class="cms-btn cms-btn-primary cms-btn-block">Se connecter au CMS</button>
                </form>
                <p class="cms-auth-hint">API : <code><?= e(TI_API_BASE_URL) ?></code></p>
            </div>
        </body>
        </html>
        <?php
    }
}

if (!function_exists('cms_render_forbidden_screen')) {
    function cms_render_forbidden_screen(string $role): void
    {
        ?>
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Accès refusé — <?= e(TI_APP_NAME) ?> CMS</title>
            <link rel="stylesheet" href="<?= e(cms_url('assets/css/cms.css')) ?>">
        </head>
        <body class="cms-auth-body">
            <div class="cms-auth-card">
                <div class="cms-alert cms-alert-danger">
                    <strong>403 — Accès interdit</strong><br>
                    Votre rôle actuel (<code><?= e($role ?: 'inconnu') ?></code>) n'est pas autorisé à administrer le CMS. Seul le rôle <code>super_admin</code> est autorisé.
                </div>
                <a href="?action=logout" class="cms-btn cms-btn-outline cms-btn-block">Changer de compte</a>
            </div>
        </body>
        </html>
        <?php
    }
}

if (!function_exists('cms_nav_items')) {
    function cms_nav_items(): array
    {
        return [
            ['id' => 'placements', 'label' => 'Placements Contenu', 'href' => cms_url('pages/placements/index.php'), 'badge' => 'CORE', 'icon' => 'layers'],
            ['id' => 'pages-manager', 'label' => 'Pages Manager', 'href' => cms_url('pages/pages-manager/index.php'), 'icon' => 'file-text'],
            ['id' => 'sections', 'label' => 'Sections', 'href' => cms_url('pages/sections/index.php'), 'icon' => 'layout'],
            ['id' => 'carousels', 'label' => 'Carrousels', 'href' => cms_url('pages/carousels/index.php'), 'icon' => 'sliders'],
            ['id' => 'media', 'label' => 'Médiathèque', 'href' => cms_url('pages/media/index.php'), 'icon' => 'image'],
            ['id' => 'settings', 'label' => 'Paramètres App', 'href' => cms_url('pages/settings/index.php'), 'icon' => 'settings'],
            ['id' => 'logs', 'label' => 'Logs d\'activité', 'href' => cms_url('pages/logs/index.php'), 'icon' => 'activity'],
        ];
    }
}

if (!function_exists('cms_icon')) {
    function cms_icon(string $name, int $size = 18): string
    {
        $icons = [
            'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
            'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
            'layout' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
            'sliders' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 12h4"/>',
            'image' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
            'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
            'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
            'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
            'arrow-left' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        ];
        $path = $icons[$name] ?? '<circle cx="12" cy="12" r="4"/>';
        return sprintf(
            '<svg width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
            $size,
            $size,
            $path
        );
    }
}

if (!function_exists('cms_render_header')) {
    function cms_render_header(string $pageTitle, string $activeNav = '', array $breadcrumbs = []): void
    {
        $externalHeader = dirname(__DIR__) . '/layouts/header.php';
        if (file_exists($externalHeader)) {
            $title = $pageTitle;
            $activeMenu = $activeNav;
            require $externalHeader;
            return;
        }

        $user = cms_current_user() ?? ['name' => 'Super Admin', 'email' => 'admin@tourisme-ivoire.ci', 'role' => 'super_admin'];
        $csrf = cms_csrf_token();
        $apiUrl = TI_API_BASE_URL;
        $token = cms_access_token();
        ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <title><?= e($pageTitle) ?> — <?= e(TI_APP_NAME) ?> CMS</title>
    <link rel="stylesheet" href="<?= e(cms_url('assets/css/cms.css')) ?>">
    <script>
        window.CMS_CONFIG = {
            apiBaseUrl: <?= json_encode($apiUrl, JSON_UNESCAPED_SLASHES) ?>,
            backofficeBaseUrl: <?= json_encode(cms_backoffice_base_url(), JSON_UNESCAPED_SLASHES) ?>,
            csrfToken: <?= json_encode($csrf) ?>,
            accessToken: <?= json_encode($token) ?>,
            upload: <?= json_encode(TI_UPLOAD_CONFIG) ?>,
            user: <?= json_encode([
                'id' => $user['id'] ?? null,
                'name' => $user['name'] ?? ($user['full_name'] ?? 'Super Admin'),
                'email' => $user['email'] ?? '',
                'role' => $user['role'] ?? 'super_admin',
            ]) ?>
        };
    </script>
</head>
<body class="cms-body">
<div class="cms-shell" id="cmsShell">
    <aside class="cms-sidebar" id="cmsSidebar">
        <div class="cms-sidebar-header">
            <a href="<?= e(cms_url('pages/pages-manager/index.php')) ?>" class="cms-brand">
                <span class="cms-brand-badge">CI</span>
                <div>
                    <strong><?= e(TI_APP_NAME) ?></strong>
                    <small>CMS &bull; Web &amp; Flutter</small>
                </div>
            </a>
            <button type="button" class="cms-sidebar-close" id="cmsSidebarClose" aria-label="Fermer le menu">&times;</button>
        </div>

        <div class="cms-sidebar-section-label">Pilotage CMS</div>
        <nav class="cms-nav" aria-label="Navigation CMS">
            <?php foreach (cms_nav_items() as $item): ?>
                <?php $isActive = $activeNav === $item['id']; ?>
                <a href="<?= e($item['href']) ?>" class="cms-nav-link <?= $isActive ? 'is-active' : '' ?>">
                    <span class="cms-nav-icon"><?= cms_icon($item['icon']) ?></span>
                    <span class="cms-nav-text"><?= e($item['label']) ?></span>
                    <?php if (!empty($item['badge'])): ?>
                        <span class="cms-nav-pill"><?= e($item['badge']) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="cms-sidebar-footer">
            <div class="cms-platform-sync">
                <span class="cms-dot cms-dot-green"></span>
                <span>Flux API Web &amp; Flutter actif</span>
            </div>
            <div class="cms-user-chip">
                <div class="cms-user-avatar"><?= e(strtoupper(substr((string) ($user['name'] ?? 'SA'), 0, 2))) ?></div>
                <div class="cms-user-meta">
                    <strong><?= e((string) ($user['name'] ?? ($user['full_name'] ?? 'Super Admin'))) ?></strong>
                    <span><?= e((string) ($user['role'] ?? 'super_admin')) ?></span>
                </div>
                <a href="?action=logout" class="cms-logout-link" title="Déconnexion">&rarr;</a>
            </div>
        </div>
    </aside>

    <div class="cms-main">
        <header class="cms-topbar">
            <div class="cms-topbar-left">
                <button type="button" class="cms-menu-toggle" id="cmsMenuToggle" aria-label="Ouvrir le menu">&#9776;</button>
                <div>
                    <?php if ($breadcrumbs !== []): ?>
                        <nav class="cms-breadcrumbs" aria-label="Fil d'Ariane">
                            <?php foreach ($breadcrumbs as $idx => $crumb): ?>
                                <?php if ($idx > 0): ?><span class="cms-crumb-sep">/</span><?php endif; ?>
                                <?php if (!empty($crumb['href'])): ?>
                                    <a href="<?= e($crumb['href']) ?>"><?= e($crumb['label']) ?></a>
                                <?php else: ?>
                                    <span><?= e($crumb['label']) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>
                    <h1 class="cms-page-title"><?= e($pageTitle) ?></h1>
                </div>
            </div>
            <div class="cms-topbar-right">
                <span class="cms-env-badge" title="Endpoint API configuré"><?= e(TI_API_BASE_URL) ?></span>
            </div>
        </header>

        <main class="cms-content">
        <?php
    }
}

if (!function_exists('cms_render_footer')) {
    function cms_render_footer(array $extraScripts = []): void
    {
        $externalFooter = dirname(__DIR__) . '/layouts/footer.php';
        if (file_exists($externalFooter)) {
            require $externalFooter;
            return;
        }
        ?>
        </main>
    </div>
</div>

<div class="cms-toast-container" id="cmsToastContainer" aria-live="polite"></div>

<div class="cms-modal" id="cmsConfirmModal" hidden>
    <div class="cms-modal-backdrop" data-close-modal></div>
    <div class="cms-modal-dialog cms-modal-sm" role="dialog" aria-modal="true">
        <div class="cms-modal-header">
            <h3 id="cmsConfirmTitle">Confirmation</h3>
            <button type="button" class="cms-modal-close" data-close-modal>&times;</button>
        </div>
        <div class="cms-modal-body" id="cmsConfirmMessage"></div>
        <div class="cms-modal-footer">
            <button type="button" class="cms-btn cms-btn-outline" data-close-modal>Annuler</button>
            <button type="button" class="cms-btn cms-btn-danger" id="cmsConfirmBtn">Confirmer</button>
        </div>
    </div>
</div>

<script src="<?= e(cms_url('assets/js/cms-api.js')) ?>"></script>
<?php foreach ($extraScripts as $script): ?>
    <script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
        <?php
    }
}
