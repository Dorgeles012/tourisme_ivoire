<?php

declare(strict_types=1);

/** Public slug lookup. Only published content and active catalog records are returned. */
class PublicContentController
{
    private const TABLES = [
        'destinations' => ['destinations', 'status'],
        'tourist-sites' => ['tourist_sites', 'status'],
        'activities' => ['activities', 'status'],
        'heritage' => ['heritage', 'status'],
        'news' => ['news', 'status'],
        'events' => ['events', 'status'],
        'regions' => ['regions', 'is_active'],
        'galleries' => ['galleries', 'is_active'],
    ];

    public function show(array $params = []): void
    {
        $type = (string) ($params['type'] ?? '');
        $slug = trim((string) ($params['slug'] ?? ''));
        if (!isset(self::TABLES[$type]) || $slug === '') not_found_response('Contenu introuvable.');

        [$table, $visibility] = self::TABLES[$type];
        $condition = $visibility === 'status' ? "status = 'published'" : 'is_active = 1';
        $stmt = Connection::getInstance()->prepare("SELECT * FROM `{$table}` WHERE slug = :slug AND {$condition} LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) not_found_response('Contenu introuvable.');
        success_response($item);
    }
}
