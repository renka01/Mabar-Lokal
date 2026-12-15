<?php
declare(strict_types=1);

namespace MabarLokal\Auth;

/**
 * Implementasi pengiriman OTP fallback untuk lingkungan pengembangan lokal saat SMTP belum diisi.
 */
class DevFallbackOtpDelivery implements OtpDeliveryInterface
{
    private string $appEnv;

    public function __construct(?string $appEnv = null)
    {
        if ($appEnv !== null) {
            $this->appEnv = strtolower(trim($appEnv));
        } else {
            $this->appEnv = function_exists('env')
                ? strtolower(trim((string) env('APP_ENV', 'local')))
                : 'local';
        }
    }

    public function getChannelName(): string
    {
        return 'dev_fallback';
    }

    public function canDeliver(): bool
    {
        return $this->appEnv === 'local';
    }

    public function deliver(string $toEmail, string $toName, string $otp): array
    {
        if (!$this->canDeliver()) {
            return [
                'sent'   => false,
                'reason' => 'smtp_not_configured',
                'error'  => 'Mode fallback OTP lokal hanya aktif pada APP_ENV=local.',
            ];
        }

        return [
            'sent'            => true,
            'delivery'        => 'dev_fallback',
            'dev_otp'         => $otp,
            'message'         => "SMTP Gmail belum diisi di .env — menggunakan OTP mode dev lokal untuk {$toEmail}.",
            'expires_in'      => 300,
            'resend_cooldown' => 30,
        ];
    }
}
