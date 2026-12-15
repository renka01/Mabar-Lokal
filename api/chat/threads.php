<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Core\Database;
use MabarLokal\Notification\ChatRepository;
use MabarLokal\Notification\ChatService;
use MabarLokal\Notification\DatabaseNotificationDispatcher;
use MabarLokal\Notification\NotificationRepository;

$user = currentUser(true);
if (!$user) {
    jsonSuccess('Mode tamu.', [
        'authenticated' => false,
        'threads'       => [],
    ]);
}

$uid = (int) $user['id'];

try {
    $db         = new Database();
    $chatRepo   = new ChatRepository($db);
    $notifRepo  = new NotificationRepository($db);
    $dispatcher = new DatabaseNotificationDispatcher($notifRepo);
    $service    = new ChatService($chatRepo, $dispatcher);

    jsonSuccess('Daftar percakapan dimuat.', [
        'authenticated' => true,
        'threads'       => $service->getThreadsForUser($uid),
    ]);
} catch (PDOException $e) {
    jsonError('Gagal memuat percakapan dari PostgreSQL.', 500);
}
