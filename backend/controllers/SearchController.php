<?php
declare(strict_types=1);

class SearchController
{
    public function search(array $params = []): void
    {
        $query = trim(query_param('q', ''));
        $type = query_param('type', 'all');
        $regionId = query_param('region_id');
        $categoryId = query_param('category_id');
        $page = (int) query_param('page', 1);
        $perPage = min((int) query_param('per_page', 15), 50);

        if ($query === '' && !$regionId && !$categoryId) {
            error_response('Veuillez saisir un terme de recherche.', 400);
        }

        $results = [];

        if ($type === 'all' || $type === 'destinations') {
            $repo = new DestinationRepository();
            $items = $repo->search($query, $page, $perPage);
            foreach ($items as &$item) $item['_type'] = 'destination';
            $results = array_merge($results, $items);
        }

        if ($type === 'all' || $type === 'tourist_sites') {
            $repo = new TouristSiteRepository();
            $items = $repo->search($query, $page, $perPage);
            foreach ($items as &$item) $item['_type'] = 'tourist_site';
            $results = array_merge($results, $items);
        }

        if ($type === 'all' || $type === 'activities') {
            $repo = new ActivityRepository();
            $items = $repo->search($query, $page, $perPage);
            foreach ($items as &$item) $item['_type'] = 'activity';
            $results = array_merge($results, $items);
        }

        if ($type === 'all' || $type === 'heritage') {
            $repo = new HeritageRepository();
            $items = $repo->search($query, $page, $perPage);
            foreach ($items as &$item) $item['_type'] = 'heritage';
            $results = array_merge($results, $items);
        }

        if ($type === 'all' || $type === 'news') {
            $repo = new NewsRepository();
            $items = $repo->findAll(['search' => $query, 'status' => 'published'], $page, $perPage, 'published_at', 'DESC');
            foreach ($items as &$item) $item['_type'] = 'news';
            $results = array_merge($results, $items);
        }

        if ($type === 'all' || $type === 'events') {
            $repo = new EventRepository();
            $items = $repo->findAll(['search' => $query, 'status' => 'published'], $page, $perPage, 'start_date', 'ASC');
            foreach ($items as &$item) $item['_type'] = 'event';
            $results = array_merge($results, $items);
        }

        success_response([
            'query' => $query,
            'type' => $type,
            'results' => $results,
            'count' => count($results),
        ], 'Résultats de recherche.');
    }
}
