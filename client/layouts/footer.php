<?php

declare(strict_types=1);

$settings = site_settings();
$siteName = (string) ($settings['site_name'] ?? $settings['app_name'] ?? APP_DISPLAY_NAME);
$siteTagline = (string) ($settings['site_tagline'] ?? $settings['site_description'] ?? '');
$contactEmail = (string) ($settings['contact_email'] ?? '');
$contactPhone = (string) ($settings['contact_phone'] ?? '');
$contactAddress = (string) ($settings['contact_address'] ?? '');

$socialLinks = array_filter([
    'Facebook' => $settings['social_facebook'] ?? $settings['facebook_url'] ?? null,
    'Instagram' => $settings['social_instagram'] ?? $settings['instagram_url'] ?? null,
    'X / Twitter' => $settings['social_twitter'] ?? $settings['twitter_url'] ?? null,
    'YouTube' => $settings['social_youtube'] ?? $settings['youtube_url'] ?? null,
]);
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="<?= e(url('/')) ?>" class="footer-logo">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="16" cy="16" r="13"/>
                            <path d="M16 3v26M3 16h26M7.5 8.5c4.5 2.5 12.5 2.5 17 0M7.5 23.5c4.5-2.5 12.5-2.5 17 0"/>
                        </svg>
                    </span>
                    <span><?= e($siteName) ?></span>
                </a>
                <?php if ($siteTagline !== ''): ?>
                    <p class="footer-tagline"><?= e($siteTagline) ?></p>
                <?php endif; ?>

                <?php if ($socialLinks !== []): ?>
                    <div class="footer-socials">
                        <?php foreach ($socialLinks as $network => $href): ?>
                            <a href="<?= e((string) $href) ?>" target="_blank" rel="noopener noreferrer" class="social-pill" aria-label="<?= e($network) ?>">
                                <?= e($network) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="footer-col">
                <h3 class="footer-heading">Explorer</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(url('/decouvrir')) ?>">Découvrir le pays</a></li>
                    <li><a href="<?= e(url('/destinations')) ?>">Destinations</a></li>
                    <li><a href="<?= e(url('/sites-touristiques')) ?>">Sites touristiques</a></li>
                    <li><a href="<?= e(url('/regions')) ?>">Régions</a></li>
                    <li><a href="<?= e(url('/activites')) ?>">Activités</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3 class="footer-heading">Culture & Agenda</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(url('/patrimoine')) ?>">Patrimoine culturel</a></li>
                    <li><a href="<?= e(url('/evenements')) ?>">Événements à venir</a></li>
                    <li><a href="<?= e(url('/actualites')) ?>">Actualités</a></li>
                    <li><a href="<?= e(url('/galeries')) ?>">Galeries photos</a></li>
                    <li><a href="<?= e(url('/recherche')) ?>">Recherche avancée</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3 class="footer-heading">Informations</h3>
                <ul class="footer-links">
                    <li><a href="<?= e(url('/contact')) ?>">Nous contacter</a></li>
                    <li><a href="<?= e(url('/mentions-legales')) ?>">Mentions légales</a></li>
                    <li><a href="<?= e(url('/confidentialite')) ?>">Politique de confidentialité</a></li>
                    <?php if ($contactEmail !== ''): ?>
                        <li><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></li>
                    <?php endif; ?>
                    <?php if ($contactPhone !== ''): ?>
                        <li><a href="tel:<?= e($contactPhone) ?>"><?= e($contactPhone) ?></a></li>
                    <?php endif; ?>
                    <?php if ($contactAddress !== ''): ?>
                        <li class="footer-address"><?= e($contactAddress) ?></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e($siteName) ?>. Tous droits réservés.</p>
            <div class="footer-bottom-links">
                <a href="<?= e(url('/mentions-legales')) ?>">Mentions légales</a>
                <span aria-hidden="true">·</span>
                <a href="<?= e(url('/confidentialite')) ?>">Confidentialité</a>
            </div>
        </div>
    </div>
</footer>
