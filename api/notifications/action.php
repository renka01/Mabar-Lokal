<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Core\Database;
use MabarLokal\Core\ServiceException;
use MabarLokal\Notification\DatabaseNotificationDispatcher;
use MabarLokal\Notification\NotificationRepository;
use MabarLokal\Notification\NotificationService;

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$uid    = (int) $user['id'];
$action = (string) ($input['action'] ?? '');
$id     = isset($input['id']) && is_numeric($input['id']) ? (int) $input['id'] : 0;

try {
    $db         = new Database();
    $repository = new NotificationRepository($db);
    $dispatcher = new DatabaseNotificationDispatcher($repository);
    $service    = new NotificationService($repository, $dispatcher);

    $result = $service->executeAction($uid, $action, $id);

    jsonSuccess($result['message'], [
        'unread_count' => $result['unread_count'],
    ]);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (PDOException $e) {
    jsonError('Gagal memproses aksi notifikasi.', 500);
}
