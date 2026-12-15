<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Auth\AuthException;

requirePostMethod();
$input = getJsonInput();

try {
    $authService = createAuthService(getDB());
    $result      = $authService->resetPasswordWithToken(
        (string) ($input['email'] ?? ''),
        (string) ($input['reset_token'] ?? ''),
        (string) ($input['new_password'] ?? '')
    );
    respondAuthResult($result);
} catch (AuthException $e) {
    handleAuthException($e);
} catch (Throwable $e) {
    jsonError('Gagal menyimpan kata sandi baru.', 500);
}
