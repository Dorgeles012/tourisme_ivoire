<?php
declare(strict_types=1);

class DashboardController
{
    public function stats(array $params = []): void
    {
        $db = Connection::getInstance();
        $counts = [];
        $tables = [
            'destinations' => 'destinations',
            'tourist_sites' => 'sites touristiques',
            'regions' => 'régions',
            'categories' => 'catégories',
            'activities' => 'activités',
            'heritage' => 'patrimoine',
            'news' => 'actualités',
            'events' => 'événements',
            'galleries' => 'galeries',
            'media' => 'médias',
            'users' => 'utilisateurs',
        ];

        foreach ($tables as $table => $label) {
            $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM {$table}");
            $stmt->execute();
            $counts[$table] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        }

        // Published vs Draft counts (for tables with status)
        $statusTables = ['destinations', 'tourist_sites', 'activities', 'heritage', 'news', 'events'];
        $published = 0;
        $draft = 0;
        $scheduled = 0;

        foreach ($statusTables as $table) {
            $stmt = $db->prepare("SELECT status, COUNT(*) as cnt FROM {$table} GROUP BY status");
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ($row['status'] === 'published') $published += (int) $row['cnt'];
                elseif ($row['status'] === 'draft') $draft += (int) $row['cnt'];
                elseif ($row['status'] === 'scheduled') $scheduled += (int) $row['cnt'];
            }
        }

        $counts['published'] = $published;
        $counts['draft'] = $draft;
        $counts['scheduled'] = $scheduled;

        success_response($counts, 'Statistiques du tableau de bord.');
    }

    public function recentActivity(array $params = []): void
    {
        $logRepo = new ActivityLogRepository();
        $recent = $logRepo->findRecent(30);
        success_response($recent);
    }
}
