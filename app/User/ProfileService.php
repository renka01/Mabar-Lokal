<?php
declare(strict_types=1);

namespace MabarLokal\User;

use finfo;
use MabarLokal\Auth\AuthException;
use MabarLokal\Auth\AuthService;
use PDO;
use PDOException;

/**
 * Service layer untuk manajemen profil, preferensi onboarding, keamanan sandi, dan upload media.
 * Memanfaatkan polimorfisme User (RegisteredUser vs GuestUser) untuk otorisasi aksi profil.
 */
class ProfileService
{
    private PDO $pdo;
    /** @var callable */
    private $userReloader;
    /** @var callable */
    private $mediaUploader;
    /** @var callable */
    private $mediaDeleter;
    /** @var callable */
    private $uploadedFileValidator;

    public function __construct(
        PDO $pdo,
        ?callable $userReloader = null,
        ?callable $mediaUploader = null,
        ?callable $mediaDeleter = null,
        ?callable $uploadedFileValidator = null
    ) {
        $this->pdo          = $pdo;
        $this->userReloader = $userReloader ?? function (int $userId): ?RegisteredUser {
            return $this->findRegisteredUserById($userId);
        };
        $this->mediaUploader = $mediaUploader ?? static function (string $tmpPath, string $subFolder, string $filename, string $mime): array {
            if (!function_exists('storageUploadImage')) {
                require_once dirname(__DIR__, 2) . '/config/storage.php';
            }
            return storageUploadImage($tmpPath, $subFolder, $filename, $mime);
        };
        $this->mediaDeleter = $mediaDeleter ?? static function (string $oldPath, string $subFolder): void {
            if (!function_exists('storageDeleteMedia')) {
                require_once dirname(__DIR__, 2) . '/config/storage.php';
            }
            storageDeleteMedia($oldPath, $subFolder);
        };
        $this->uploadedFileValidator = $uploadedFileValidator ?? static function (string $tmpPath): bool {
            return $tmpPath !== '' && is_uploaded_file($tmpPath);
        };
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateProfile(User $actor, array $input): array
    {
        $registered = $this->assertRegisteredPermission(
            $actor,
            $actor->canAccessProfileEdit(),
            'Mode Tamu tidak dapat mengubah profil. Silakan masuk terlebih dahulu.'
        );

        $name  = trim((string) ($input['name'] ?? ''));
        $email = AuthService::normalizeEmail((string) ($input['email'] ?? ''));
        $city  = trim((string) ($input['city'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $bio   = trim((string) ($input['bio'] ?? ''));

        if ($name === '' || mb_strlen($name) < 2) {
            throw new AuthException('Nama profil minimal 2 karakter.', 422);
        }
        AuthService::assertMaxLength($name, 50, 'Nama profil');
        AuthService::assertValidEmail($email, 150);

        if ($city === '') {
            $city = $registered->getCity() !== '' ? $registered->getCity() : 'Kota Malang';
        }
        AuthService::assertMaxLength($city, 60, 'Lokasi / kota');
        AuthService::assertMaxLength($bio, 100, 'Deskripsi profil');

        if ($phone !== '' && !AuthService::isValidIndonesianPhone($phone)) {
            throw new AuthException(
                'Nomor WhatsApp/HP tidak valid. Gunakan format seluler Indonesia aktif (contoh: 08123456789).',
                422
            );
        }

        $cleanPhone = $phone !== '' ? AuthService::normalizeIndonesianPhone($phone) : null;
        $userId     = (int) $registered->getId();

        if ($email !== strtolower($registered->getEmail())) {
            $dupStmt = $this->pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND id <> ? LIMIT 1');
            $dupStmt->execute([$email, $userId]);
            if ($dupStmt->fetch()) {
                throw new AuthException('Alamat email tersebut sudah digunakan oleh akun lain.', 409);
            }
        }

        $usernameTag = $registered->getUsernameTag();
        if ($name !== $registered->getDisplayName()) {
            $usernameTag = AuthService::generateUniqueUsernameTag($this->pdo, $name, $userId);
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET name = ?, username_tag = ?, email = ?, city = ?, phone = ?, bio = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $name,
            $usernameTag,
            $email,
            $city,
            $cleanPhone,
            $bio,
            $userId,
        ]);

        $updated = ($this->userReloader)($userId);

        return [
            'message' => 'Perubahan profil berhasil disimpan!',
            'user'    => $updated instanceof RegisteredUser ? $updated->toPublicPayload() : null,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function savePreferences(User $actor, array $input): array
    {
        $registered = $this->assertRegisteredPermission(
            $actor,
            $actor->canSavePreferences(),
            'Mode Tamu tidak dapat menyimpan preferensi ke database.'
        );

        $categoryRaw = strtolower(trim((string) ($input['category'] ?? 'keduanya')));
        $allowedCats = ['esports', 'olahraga', 'keduanya'];
        $category    = in_array($categoryRaw, $allowedCats, true) ? $categoryRaw : 'keduanya';

        $gamesInput = $input['games'] ?? [];
        if (is_string($gamesInput)) {
            $decoded    = json_decode($gamesInput, true);
            $gamesInput = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($gamesInput)) {
            $gamesInput = [];
        }

        $games = [];
        foreach ($gamesInput as $g) {
            $clean = trim((string) $g);
            if ($clean !== '' && mb_strlen($clean) <= 60) {
                $games[] = $clean;
            }
        }
        $games     = array_values(array_unique($games));
        $gamesJson = json_encode($games, JSON_UNESCAPED_UNICODE);
        $userId    = (int) $registered->getId();

        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET pref_category = ?, pref_games_json = ?, questionnaire_completed = TRUE
             WHERE id = ?'
        );
        $stmt->execute([$category, $gamesJson, $userId]);

        $updated = ($this->userReloader)($userId);

        return [
            'message'  => 'Preferensi bermain berhasil disimpan!',
            'user'     => $updated instanceof RegisteredUser ? $updated->toPublicPayload() : null,
            'redirect' => '../index.php?onboarded=1',
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function changePassword(User $actor, array $input): array
    {
        $registered = $this->assertRegisteredPermission(
            $actor,
            $actor->canChangePassword(),
            'Mode Tamu tidak memiliki fitur ubah kata sandi.'
        );

        $currentPassword = (string) ($input['current_password'] ?? '');
        $newPassword     = (string) ($input['new_password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

        if ($currentPassword === '') {
            throw new AuthException('Masukkan kata sandi saat ini.', 422);
        }
        AuthService::assertValidPassword($newPassword, 'Kata sandi baru');

        if ($newPassword !== $confirmPassword) {
            throw new AuthException('Konfirmasi kata sandi baru tidak cocok.', 422);
        }

        $userId = (int) $registered->getId();
        $stmt   = $this->pdo->prepare('SELECT id, password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, (string) $row['password_hash'])) {
            throw new AuthException('Kata sandi saat ini tidak sesuai.', 403);
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([$newHash, $userId]);

        return [
            'message' => 'Kata sandi akun Anda berhasil diperbarui!',
        ];
    }

    /**
     * @param array<string, mixed> $file
     * @return array<string, mixed>
     */
    public function uploadMedia(User $actor, string $typeRaw, array $file): array
    {
        $registered = $this->assertRegisteredPermission(
            $actor,
            $actor->canUploadMedia(),
            'Mode Tamu tidak diizinkan mengunggah foto profil atau banner.'
        );

        $type = strtolower(trim($typeRaw));
        if (!in_array($type, ['avatar', 'banner'], true)) {
            throw new AuthException('Tipe media harus avatar atau banner.', 422);
        }

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new AuthException('Upload file gagal. Periksa ukuran atau file yang dipilih.', 400);
        }

        $maxBytes = 5 * 1024 * 1024;
        $size     = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new AuthException('Ukuran gambar terlalu besar. Maksimal 5MB.', 422);
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if (!($this->uploadedFileValidator)($tmpPath)) {
            throw new AuthException('File upload tidak valid.', 422);
        }

        $finfo  = new finfo(FILEINFO_MIME_TYPE);
        $mime   = (string) $finfo->file($tmpPath);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        if (!isset($extMap[$mime])) {
            throw new AuthException('Format gambar harus JPG, PNG, WEBP, atau GIF.', 422);
        }

        $userId    = (int) $registered->getId();
        $ext       = $extMap[$mime];
        $subFolder = $type === 'avatar' ? 'avatars' : 'banners';
        $filename  = sprintf('%s_%d_%s.%s', $type, $userId, bin2hex(random_bytes(8)), $ext);

        $uploaded = ($this->mediaUploader)($tmpPath, $subFolder, $filename, $mime);
        if (empty($uploaded['ok'])) {
            throw new AuthException((string) ($uploaded['error'] ?? 'Gagal menyimpan file gambar ke server.'), 500);
        }

        $savedPath = (string) ($uploaded['path'] ?? '');
        $column    = $type === 'avatar' ? 'avatar_path' : 'banner_path';
        $oldPath   = $type === 'avatar' ? $registered->getAvatarPath() : $registered->getBannerPath();

        try {
            $stmt = $this->pdo->prepare("UPDATE users SET {$column} = ? WHERE id = ?");
            $stmt->execute([$savedPath, $userId]);
        } catch (PDOException $e) {
            ($this->mediaDeleter)($savedPath, $subFolder);
            throw new AuthException('Gagal memperbarui path media di database.', 500);
        }

        if ($oldPath !== '' && $oldPath !== $savedPath) {
            ($this->mediaDeleter)($oldPath, $subFolder);
        }

        $updated = ($this->userReloader)($userId);
        $label   = $type === 'avatar' ? 'Foto profil' : 'Foto banner';

        return [
            'message' => "{$label} berhasil diperbarui!",
            'type'    => $type,
            'path'    => $savedPath,
            'user'    => $updated instanceof RegisteredUser ? $updated->toPublicPayload() : null,
        ];
    }

    public function findRegisteredUserById(int $userId): ?RegisteredUser
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, username_tag, email, phone, city, bio, avatar_path, banner_path,
                    pref_category, pref_games_json, questionnaire_completed, is_active, created_at
             FROM users
             WHERE id = ? AND is_active = TRUE
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        return $row ? RegisteredUser::fromArray($row) : null;
    }

    private function assertRegisteredPermission(User $actor, bool $allowed, string $guestMessage): RegisteredUser
    {
        if (!$actor->isAuthenticated() || !($actor instanceof RegisteredUser)) {
            throw new AuthException('Sesi login Anda tidak aktif. Silakan masuk terlebih dahulu.', 401);
        }
        if (!$allowed) {
            throw new AuthException($guestMessage, 403);
        }
        return $actor;
    }
}
