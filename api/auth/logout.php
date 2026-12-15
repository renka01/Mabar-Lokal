<?php
require_once __DIR__ . '/../../config/session.php';

$authService = createAuthService(tryGetDB());
$result      = $authService->logout();

if (!empty($_GET['redirect'])) {
    header('Location: ../../pages/auth.php?logged_out=1');
    exit;
}

respondAuthResult($result);
