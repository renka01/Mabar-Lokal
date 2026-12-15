<?php
declare(strict_types=1);

namespace MabarLokal\Auth;

/**
 * Memilih strategi OtpDeliveryInterface yang sesuai tanpa mengubah AuthService (OCP).
 */
class OtpDeliveryFactory
{
    public static function createDefault(): OtpDeliveryInterface
    {
        $smtp = new SmtpOtpDelivery();
        if ($smtp->canDeliver()) {
            return $smtp;
        }

        $devFallback = new DevFallbackOtpDelivery();
        if ($devFallback->canDeliver()) {
            return $devFallback;
        }

        return $smtp;
    }
}
