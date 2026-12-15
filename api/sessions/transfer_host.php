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

$sessionKey   = trim((string) ($input['session_id'] ?? $input['slug'] ?? ''));
$targetUserId = isset($input['target_user_id']) && is_numeric($input['target_user_id']) ? (int) $input['target_user_id'] : 0;

try {
    $db      = new Database();
    $service = new SessionService(
        new SessionRepository($db),
        new DatabaseNotificationDispatcher(new NotificationRepository($db)),
        new ApprovalJoinPolicy(),
        new DirectJoinPolicy()
    );

    $result = $service->transferHost((int) $user['id'], (string) $user['name'], $sessionKey, $targetUserId);

    jsonSuccess("Kepemimpinan Host berhasil dialihkan ke {$result['new_host_name']}!", $result);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (Throwable $e) {
    jsonError('Gagal mengalihkan Host sesi.', 500);
}
