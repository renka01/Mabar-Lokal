<?php
require_once __DIR__ . '/../../config/session.php';

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$currentPassword = (string) ($input['current_password'] ?? '');
$newPassword     = (string) ($input['new_password'] ?? '');
$confirmPassword = (string) ($input['confirm_password'] ?? '');

if ($currentPassword === '') {
    jsonError('Masukkan kata sandi saat ini.', 422);
}
if (strlen($newPassword) < 6) {
    jsonError('Kata sandi baru minimal 6 karakter.', 422);
}
validateMaxLength($newPassword, 128, 'Kata sandi baru');

if ($newPassword !== $confirmPassword) {
    jsonError('Konfirmasi kata sandi baru tidak cocok.', 422);
}

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $user['id']]);
    $row  = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
        jsonError('Kata sandi saat ini tidak sesuai.', 403);
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([$newHash, (int) $user['id']]);

    jsonSuccess('Kata sandi akun Anda berhasil diperbarui!');
} catch (PDOException $e) {
    jsonError('Gagal memperbarui kata sandi di database.', 500);
}
