<?php

declare(strict_types=1);

$settings = site_settings();
$siteName = (string) ($settings['site_name'] ?? $settings['app_name'] ?? APP_DISPLAY_NAME);
$metaTitle = !empty($pageTitle) ? (string) $pageTitle : $siteName;
$metaDescription = !empty($pageDescription)
    ? (string) $pageDescription
    : (string) ($settings['site_description'] ?? $settings['meta_description'] ?? '');
$flashes = consume_flashes();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($metaTitle) ?></title>
    <?php if ($metaDescription !== ''): ?>
        <meta name="description" content="<?= e($metaDescription) ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <?php if (!empty($useLeaflet)): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>

    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
    <?php foreach (($extraStyles ?? []) as $styleHref): ?>
        <link rel="stylesheet" href="<?= e($styleHref) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= e(trim('app-body ' . ($bodyClass ?? ''))) ?>">
    <?php include CLIENT_LAYOUTS . '/header.php'; ?>

    <?php if ($flashes !== []): ?>
        <div class="flash-container" id="flashContainer" aria-live="polite">
            <?php foreach ($flashes as $flash): ?>
                <div class="toast toast-<?= e($flash['type'] ?? 'info') ?>" role="status">
                    <span><?= e($flash['message'] ?? '') ?></span>
                    <button type="button" class="toast-close" aria-label="Fermer">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <main id="mainContent" class="site-main">
        <?= $content ?? '' ?>
    </main>

    <?php include CLIENT_LAYOUTS . '/footer.php'; ?>

    <!-- Global Lightbox Modal -->
    <div class="lightbox-modal" id="globalLightbox" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Visionneuse média">
        <button type="button" class="lightbox-close" data-lightbox-close aria-label="Fermer">&times;</button>
        <button type="button" class="lightbox-nav lightbox-prev" data-lightbox-prev aria-label="Précédent">&#10094;</button>
        <figure class="lightbox-figure">
            <img src="" alt="" class="lightbox-img" id="lightboxImg">
            <figcaption class="lightbox-caption" id="lightboxCaption"></figcaption>
        </figure>
        <button type="button" class="lightbox-nav lightbox-next" data-lightbox-next aria-label="Suivant">&#10095;</button>
    </div>

    <div class="toast-stack" id="toastStack" aria-live="polite"></div>

    <script>
        window.APP_CONFIG = {
            baseUrl: <?= json_encode(CLIENT_BASE_PATH, JSON_UNESCAPED_SLASHES) ?>,
            apiBaseUrl: <?= json_encode(API_BASE_URL, JSON_UNESCAPED_SLASHES) ?>,
            isAuthenticated: <?= is_authenticated() ? 'true' : 'false' ?>,
            loginUrl: <?= json_encode(url('/connexion'), JSON_UNESCAPED_SLASHES) ?>,
            accessToken: <?= json_encode($_SESSION['auth']['access_token'] ?? $_SESSION['auth']['token'] ?? null) ?>
        };
    </script>

    <?php if (!empty($useLeaflet)): ?>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <?php endif; ?>

    <script src="<?= e(asset('js/services/api.js')) ?>" defer></script>
    <script src="<?= e(asset('js/core/app.js')) ?>" defer></script>
    <script src="<?= e(asset('js/components/carousel.js')) ?>" defer></script>
    <script src="<?= e(asset('js/components/search-bar.js')) ?>" defer></script>
    <script src="<?= e(asset('js/components/favorites.js')) ?>" defer></script>
    <script src="<?= e(asset('js/components/share.js')) ?>" defer></script>
    <script src="<?= e(asset('js/components/lightbox.js')) ?>" defer></script>
    <?php if (!empty($useLeaflet)): ?>
        <script src="<?= e(asset('js/components/map.js')) ?>" defer></script>
    <?php endif; ?>
    <?php foreach (($extraScripts ?? []) as $scriptSrc): ?>
        <script src="<?= e($scriptSrc) ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
