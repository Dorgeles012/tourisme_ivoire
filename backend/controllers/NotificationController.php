<?php
declare(strict_types=1);

class NotificationController
{
    private NotificationRepository $repo;
    public function __construct() { $this->repo = new NotificationRepository(); }

    public function index(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $page = (int) query_param('page', 1);
        $items = $this->repo->findByUser($userId, $page);
        $unread = $this->repo->unreadCount($userId);
        success_response(['notifications' => $items, 'unread_count' => $unread]);
    }

    public function markAsRead(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $this->repo->markAsRead($id, App\Middlewares\AuthMiddleware::id() ?? 0);
        success_response(null, 'Notification marquée comme lue.');
    }

    public function markAllAsRead(array $params = []): void
    {
        $userId = App\Middlewares\AuthMiddleware::id();
        $this->repo->markAllAsRead($userId);
        success_response(null, 'Toutes les notifications marquées comme lues.');
    }
}
