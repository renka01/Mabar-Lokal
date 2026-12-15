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

$uid          = (int) $user['id'];
$targetUserId = isset($input['target_user_id']) && is_numeric($input['target_user_id']) ? (int) $input['target_user_id'] : 0;
$targetName   = (string) ($input['target_name'] ?? '');
$subtitle     = (string) ($input['subtitle'] ?? 'Obrolan Langsung (DM)');

try {
    $db         = new Database();
    $chatRepo   = new ChatRepository($db);
    $notifRepo  = new NotificationRepository($db);
    $dispatcher = new DatabaseNotificationDispatcher($notifRepo);
    $service    = new ChatService($chatRepo, $dispatcher);

    $result = $service->openDirectThread($uid, $targetUserId, $targetName, $subtitle);

    jsonSuccess('Obrolan siap digunakan.', $result);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (PDOException $e) {
    jsonError('Gagal membuka ruang percakapan.', 500);
}
