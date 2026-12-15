<?php
declare(strict_types=1);

namespace MabarLokal\Auth;

use MabarLokal\User\GuestUser;
use MabarLokal\User\RegisteredUser;
use MabarLokal\User\User;
use PDO;
use Throwable;

/**
 * Service layer untuk alur autentikasi, registrasi, tamu, dan reset kata sandi OTP.
 * Mengimplementasikan Dependency Inversion Principle melalui injeksi PDO dan OtpDeliveryInterface.
 */
class AuthService
{
    private ?PDO $pdo;
    private OtpDeliveryInterface $otpDelivery;
    /** @var callable */
    private $sessionLoginCallback;
    /** @var callable */
    private $guestLoginCallback;
    /** @var callable */
    private $logoutCallback;

    public function __construct(
        ?PDO $pdo,
        OtpDeliveryInterface $otpDelivery,
        ?callable $sessionLoginCallback = null,
        ?callable $guestLoginCallback = null,
        ?callable $logoutCallback = null
    ) {
        $this->pdo                  = $pdo;
        $this->otpDelivery          = $otpDelivery;
        $this->sessionLoginCallback = $sessionLoginCallback ?? static function (array $user, bool $remember): void {
            if (function_exists('loginUserSession')) {
                loginUserSession($user, $remember);
            }
        };
        $this->guestLoginCallback = $guestLoginCallback ?? static function (): void {
            if (function_exists('setGuestSession')) {
                setGuestSession();
            }
        };
        $this->logoutCallback = $logoutCallback ?? static function (): void {
            if (function_exists('logoutUserSession')) {
                logoutUserSession();
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function login(string $emailRaw, string $password, bool $remember = false): array
    {
        $email = self::normalizeEmail($emailRaw);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AuthException('Masukkan alamat email yang valid.', 422);
        }
        if ($password === '') {
            throw new AuthException('Masukkan kata sandi Anda.', 422);
        }

        $pdo  = $this->requirePdo();
        $stmt = $pdo->prepare(
            'SELECT id, name, username_tag, email, password_hash, phone, city, bio, avatar_path, banner_path,
                    pref_category, pref_games_json, questionnaire_completed, is_active
             FROM users
             WHERE LOWER(email) = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, (string) $row['password_hash'])) {
            throw new AuthException('Email atau kata sandi salah.', 401);
        }

        $registeredUser = RegisteredUser::fromArray($row);
        if (!$registeredUser->isActive()) {
            throw new AuthException('Akun ini sedang dinonaktifkan.', 403);
        }

        ($this->sessionLoginCallback)($registeredUser->toRecord(), $remember);

        return [
            'message'  => 'Berhasil masuk! Mengalihkan ke Beranda...',
            'user'     => $registeredUser->toPublicPayload(),
            'redirect' => '../index.php',
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function register(array $input): array
    {
        $name            = trim((string) ($input['name'] ?? ''));
        $email           = self::normalizeEmail((string) ($input['email'] ?? ''));
        $phoneRaw        = trim((string) ($input['phone'] ?? ''));
        $city            = trim((string) ($input['city'] ?? ''));
        $password        = (string) ($input['password'] ?? '');
        $confirmPassword = isset($input['confirm_password']) ? (string) $input['confirm_password'] : $password;
        $agree           = array_key_exists('agree', $input) ? (bool) $input['agree'] : true;

        if ($name === '' || mb_strlen($name) < 2) {
            throw new AuthException('Nama lengkap minimal 2 karakter.', 422);
        }
        self::assertMaxLength($name, 50, 'Nama lengkap');

        self::assertValidEmail($email, 150);

        if (!self::isValidIndonesianPhone($phoneRaw)) {
            throw new AuthException(
                'Nomor WhatsApp tidak valid. Gunakan nomor seluler Indonesia aktif (contoh: 08123456789).',
                422
            );
        }

        if ($city === '') {
            throw new AuthException('Silakan pilih kota domisili Anda.', 422);
        }
        self::assertMaxLength($city, 80, 'Kota domisili');

        self::assertValidPassword($password, 'Kata sandi');

        if ($password !== $confirmPassword) {
            throw new AuthException('Kata sandi dan konfirmasi kata sandi tidak cocok.', 422);
        }

        if (!$agree) {
            throw new AuthException('Anda harus menyetujui Syarat & Ketentuan terlebih dahulu.', 422);
        }

        $phone = self::normalizeIndonesianPhone($phoneRaw);

        $pdo       = $this->requirePdo();
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            throw new AuthException(
                'Alamat email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.',
                409
            );
        }

        $usernameTag  = self::generateUniqueUsernameTag($this->pdo, $name);
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $defaultBio   = 'Main santai, komunikasi aktif, wajib no toxic & siap koordinasi tim!';

        $insertStmt = $this->pdo->prepare(
            'INSERT INTO users (name, username_tag, email, password_hash, phone, city, bio, questionnaire_completed)
             VALUES (?, ?, ?, ?, ?, ?, ?, FALSE)
             RETURNING id'
        );
        $insertStmt->execute([
            $name,
            $usernameTag,
            $email,
            $passwordHash,
            $phone,
            $city,
            $defaultBio,
        ]);

        $newId = (int) $insertStmt->fetchColumn();
        $userStmt = $this->pdo->prepare(
            'SELECT id, name, username_tag, email, phone, city, bio, avatar_path, banner_path,
                    pref_category, pref_games_json, questionnaire_completed, is_active
             FROM users WHERE id = ? LIMIT 1'
        );
        $userStmt->execute([$newId]);
        $row = $userStmt->fetch();

        $registeredUser = $row ? RegisteredUser::fromArray($row) : null;
        if ($registeredUser !== null) {
            ($this->sessionLoginCallback)($registeredUser->toRecord(), true);
        }

        return [
            'message'  => 'Pendaftaran berhasil! Mengatur preferensi game & olahraga...',
            'user'     => $registeredUser?->toPublicPayload(),
            'redirect' => 'kuesioner.php',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function loginAsGuest(): array
    {
        ($this->guestLoginCallback)();
        $guest = new GuestUser(true);

        return [
            'message'      => 'Masuk sebagai Tamu. Selamat menjelajah!',
            'guest'        => true,
            'access_level' => $guest->getAccessLevel(),
            'redirect'     => '../index.php',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function logout(): array
    {
        ($this->logoutCallback)();

        return [
            'message'  => 'Anda telah keluar dari akun.',
            'redirect' => '../../pages/auth.php',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getMe(User $user): array
    {
        if ($user->isAuthenticated()) {
            return array_merge(
                ['message' => 'Pengguna terautentikasi.'],
                $user->toAuthState()
            );
        }

        return array_merge(
            ['message' => 'Pengguna belum masuk.'],
            $user->toAuthState()
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function requestPasswordReset(string $emailRaw): array
    {
        $email = self::normalizeEmail($emailRaw);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AuthException('Masukkan alamat email yang valid.', 422);
        }

        $pdo      = $this->requirePdo();
        $userStmt = $pdo->prepare('SELECT id, name, email, is_active FROM users WHERE LOWER(email) = ? LIMIT 1');
        $userStmt->execute([$email]);
        $user = $userStmt->fetch();

        if (!$user || !filter_var($user['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new AuthException('Alamat email tersebut belum terdaftar di MabarLokal.', 404);
        }

        $now = date('Y-m-d H:i:s');

        $recentStmt = $this->pdo->prepare(
            'SELECT created_at FROM password_resets
             WHERE LOWER(email) = ? AND used_at IS NULL
             ORDER BY id DESC LIMIT 1'
        );
        $recentStmt->execute([$email]);
        $recent = $recentStmt->fetch();

        if ($recent && !empty($recent['created_at'])) {
            $elapsed = time() - strtotime((string) $recent['created_at']);
            if ($elapsed >= 0 && $elapsed < 25) {
                $wait = 25 - $elapsed;
                throw new AuthException(
                    "Mohon tunggu {$wait} detik sebelum meminta kode OTP baru.",
                    429,
                    ['retry_after' => $wait]
                );
            }
        }

        $invalidateStmt = $this->pdo->prepare('UPDATE password_resets SET used_at = ? WHERE LOWER(email) = ? AND used_at IS NULL');
        $invalidateStmt->execute([$now, $email]);

        $otp        = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash    = password_hash($otp, PASSWORD_DEFAULT);
        $expiresAt  = date('Y-m-d H:i:s', time() + 300);
        $insertStmt = $this->pdo->prepare(
            'INSERT INTO password_resets (email, otp_hash, expires_at, created_at)
             VALUES (?, ?, ?, ?)
             RETURNING id'
        );
        $insertStmt->execute([$email, $otpHash, $expiresAt, $now]);
        $resetRowId = (int) $insertStmt->fetchColumn();

        $deliveryResult = $this->otpDelivery->deliver($email, (string) $user['name'], $otp);
        if (!empty($deliveryResult['sent'])) {
            $payload = [
                'message'         => (string) ($deliveryResult['message'] ?? "Kode OTP 6 digit telah dikirim ke email {$email}."),
                'delivery'        => (string) ($deliveryResult['delivery'] ?? 'email'),
                'expires_in'      => (int) ($deliveryResult['expires_in'] ?? 300),
                'resend_cooldown' => (int) ($deliveryResult['resend_cooldown'] ?? 30),
            ];
            if (isset($deliveryResult['dev_otp'])) {
                $payload['dev_otp'] = (string) $deliveryResult['dev_otp'];
            }
            return $payload;
        }

        $this->pdo->prepare('DELETE FROM password_resets WHERE id = ?')->execute([$resetRowId]);
        throw new AuthException(
            'Gagal mengirim email OTP: ' . ($deliveryResult['error'] ?? 'Kesalahan konfigurasi SMTP Gmail.'),
            500
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyPasswordResetOtp(string $emailRaw, string $otpRaw): array
    {
        $email = self::normalizeEmail($emailRaw);
        $otp   = preg_replace('/\D+/', '', $otpRaw) ?? '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AuthException('Alamat email tidak valid.', 422);
        }
        if (strlen($otp) !== 6) {
            throw new AuthException('Masukkan tepat 6 digit kode OTP.', 422);
        }

        $pdo  = $this->requirePdo();
        $stmt = $pdo->prepare(
            'SELECT id, otp_hash, attempts, expires_at
             FROM password_resets
             WHERE LOWER(email) = ? AND used_at IS NULL
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new AuthException('Tidak ada permintaan kode OTP aktif. Silakan kirim ulang kode.', 404);
        }

        $now = date('Y-m-d H:i:s');
        if (strtotime((string) $row['expires_at']) < time()) {
            throw new AuthException('Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode baru.', 410);
        }

        $attempts = (int) ($row['attempts'] ?? 0);
        if ($attempts >= 5) {
            throw new AuthException('Batas percobaan OTP terlampaui. Silakan kirim ulang kode baru.', 429);
        }

        if (!password_verify($otp, (string) $row['otp_hash'])) {
            $nextAttempts = $attempts + 1;
            $this->pdo->prepare('UPDATE password_resets SET attempts = ? WHERE id = ?')
                ->execute([$nextAttempts, (int) $row['id']]);

            $sisa = max(0, 5 - $nextAttempts);
            throw new AuthException("Kode OTP tidak sesuai. Sisa percobaan: {$sisa}.", 422);
        }

        $resetToken     = bin2hex(random_bytes(24));
        $resetTokenHash = password_hash($resetToken, PASSWORD_DEFAULT);

        $this->pdo->prepare(
            'UPDATE password_resets SET reset_token_hash = ?, verified_at = ? WHERE id = ?'
        )->execute([$resetTokenHash, $now, (int) $row['id']]);

        return [
            'message'     => 'Kode OTP terverifikasi! Silakan buat kata sandi baru.',
            'reset_token' => $resetToken,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resetPasswordWithToken(string $emailRaw, string $resetTokenRaw, string $newPassword): array
    {
        $email      = self::normalizeEmail($emailRaw);
        $resetToken = trim($resetTokenRaw);

        self::assertValidEmail($email, 150, 'Alamat email tidak valid.');

        if ($resetToken === '') {
            throw new AuthException('Token verifikasi tidak ditemukan. Ulangi proses verifikasi OTP.', 422);
        }

        self::assertValidPassword($newPassword, 'Kata sandi baru');

        $pdo  = $this->requirePdo();
        $stmt = $pdo->prepare(
            'SELECT id, reset_token_hash, verified_at, expires_at
             FROM password_resets
             WHERE LOWER(email) = ? AND used_at IS NULL AND verified_at IS NOT NULL
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || empty($row['reset_token_hash'])) {
            throw new AuthException('Sesi verifikasi OTP tidak ditemukan. Silakan verifikasi ulang.', 403);
        }

        $verifiedAtTs = strtotime((string) $row['verified_at']);
        if ($verifiedAtTs === false || (time() - $verifiedAtTs) > 600) {
            throw new AuthException('Waktu sesi reset kata sandi telah habis. Silakan minta kode OTP baru.', 410);
        }

        if (!password_verify($resetToken, (string) $row['reset_token_hash'])) {
            throw new AuthException('Token reset tidak valid.', 403);
        }

        $userStmt = $this->pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
        $userStmt->execute([$email]);
        $user = $userStmt->fetch();
        if (!$user) {
            throw new AuthException('Akun pengguna tidak ditemukan.', 404);
        }

        $now             = date('Y-m-d H:i:s');
        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([$newPasswordHash, (int) $user['id']]);
            $this->pdo->prepare('UPDATE password_resets SET used_at = ? WHERE LOWER(email) = ? AND used_at IS NULL')
                ->execute([$now, $email]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new AuthException('Gagal menyimpan kata sandi baru.', 500);
        }

        return [
            'message' => 'Kata sandi berhasil diperbarui! Silakan masuk dengan sandi baru.',
        ];
    }

    private function requirePdo(): PDO
    {
        if (!$this->pdo instanceof PDO) {
            throw new AuthException('Koneksi database belum tersedia.', 500);
        }
        return $this->pdo;
    }

    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function assertMaxLength(string $value, int $max, string $label): void
    {
        if (mb_strlen($value) > $max) {
            throw new AuthException("{$label} maksimal {$max} karakter.", 422);
        }
    }

    public static function assertValidEmail(string $email, int $maxLen = 150, string $invalidMsg = 'Masukkan alamat email yang valid.'): void
    {
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AuthException($invalidMsg, 422);
        }
        self::assertMaxLength($email, $maxLen, 'Alamat email');
    }

    public static function assertValidPassword(string $password, string $label = 'Kata sandi'): void
    {
        if (strlen($password) < 6) {
            throw new AuthException("{$label} minimal harus 6 karakter.", 422);
        }
        self::assertMaxLength($password, 128, $label);
    }

    public static function isValidIndonesianPhone(string $phone): bool
    {
        if (function_exists('validateIndonesianPhone')) {
            return validateIndonesianPhone($phone);
        }
        $clean = preg_replace('/[\s\-\(\)]+/', '', trim($phone)) ?? '';
        return (bool) preg_match(
            '/^(?:\+62|62|0)8(1[1-9]|2[1-3]|3[1-38]|5[1-35-9]|7[78]|8[1-9]|9[5-9])[0-9]{6,9}$/',
            $clean
        );
    }

    public static function normalizeIndonesianPhone(string $phone): string
    {
        if (function_exists('normalizeIndonesianPhone')) {
            return normalizeIndonesianPhone($phone);
        }
        return preg_replace('/[\s\-\(\)]+/', '', trim($phone)) ?? '';
    }

    public static function generateUniqueUsernameTag(PDO $pdo, string $name, ?int $excludeUserId = null): string
    {
        if (function_exists('generateUniqueUsernameTag')) {
            return generateUniqueUsernameTag($pdo, $name, $excludeUserId);
        }
        $base = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '', $name));
        if ($base === '') {
            $base = 'pemain';
        }
        $base      = substr($base, 0, 24);
        $candidate = $base;
        $suffix    = 1;

        while (true) {
            if ($excludeUserId !== null) {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE username_tag = ? AND id <> ? LIMIT 1');
                $stmt->execute([$candidate, $excludeUserId]);
            } else {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE username_tag = ? LIMIT 1');
                $stmt->execute([$candidate]);
            }
            if (!$stmt->fetch()) {
                return $candidate;
            }
            $suffix++;
            $candidate = $base . $suffix;
        }
    }
}
