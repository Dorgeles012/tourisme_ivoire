<?php
declare(strict_types=1);

function render_institutional_page(string $type): void
{
    $settings = site_settings();
    $title = match ($type) {
        'contact' => 'Contact',
        'privacy' => 'Politique de confidentialité',
        default => 'Mentions légales',
    };
    $pageTitle = $title . ' — Tourisme Ivoire';
    ob_start();
    ?>
    <section class="container catalog-page institutional-page">
        <p class="eyebrow">Tourisme Ivoire</p><h1><?= e($title) ?></h1>
        <?php if ($type === 'contact'): ?>
            <p>Pour toute demande d’information, contactez l’équipe Tourisme Ivoire à partir des coordonnées publiées par la plateforme.</p>
            <?php if (!empty($settings['contact_email'])): ?><p><strong>E-mail :</strong> <a href="mailto:<?= e($settings['contact_email']) ?>"><?= e($settings['contact_email']) ?></a></p><?php endif; ?>
            <?php if (!empty($settings['contact_phone'])): ?><p><strong>Téléphone :</strong> <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', (string) $settings['contact_phone'])) ?>"><?= e($settings['contact_phone']) ?></a></p><?php endif; ?>
            <?php if (!empty($settings['contact_address'])): ?><p><strong>Adresse :</strong> <?= e($settings['contact_address']) ?></p><?php endif; ?>
        <?php elseif ($type === 'privacy'): ?>
            <h2>Données de compte</h2><p>Les informations de compte servent à fournir les fonctions de connexion, de profil, de favoris et de notifications. Les mots de passe sont conservés sous forme hachée.</p>
            <h2>Cookies et session</h2><p>Le portail utilise une session sécurisée pour maintenir la connexion. Les choix d’affichage enregistrés dans le navigateur peuvent être supprimés depuis les paramètres du navigateur.</p>
            <h2>Demandes relatives aux données</h2><p>Pour demander l’accès, la correction ou la suppression de vos informations, utilisez les coordonnées de contact affichées sur cette page.</p>
        <?php else: ?>
            <h2>Éditeur</h2><p><?= e($settings['site_name'] ?? 'Tourisme Ivoire') ?></p>
            <?php if (!empty($settings['contact_address'])): ?><p><?= e($settings['contact_address']) ?></p><?php endif; ?>
            <?php if (!empty($settings['contact_email'])): ?><p><?= e($settings['contact_email']) ?></p><?php endif; ?>
            <h2>Contenus</h2><p>Les fiches et informations touristiques visibles sur le portail sont publiées par les administrateurs de la plateforme. Les demandes de correction peuvent être adressées aux coordonnées de contact ci-dessus.</p>
        <?php endif; ?>
    </section>
    <?php
    $content = (string) ob_get_clean();
    include CLIENT_LAYOUTS . '/main.php';
}
