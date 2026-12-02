<?php
/**
 * Back Office - Header
 */
$adminUser = json_decode($_COOKIE['admin_user'] ?? '{}', true);
$headerConfig = (static function (): array {
    return require __DIR__ . '/../config/config.php';
})();
$apiBaseUrl = rtrim((string) $headerConfig['api']['base_url'], '/');
$apiBaseUrl = preg_replace('#/api/v1$#i', '', $apiBaseUrl) ?? $apiBaseUrl;
?>
<script>
window.APP_CONFIG = Object.assign(window.APP_CONFIG || {}, {
    apiBase: <?= json_encode($apiBaseUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
});
</script>
<header class="admin-header">
    <div style="display:flex; align-items:center; gap:16px;">
        <button class="btn-icon" onclick="toggleSidebar()" style="display:none;" id="menuToggle">☰</button>
        <div class="header-search">
            <input type="text" placeholder="Rechercher..." id="globalSearch">
        </div>
    </div>
    <div class="header-actions">
        <button class="btn-icon" onclick="toggleDarkMode()" title="Mode sombre">🌓</button>
        <button class="btn-icon" title="Notifications">🔔</button>
        <div class="user-menu" onclick="document.getElementById('userDropdown').classList.toggle('active')">
            <span id="adminName">Super Admin</span>
            <div id="userDropdown" style="display:none; position:absolute; right:24px; top:60px; background:var(--bg-card); border:1px solid var(--border); border-radius:8px; box-shadow:var(--shadow-lg); min-width:160px; z-index:200;">
                <a href="/backoffice/pages/settings/index.php" style="display:block; padding:10px 16px; color:var(--text-primary);">⚙️ Paramètres</a>
                <a href="#" onclick="logout(); return false;" style="display:block; padding:10px 16px; color:var(--danger);">🚪 Déconnexion</a>
            </div>
        </div>
    </div>
</header>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const user = JSON.parse(localStorage.getItem('admin_user') || '{}');
    const nameEl = document.getElementById('adminName');
    if (nameEl && user.first_name) nameEl.textContent = user.first_name + ' ' + (user.last_name || '');
});
</script>
