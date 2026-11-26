<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/services/TourismContentService.php';
require_once dirname(__DIR__) . '/services/ReservationService.php';
require_once dirname(__DIR__) . '/services/AuditLogService.php';
require_once dirname(__DIR__) . '/routes/api.php';

function assertThrows(callable $operation, string $class): void
{
    try {
        $operation();
    } catch (Throwable $error) {
        if ($error instanceof $class) return;
        throw new RuntimeException('Unexpected exception: ' . $error::class, 0, $error);
    }
    throw new RuntimeException('Expected exception was not thrown: ' . $class);
}

$pdo = new PDO('sqlite::memory:');
assertThrows(static fn() => TourismContentService::publicIndex($pdo, 'invalid', null), InvalidArgumentException::class);
assertThrows(static fn() => TourismContentService::save($pdo, 'actualites', ['titre' => ''], 1, 'admin'), InvalidArgumentException::class);
assertThrows(static fn() => TourismContentService::save($pdo, 'actualites', [
    'titre' => 'Titre', 'contenu' => 'Texte', 'statut' => 'invalid',
], 1, 'admin'), InvalidArgumentException::class);
assertThrows(static fn() => TourismContentService::save($pdo, 'promotions', [
    'titre' => 'Offre', 'description' => 'Texte', 'date_debut' => '2026-01-02', 'date_fin' => '2026-01-01',
], 1, 'admin'), InvalidArgumentException::class);
assertThrows(static fn() => ReservationService::updateStatus($pdo, 1, 'invalid', 1, 'admin'), InvalidArgumentException::class);

$requiredRoutes = [
    ['POST', '/api/admin/contenus/actualites'],
    ['PUT', '/api/admin/contenus/promotions'],
    ['DELETE', '/api/admin/contenus/activites/7'],
    ['PUT', '/api/admin/reservations/9/status'],
];
foreach ($requiredRoutes as [$expectedMethod, $path]) {
    $found = false;
    foreach (api_route_definitions() as [$method, $pattern]) {
        if ($method === $expectedMethod && preg_match($pattern, $path) === 1) {
            $found = true;
            break;
        }
    }
    if (!$found) throw new RuntimeException('Missing API route: ' . $expectedMethod . ' ' . $path);
}

echo "Tourism content service checks passed.\n";
