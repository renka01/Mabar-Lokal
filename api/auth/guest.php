<?php
require_once __DIR__ . '/../../config/session.php';

requirePostMethod();

$authService = createAuthService(tryGetDB());
respondAuthResult($authService->loginAsGuest());
