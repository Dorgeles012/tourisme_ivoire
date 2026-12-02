<?php
/**
 * Back Office - Primary navigation
 */
?>
<aside class="admin-sidebar" id="sidebar" aria-label="Navigation principale">
    <div class="sidebar-brand">
        <a class="brand-lockup" href="/backoffice/pages/dashboard.php" aria-label="Accueil du back-office">
            <span class="brand-mark">TI</span>
            <span class="brand-copy">
                <strong>Tourisme Ivoire</strong>
                <small>Console d’administration</small>
            </span>
        </a>
        <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Fermer le menu">×</button>
    </div>

    <nav class="sidebar-nav">
        <a class="nav-link" href="/backoffice/pages/dashboard.php">
            <span class="nav-icon" aria-hidden="true">⌂</span><span>Tableau de bord</span>
        </a>

        <div class="sidebar-section">Site & contenu</div>
        <a class="nav-link" href="/backoffice/pages/pages-manager/index.php">
            <span class="nav-icon" aria-hidden="true">▤</span><span>Pages du site</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/sections/index.php">
            <span class="nav-icon" aria-hidden="true">☷</span><span>Sections</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/carousels/index.php">
            <span class="nav-icon" aria-hidden="true">▧</span><span>Carrousels</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/placements/index.php">
            <span class="nav-icon" aria-hidden="true">⌖</span><span>Placements</span>
        </a>

        <div class="sidebar-section">Destinations</div>
        <a class="nav-link" href="/backoffice/pages/destinations/index.php">
            <span class="nav-icon" aria-hidden="true">⌖</span><span>Destinations</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/tourist-sites/index.php">
            <span class="nav-icon" aria-hidden="true">⌂</span><span>Sites touristiques</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/regions/index.php">
            <span class="nav-icon" aria-hidden="true">◉</span><span>Régions</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/categories/index.php">
            <span class="nav-icon" aria-hidden="true">◇</span><span>Catégories</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/activities/index.php">
            <span class="nav-icon" aria-hidden="true">✦</span><span>Activités</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/heritage/index.php">
            <span class="nav-icon" aria-hidden="true">◈</span><span>Patrimoine</span>
        </a>

        <div class="sidebar-section">Actualités & médias</div>
        <a class="nav-link" href="/backoffice/pages/news/index.php">
            <span class="nav-icon" aria-hidden="true">▣</span><span>Actualités</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/events/index.php">
            <span class="nav-icon" aria-hidden="true">◷</span><span>Événements</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/galleries/index.php">
            <span class="nav-icon" aria-hidden="true">▦</span><span>Galeries</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/media/index.php">
            <span class="nav-icon" aria-hidden="true">▤</span><span>Médiathèque</span>
        </a>

        <div class="sidebar-section">Administration</div>
        <a class="nav-link" href="/backoffice/pages/users/index.php">
            <span class="nav-icon" aria-hidden="true">♙</span><span>Utilisateurs</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/settings/index.php">
            <span class="nav-icon" aria-hidden="true">⚙</span><span>Paramètres</span>
        </a>
        <a class="nav-link" href="/backoffice/pages/logs/index.php">
            <span class="nav-icon" aria-hidden="true">≋</span><span>Journaux d’activité</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <span class="sidebar-status"><span class="status-dot"></span>Plateforme connectée</span>
        <a class="sidebar-site-link" href="/" target="_blank" rel="noopener">↗&nbsp; Voir le site public</a>
    </div>
</aside>
<button class="sidebar-overlay" id="sidebarOverlay" type="button" aria-label="Fermer le menu"></button>
