<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Auth\AuthException;

requirePostMethod();
$input = getJsonInput();

try {
    $authService = createAuthService(getDB());
    $result      = $authService->login(
        (string) ($input['email'] ?? ''),
        (string) ($input['password'] ?? ''),
        !empty($input['remember'])
    );
    respondAuthResult($result);
} catch (AuthException $e) {
    handleAuthException($e);
} catch (PDOException $e) {
    jsonError('Database PostgreSQL belum terhubung. Periksa service PostgreSQL, DB_PASS di .env, dan pastikan database/schema.sql sudah dijalankan di pgAdmin 4.', 500);
}
