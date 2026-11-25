<?php
declare(strict_types=1);

function client_render_sidebar(?array $user, string $page): void {
    $activePage = match ($page) {
        'profile_edit', 'profile_photo_setup' => 'profile',
        'destination' => 'explore',
        'video', 'video_studio' => 'videos',
        'offline_library' => 'settings',
        'actualites', 'promotions', 'hebergements', 'activites' => 'decouvrir',
        default => $page,
    };

    $navigation = [
        'dashboard' => 'Accueil',
        'explore' => 'Explorer',
        'map' => 'Carte',
        'heritage' => 'Patrimoine',
        'transport' => 'Transport',
        'videos' => 'Vidéos',
        'decouvrir' => 'À découvrir',
        'profile' => 'Mon profil',
        'passport' => 'Passeport',
        'reservations' => 'Réservations',
        'favorites' => 'Favoris',
        'notifications' => 'Notifications',
        'settings' => 'Paramètres',
    ];
    $guestNavigation = [
        'dashboard' => 'Accueil',
        'explore' => 'Explorer',
        'videos' => 'Vidéos',
        'decouvrir' => 'À découvrir',
        'profile' => 'Mon profil',
    ];
    ?>
    <aside class="portal-sidebar" id="portal-nav" aria-label="Navigation principale">
        <div class="portal-side-label"><?= $user ? 'Espace voyageur' : 'Tourisme Ivoire' ?></div>

        <nav class="portal-sidebar-nav">
            <?php foreach ($user ? $navigation : $guestNavigation as $key => $label): ?>
                <a class="portal-nav-link<?= $activePage === $key ? ' is-active' : '' ?>"
                   href="?page=<?= client_h($key) ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>>
                    <?= client_h($label) ?>
                    <?php if ($key === 'notifications' && !empty($GLOBALS['unread_count'])): ?>
                        <span class="portal-nav-count" data-sidebar-notification-count><?= (int)$GLOBALS['unread_count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($user): ?>
            <form method="post" action="?page=dashboard" class="portal-logout-form">
                <?= client_csrf_field() ?>
                <input type="hidden" name="action" value="logout">
                <button class="portal-btn-logout" type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a class="portal-nav-link" href="?page=login">Connexion</a>
            <a class="portal-nav-link" href="?page=register">Créer un compte</a>
        <?php endif; ?>
    </aside>
    <?php
}
