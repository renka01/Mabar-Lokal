<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Implementasi pengiriman notifikasi ke tabel PostgreSQL melalui NotificationRepository.
 */
class DatabaseNotificationDispatcher implements NotificationDispatcherInterface
{
    private NotificationRepository $repository;

    public function __construct(NotificationRepository $repository)
    {
        $this->repository = $repository;
    }

    public function dispatch(NotificationItem $notification): bool
    {
        return $this->repository->save($notification);
    }
}
