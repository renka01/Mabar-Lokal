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
$body     = (string) ($input['body'] ?? '');

try {
    $db         = new Database();
    $chatRepo   = new ChatRepository($db);
    $notifRepo  = new NotificationRepository($db);
    $dispatcher = new DatabaseNotificationDispatcher($notifRepo);
    $service    = new ChatService($chatRepo, $dispatcher);

    $messageItem = $service->sendMessage($uid, (string) $user['name'], $threadId, $body);

    jsonSuccess('Pesan terkirim.', [
        'message_item' => $messageItem,
    ], 201);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (Throwable $e) {
    jsonError('Gagal mengirim pesan.', 500);
}
