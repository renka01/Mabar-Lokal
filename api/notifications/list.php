<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Core\Database;
use MabarLokal\Notification\DatabaseNotificationDispatcher;
use MabarLokal\Notification\NotificationRepository;
use MabarLokal\Notification\NotificationService;

$user = currentUser(true);
if (!$user) {
    jsonSuccess('Mode tamu.', [
        'authenticated' => false,
        'unread_count'  => 0,
        'notifications' => [],
    ]);
}

$uid = (int) $user['id'];

try {
    $db         = new Database();
    $repository = new NotificationRepository($db);
    $dispatcher = new DatabaseNotificationDispatcher($repository);
    $service    = new NotificationService($repository, $dispatcher);

    $result = $service->listForUser($uid, 40);

    jsonSuccess('Notifikasi dimuat.', [
        'authenticated' => true,
        'unread_count'  => $result['unread_count'],
        'notifications' => $result['notifications'],
    ]);
} catch (PDOException $e) {
    jsonError('Gagal memuat notifikasi dari PostgreSQL.', 500);
}
