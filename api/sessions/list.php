<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Core\Database;
use MabarLokal\Notification\DatabaseNotificationDispatcher;
use MabarLokal\Notification\NotificationRepository;
use MabarLokal\Session\ApprovalJoinPolicy;
use MabarLokal\Session\DirectJoinPolicy;
use MabarLokal\Session\SessionRepository;
use MabarLokal\Session\SessionService;

try {
    $db         = new Database();
    $service    = new SessionService(
        new SessionRepository($db),
        new DatabaseNotificationDispatcher(new NotificationRepository($db)),
        new ApprovalJoinPolicy(),
        new DirectJoinPolicy()
    );

    $result = $service->listSessions($_GET, currentUserId());

    jsonSuccess('Daftar sesi berhasil dimuat.', $result);
} catch (PDOException $e) {
    jsonError('Gagal memuat daftar sesi dari PostgreSQL.', 500);
}
