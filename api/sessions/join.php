<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Core\Database;
use MabarLokal\Core\ServiceException;
use MabarLokal\Notification\DatabaseNotificationDispatcher;
use MabarLokal\Notification\NotificationRepository;
use MabarLokal\Session\ApprovalJoinPolicy;
use MabarLokal\Session\DirectJoinPolicy;
use MabarLokal\Session\SessionRepository;
use MabarLokal\Session\SessionService;

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$sessionKey = trim((string) ($input['session_id'] ?? $input['slug'] ?? ''));

try {
    $db      = new Database();
    $service = new SessionService(
        new SessionRepository($db),
        new DatabaseNotificationDispatcher(new NotificationRepository($db)),
        new ApprovalJoinPolicy(),
        new DirectJoinPolicy()
    );

    $result = $service->joinSession((int) $user['id'], (string) $user['name'], $sessionKey);

    jsonSuccess($result['message'], $result['data']);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (PDOException $e) {
    jsonError('Gagal memproses permintaan gabung sesi.', 500);
}
