<?php
/**
 * Back Office - Global top bar
 */
$headerConfig = (static function (): array {
    return require __DIR__ . '/../config/config.php';
})();
$apiBaseUrl = rtrim((string) $headerConfig['api']['base_url'], '/');
$apiBaseUrl = preg_replace('#/api/v1$#i', '', $apiBaseUrl) ?? $apiBaseUrl;
$headerModule = basename(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
$headerTitles = [
    'dashboard.php' => 'Tableau de bord',
    'pages-manager' => 'Pages du site',
    'sections' => 'Sections',
    'carousels' => 'Carrousels',
    'placements' => 'Placements',
    'destinations' => 'Destinations',
    'tourist-sites' => 'Sites touristiques',
    'regions' => 'Régions',
    'categories' => 'Catégories',
    'activities' => 'Activités',
    'heritage' => 'Patrimoine',
    'news' => 'Actualités',
    'events' => 'Événements',
    'galleries' => 'Galeries',
    'media' => 'Médiathèque',
    'users' => 'Utilisateurs',
    'settings' => 'Paramètres',
    'logs' => 'Journaux d’activité',
];
$headerPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$headerTitle = $headerTitles[$headerModule] ?? $headerTitles[$headerPage] ?? 'Administration';
?>
<script>
window.APP_CONFIG = Object.assign(window.APP_CONFIG || {}, {
    apiBase: <?= json_encode($apiBaseUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
});
</script>
<header class="admin-header">
    <div class="header-leading">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false">
            <span aria-hidden="true">☰</span>
        </button>
        <div class="header-heading">
            <span class="header-eyebrow">ESPACE D’ADMINISTRATION</span>
            <strong><?= htmlspecialchars($headerTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
        </div>
    </div>

    <div class="header-actions">
        <button class="btn-icon theme-toggle" id="themeToggle" type="button" onclick="toggleDarkMode()" aria-label="Changer le thème" title="Changer le thème">
            <span aria-hidden="true">◐</span>
        </button>
        <div class="user-menu" id="userMenu">
            <button class="user-menu-trigger" id="userMenuToggle" type="button" aria-expanded="false" aria-controls="userDropdown">
                <span class="user-avatar" id="adminAvatar">TI</span>
                <span class="user-meta">
                    <strong id="adminName">Administrateur</strong>
                    <small>Super administrateur</small>
                </span>
                <span class="user-chevron" aria-hidden="true">⌄</span>
            </button>
            <div class="user-dropdown" id="userDropdown" hidden>
                <a href="/backoffice/pages/settings/index.php">Paramètres du compte</a>
                <button type="button" onclick="logout()">Déconnexion</button>
            </div>
        </div>
    </div>
</header>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const user = JSON.parse(localStorage.getItem('admin_user') || '{}');
    const name = [user.first_name, user.last_name].filter(Boolean).join(' ').trim() || user.name || 'Administrateur';
    const nameEl = document.getElementById('adminName');
    const avatarEl = document.getElementById('adminAvatar');
    const dateEl = document.getElementById('headerDate');
    if (nameEl) nameEl.textContent = name;
    if (avatarEl) avatarEl.textContent = name.split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase();
    if (dateEl) dateEl.textContent = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full' }).format(new Date());

    const userMenu = document.getElementById('userMenu');
    const userToggle = document.getElementById('userMenuToggle');
    const userDropdown = document.getElementById('userDropdown');
    userToggle?.addEventListener('click', () => {
        const isOpen = userDropdown.hidden;
        userDropdown.hidden = !isOpen;
        userToggle.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('click', event => {
        if (userMenu && !userMenu.contains(event.target)) {
            userDropdown.hidden = true;
            userToggle?.setAttribute('aria-expanded', 'false');
        }
    });
});
</script>
