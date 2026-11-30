<?php

declare(strict_types=1);

class SettingsSeeder
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
            return;
        }

        if (!class_exists('Connection')) {
            require_once __DIR__ . '/../Connection.php';
        }

        $this->pdo = Connection::getInstance();
    }

    public function run(): void
    {
        $settings = [
            [
                'key' => 'site_name',
                'value' => 'Tourisme Ivoire',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Nom officiel de la plateforme',
            ],
            [
                'key' => 'site_tagline',
                'value' => "Découvrez la Côte d'Ivoire authentique",
                'type' => 'string',
                'group' => 'general',
                'description' => 'Slogan principal affiché sur le site et l’application mobile',
            ],
            [
                'key' => 'site_description',
                'value' => "Plateforme officielle de promotion touristique et culturelle de la Côte d'Ivoire.",
                'type' => 'string',
                'group' => 'general',
                'description' => 'Description générale de la plateforme',
            ],
            [
                'key' => 'default_language',
                'value' => 'fr',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Langue par défaut de la plateforme',
            ],
            [
                'key' => 'timezone',
                'value' => 'Africa/Abidjan',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Fuseau horaire par défaut',
            ],
            [
                'key' => 'contact_email',
                'value' => 'contact@tourismeivoire.ci',
                'type' => 'string',
                'group' => 'contact',
                'description' => 'Adresse e-mail de contact principale',
            ],
            [
                'key' => 'contact_phone',
                'value' => '+225 27 20 00 00 00',
                'type' => 'string',
                'group' => 'contact',
                'description' => 'Numéro de téléphone de contact',
            ],
            [
                'key' => 'contact_address',
                'value' => "Plateau, Abidjan, Côte d'Ivoire",
                'type' => 'string',
                'group' => 'contact',
                'description' => 'Adresse physique de l’office du tourisme',
            ],
            [
                'key' => 'social_links',
                'value' => '{"facebook":"","instagram":"","twitter":"","youtube":""}',
                'type' => 'json',
                'group' => 'social',
                'description' => 'Liens vers les réseaux sociaux officiels',
            ],
            [
                'key' => 'items_per_page',
                'value' => '12',
                'type' => 'integer',
                'group' => 'display',
                'description' => 'Nombre d’éléments affichés par page dans les listes',
            ],
            [
                'key' => 'maintenance_mode',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'system',
                'description' => 'Active ou désactive le mode maintenance',
            ],
            [
                'key' => 'allow_registration',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'auth',
                'description' => 'Autorise l’inscription de nouveaux utilisateurs',
            ],
            [
                'key' => 'seo_meta_title',
                'value' => "Tourisme Ivoire - Explorez la Côte d'Ivoire",
                'type' => 'string',
                'group' => 'seo',
                'description' => 'Titre SEO par défaut',
            ],
            [
                'key' => 'seo_meta_description',
                'value' => "Destinations, sites touristiques, activités, patrimoine culturel, actualités et événements en Côte d'Ivoire.",
                'type' => 'string',
                'group' => 'seo',
                'description' => 'Méta-description SEO par défaut',
            ],
        ];

        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO application_settings (`key`, value, type, `group`, description)
             VALUES (:key, :value, :type, :group, :description)'
        );

        foreach ($settings as $setting) {
            $stmt->execute([
                ':key' => $setting['key'],
                ':value' => $setting['value'],
                ':type' => $setting['type'],
                ':group' => $setting['group'],
                ':description' => $setting['description'],
            ]);
        }
    }
}
