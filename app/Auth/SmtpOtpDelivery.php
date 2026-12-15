<?php
declare(strict_types=1);

namespace MabarLokal\Auth;

/**
 * Implementasi pengiriman OTP melalui SMTP/PHPMailer (dan Brevo jika dikonfigurasi di mailer.php).
 */
class SmtpOtpDelivery implements OtpDeliveryInterface
{
    /** @var callable|null */
    private $sender;
    /** @var callable|null */
    private $availabilityChecker;

    public function __construct(?callable $sender = null, ?callable $availabilityChecker = null)
    {
        $this->sender              = $sender;
        $this->availabilityChecker = $availabilityChecker;
    }

    public function getChannelName(): string
    {
        return 'smtp_email';
    }

    public function canDeliver(): bool
    {
        if ($this->availabilityChecker !== null) {
            return (bool) ($this->availabilityChecker)();
        }

        if (!function_exists('isMailerConfigured')) {
            require_once dirname(__DIR__, 2) . '/config/mailer.php';
        }

        return isMailerConfigured();
    }

    public function deliver(string $toEmail, string $toName, string $otp): array
    {
        if ($this->sender !== null) {
            $result = ($this->sender)($toEmail, $toName, $otp);
        } else {
            if (!function_exists('sendOtpEmail')) {
                require_once dirname(__DIR__, 2) . '/config/mailer.php';
            }
            $result = sendOtpEmail($toEmail, $toName, $otp);
        }

        if (!empty($result['sent'])) {
            return [
                'sent'            => true,
                'delivery'        => 'email',
                'message'         => "Kode OTP 6 digit telah dikirim ke email {$toEmail}.",
                'expires_in'      => 300,
                'resend_cooldown' => 30,
            ];
        }

        return [
            'sent'   => false,
            'reason' => (string) ($result['reason'] ?? 'smtp_error'),
            'error'  => (string) ($result['error'] ?? 'Kesalahan konfigurasi SMTP Gmail.'),
        ];
    }
}
