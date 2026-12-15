<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Kontrak pengiriman notifikasi (DIP & OCP).
 */
interface NotificationDispatcherInterface
{
    public function dispatch(NotificationItem $notification): bool;
}
