<?php
require_once __DIR__ . '/../../config/session.php';

$userObj     = currentUserObject(true);
$authService = createAuthService(tryGetDB());
respondAuthResult($authService->getMe($userObj));
