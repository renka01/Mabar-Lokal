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

try {
    $db      = new Database();
    $service = new SessionService(
        new SessionRepository($db),
        new DatabaseNotificationDispatcher(new NotificationRepository($db)),
        new ApprovalJoinPolicy(),
        new DirectJoinPolicy()
    );

    $result = $service->createSession((int) $user['id'], (string) $user['name'], $input);

    jsonSuccess('Sesi mabar berhasil dibuat!', $result, 201);
} catch (ServiceException $e) {
    jsonError($e->getMessage(), $e->getStatusCode());
} catch (Throwable $e) {
    jsonError('Gagal membuat sesi baru di database.', 500);
}
