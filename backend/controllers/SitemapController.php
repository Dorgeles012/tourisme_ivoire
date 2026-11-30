<?php

declare(strict_types=1);

class SitemapController
{
    private const RESOURCES = [
        ['table'=>'destinations','type'=>'destinations','visibility'=>"status = 'published'"],
        ['table'=>'tourist_sites','type'=>'sites-touristiques','visibility'=>"status = 'published'"],
        ['table'=>'activities','type'=>'activites','visibility'=>"status = 'published'"],
        ['table'=>'heritage','type'=>'patrimoine','visibility'=>"status = 'published'"],
        ['table'=>'news','type'=>'actualites','visibility'=>"status = 'published'"],
        ['table'=>'events','type'=>'evenements','visibility'=>"status = 'published'"],
        ['table'=>'regions','type'=>'regions','visibility'=>'is_active = 1'],
    ];

    public function index(array $params = []): void
    {
        $app = require __DIR__ . '/../config/app.php';
        $base = rtrim((string) env('CLIENT_URL', $app['url'] ?? ''), '/');
        $pdo = Connection::getInstance();
        $urls = [$base . '/', $base . '/decouvrir'];
        foreach (self::RESOURCES as $resource) {
            $stmt = $pdo->query("SELECT slug, updated_at FROM `{$resource['table']}` WHERE {$resource['visibility']}");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $urls[] = $base . '/' . $resource['type'] . '/' . rawurlencode((string) $row['slug']);
            }
        }
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) echo '<url><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></url>';
        echo '</urlset>';
        exit;
    }
}
