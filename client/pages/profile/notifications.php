<?php
declare(strict_types=1);
require_auth();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $message = 'Jeton de sécurité invalide.';
    } elseif (!empty($_POST['read_one'])) {
        $response = api()->put('/notifications/' . (int) ($_POST['id'] ?? 0) . '/read');
        $message = (string) ($response['message'] ?? 'Notification mise à jour.');
    } else {
        $response = api()->put('/notifications/read-all');
        $message = (string) ($response['message'] ?? 'Notifications mises à jour.');
    }
}
$response = api()->get('/notifications');
$data = $response['data'] ?? [];
$items = $data['notifications'] ?? [];
$pageTitle = 'Notifications';
ob_start();
?>
<section class="container catalog-page">
    <div class="section-heading">
        <h1>Notifications</h1>
        <?php if (!empty($data['unread_count'])): ?><form method="post"><?= csrf_field() ?><button class="btn btn-outline">Tout marquer comme lu</button></form><?php endif; ?>
    </div>
    <?php if ($message !== ''): ?><p role="status"><?= e($message) ?></p><?php endif; ?>
    <div class="notification-list">
        <?php foreach ($items as $notice): ?>
            <article class="card notification-item"><div class="card-body">
                <h2><?= e($notice['title'] ?? 'Notification') ?></h2>
                <p><?= e($notice['message'] ?? $notice['body'] ?? '') ?></p>
                <time><?= e($notice['created_at'] ?? '') ?></time>
                <?php if (empty($notice['is_read'])): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($notice['id'] ?? '') ?>"><button class="btn btn-outline btn-sm" name="read_one" value="1">Marquer comme lue</button></form><?php endif; ?>
            </div></article>
        <?php endforeach; ?>
    </div>
    <?php if ($items === []): ?><p>Aucune notification.</p><?php endif; ?>
</section>
<?php
$content = (string) ob_get_clean();
include CLIENT_LAYOUTS . '/main.php';
