<?php
require_once __DIR__ . '/../../config/session.php';

use MabarLokal\Auth\AuthException;

requirePostMethod();
$actor = requireRegisteredUser();
$input = getJsonInput();

try {
    $profileService = createProfileService(getDB());
    $result         = $profileService->changePassword($actor, $input);
    respondAuthResult($result);
} catch (AuthException $e) {
    handleAuthException($e);
} catch (PDOException $e) {
    jsonError('Gagal memperbarui kata sandi di database.', 500);
}
