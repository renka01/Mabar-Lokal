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
$isReady    = filter_var($input['is_ready'] ?? false, FILTER_VALIDATE_BOOLEAN);

try {
    $db      = new Database();
    $service = new SessionService(
        new SessionRepository($db),
        new DatabaseNotificationDispatcher(new NotificationRepository($db)),
        new ApprovalJoinPolicy(),
        new DirectJoinPolicy()
    );

    $result = $service->toggleReady((int) $user['id'], $sessionKey, $isReady);

    jsonSuccess($isReady ? 'Status: Siap Bertanding!' : 'Status: Belum Siap', $result);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (PDOException $e) {
    jsonError('Gagal memperbarui status kesiapan.', 500);
}
