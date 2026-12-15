<?php
declare(strict_types=1);

namespace MabarLokal\Auth;

/**
 * Kontrak abstraksi pengiriman kode OTP reset kata sandi (DIP & OCP).
 */
interface OtpDeliveryInterface
{
    public function getChannelName(): string;

    public function canDeliver(): bool;

    /**
     * Mengirimkan kode OTP ke alamat tujuan dan mengembalikan payload hasil pengiriman.
     *
     * @return array<string, mixed>
     */
    public function deliver(string $toEmail, string $toName, string $otp): array;
}
