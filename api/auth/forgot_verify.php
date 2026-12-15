<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Auth\AuthException;

requirePostMethod();
$input = getJsonInput();

try {
    $authService = createAuthService(getDB());
    $result      = $authService->verifyPasswordResetOtp(
        (string) ($input['email'] ?? ''),
        (string) ($input['otp'] ?? '')
    );
    respondAuthResult($result);
} catch (AuthException $e) {
    handleAuthException($e);
} catch (PDOException $e) {
    jsonError('Terjadi kesalahan koneksi database.', 500);
}
