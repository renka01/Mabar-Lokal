<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/storage.php';

use MabarLokal\Auth\AuthException;

requirePostMethod();
$actor = requireRegisteredUser();

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    jsonError('File gambar tidak ditemukan pada permintaan.', 422);
}

try {
    $profileService = createProfileService(getDB());
    $result         = $profileService->uploadMedia(
        $actor,
        (string) ($_POST['type'] ?? ''),
        $_FILES['file']
    );
    respondAuthResult($result);
} catch (AuthException $e) {
    handleAuthException($e);
} catch (PDOException $e) {
    jsonError('Gagal memperbarui path media di database.', 500);
}
