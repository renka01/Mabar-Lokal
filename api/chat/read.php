<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Core\Database;
use MabarLokal\Core\ServiceException;
use MabarLokal\Notification\ChatRepository;
use MabarLokal\Notification\ChatService;
use MabarLokal\Notification\DatabaseNotificationDispatcher;
use MabarLokal\Notification\NotificationRepository;

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$uid      = (int) $user['id'];
$threadId = isset($input['thread_id']) && is_numeric($input['thread_id']) ? (int) $input['thread_id'] : 0;

try {
    $db         = new Database();
    $chatRepo   = new ChatRepository($db);
    $notifRepo  = new NotificationRepository($db);
    $dispatcher = new DatabaseNotificationDispatcher($notifRepo);
    $service    = new ChatService($chatRepo, $dispatcher);

    $service->markThreadRead($uid, $threadId);

    jsonSuccess('Pesan ditandai sudah dibaca.', [
        'thread_id' => $threadId,
    ]);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (PDOException $e) {
    jsonError('Gagal memperbarui status baca.', 500);
}
