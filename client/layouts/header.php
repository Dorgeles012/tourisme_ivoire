<?php

declare(strict_types=1);

$settings = site_settings();
$siteName = (string) ($settings['site_name'] ?? $settings['app_name'] ?? APP_DISPLAY_NAME);
$siteLogo = !empty($settings['site_logo']) ? media_url((string) $settings['site_logo']) : null;
$user = current_user();
$isAuth = is_authenticated();
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$headerTransparent = !empty($headerTransparent);

// Check unread notifications count when authenticated
$unreadNotifications = 0;
if ($isAuth) {
    $notifResp = api()->get('/notifications', ['unread' => 1, 'per_page' => 1]);
    if (!empty($notifResp['success'])) {
        $pg = api()->extractPagination($notifResp, 1, 1);
        $unreadNotifications = (int) ($notifResp['meta']['unread_count'] ?? $pg['total'] ?? 0);
    }
}

$navLinks = [
    ['label' => 'Accueil', 'href' => url('/'), 'match' => '#^/$#'],
    ['label' => 'Découvrir', 'href' => url('/decouvrir'), 'match' => '#^/decouvrir#'],
    ['label' => 'Destinations', 'href' => url('/destinations'), 'match' => '#^/destinations#'],
    ['label' => 'Sites touristiques', 'href' => url('/sites-touristiques'), 'match' => '#^/sites-touristiques#'],
    ['label' => 'Régions', 'href' => url('/regions'), 'match' => '#^/regions#'],
    ['label' => 'Activités', 'href' => url('/activites'), 'match' => '#^/activites#'],
    ['label' => 'Patrimoine', 'href' => url('/patrimoine'), 'match' => '#^/patrimoine#'],
    ['label' => 'Événements', 'href' => url('/evenements'), 'match' => '#^/evenements#'],
    ['label' => 'Actualités', 'href' => url('/actualites'), 'match' => '#^/actualites#'],
    ['label' => 'Galeries', 'href' => url('/galeries'), 'match' => '#^/galeries#'],
];
?>
<header class="site-header<?= $headerTransparent ? ' is-transparent' : '' ?>" id="siteHeader">
    <div class="container header-inner">
        <a href="<?= e(url('/')) ?>" class="brand-logo" aria-label="<?= e($siteName) ?>">
            <?php if ($siteLogo): ?>
                <img src="<?= e($siteLogo) ?>" alt="<?= e($siteName) ?>" class="brand-logo-img">
            <?php else: ?>
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.2">
                        <circle cx="16" cy="16" r="13"/>
                        <path d="M16 3v26M3 16h26M7.5 8.5c4.5 2.5 12.5 2.5 17 0M7.5 23.5c4.5-2.5 12.5-2.5 17 0"/>
                    </svg>
                </span>
            <?php endif; ?>
            <span class="brand-text"><?= e($siteName) ?></span>
        </a>

        <nav class="primary-nav" aria-label="Navigation principale">
            <ul class="nav-list">
                <?php foreach ($navLinks as $link): ?>
                    <?php $active = (bool) preg_match($link['match'], $currentUri); ?>
                    <li>
                        <a href="<?= e($link['href']) ?>" class="nav-link<?= $active ? ' is-active' : '' ?>">
                            <?= e($link['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="header-actions">
            <button type="button" class="icon-btn" data-theme-toggle aria-label="Changer le thème" title="Mode sombre / clair">◐</button>
            <a href="<?= e(url('/recherche')) ?>" class="icon-btn" aria-label="Rechercher" title="Rechercher">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
            </a>

            <?php if ($isAuth): ?>
                <a href="<?= e(url('/profil/favoris')) ?>" class="icon-btn" aria-label="Mes favoris" title="Mes favoris">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                    </svg>
                </a>

                <a href="<?= e(url('/profil/notifications')) ?>" class="icon-btn has-badge" aria-label="Notifications" title="Notifications">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="badge-dot"><?= $unreadNotifications > 9 ? '9+' : $unreadNotifications ?></span>
                    <?php endif; ?>
                </a>

                <div class="user-menu" data-dropdown>
                    <button type="button" class="user-menu-trigger" aria-expanded="false" aria-haspopup="true">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= e(media_url((string) $user['avatar'])) ?>" alt="<?= e($user['name'] ?? 'Profil') ?>" class="user-avatar-sm">
                        <?php else: ?>
                            <span class="user-avatar-initials">
                                <?= e(mb_strtoupper(mb_substr((string) ($user['name'] ?? $user['first_name'] ?? 'U'), 0, 1))) ?>
                            </span>
                        <?php endif; ?>
                        <span class="user-name-short"><?= e($user['first_name'] ?? $user['name'] ?? 'Mon compte') ?></span>
                        <svg viewBox="0 0 20 20" fill="currentColor" class="chevron-sm">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="user-dropdown" role="menu">
                        <a href="<?= e(url('/profil')) ?>" class="dropdown-item" role="menuitem">Mon profil</a>
                        <a href="<?= e(url('/profil/modifier')) ?>" class="dropdown-item" role="menuitem">Modifier mon profil</a>
                        <a href="<?= e(url('/profil/favoris')) ?>" class="dropdown-item" role="menuitem">Mes favoris</a>
                        <a href="<?= e(url('/profil/notifications')) ?>" class="dropdown-item" role="menuitem">Notifications</a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= e(url('/deconnexion')) ?>" class="dropdown-item text-danger" role="menuitem">Déconnexion</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e(url('/connexion')) ?>" class="btn btn-sm btn-ghost-light header-login-btn">Connexion</a>
                <a href="<?= e(url('/inscription')) ?>" class="btn btn-sm btn-primary header-register-btn">S'inscrire</a>
            <?php endif; ?>

            <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mobileDrawer">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-drawer" id="mobileDrawer" aria-hidden="true">
    <div class="mobile-drawer-backdrop" data-close-drawer></div>
    <div class="mobile-drawer-panel">
        <div class="mobile-drawer-header">
            <span class="brand-text"><?= e($siteName) ?></span>
            <button type="button" class="icon-btn" data-close-drawer aria-label="Fermer le menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <nav class="mobile-drawer-nav" aria-label="Menu mobile">
            <?php foreach ($navLinks as $link): ?>
                <?php $active = (bool) preg_match($link['match'], $currentUri); ?>
                <a href="<?= e($link['href']) ?>" class="mobile-nav-link<?= $active ? ' is-active' : '' ?>">
                    <?= e($link['label']) ?>
                </a>
            <?php endforeach; ?>
            <a href="<?= e(url('/recherche')) ?>" class="mobile-nav-link">Recherche</a>
            <a href="<?= e(url('/contact')) ?>" class="mobile-nav-link">Contact</a>
        </nav>
        <div class="mobile-drawer-footer">
            <?php if ($isAuth): ?>
                <a href="<?= e(url('/profil')) ?>" class="btn btn-outline btn-block">Mon profil</a>
                <a href="<?= e(url('/profil/favoris')) ?>" class="btn btn-outline btn-block">Mes favoris</a>
                <a href="<?= e(url('/deconnexion')) ?>" class="btn btn-primary btn-block">Déconnexion</a>
            <?php else: ?>
                <a href="<?= e(url('/connexion')) ?>" class="btn btn-outline btn-block">Connexion</a>
                <a href="<?= e(url('/inscription')) ?>" class="btn btn-primary btn-block">Créer un compte</a>
            <?php endif; ?>
        </div>
    </div>
</div>
