<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

use MabarLokal\Core\ServiceException;

/**
 * Service logika notifikasi (SRP & DIP via NotificationDispatcherInterface).
 */
class NotificationService
{
    private NotificationRepository $repository;
    private NotificationDispatcherInterface $dispatcher;

    public function __construct(
        NotificationRepository $repository,
        NotificationDispatcherInterface $dispatcher
    ) {
        $this->repository = $repository;
        $this->dispatcher = $dispatcher;
    }

    /**
     * @return array{unread_count:int, notifications:array<int, array<string, mixed>>}
     */
    public function listForUser(int $userId, int $limit = 40): array
    {
        $items = $this->repository->findByUser($userId, $limit);
        $list  = [];
        $unreadCount = 0;

        foreach ($items as $item) {
            if (!$item->isRead()) {
                $unreadCount++;
            }
            // Pemanggilan polimorfik lewat tipe induk NotificationItem (tanpa if/switch jenis)
            $list[] = $item->toFrontendArray();
        }

        return [
            'unread_count'  => $unreadCount,
            'notifications' => $list,
        ];
    }

    public function send(NotificationItem $notification): bool
    {
        return $this->dispatcher->dispatch($notification);
    }

    /**
     * @return array{message:string, unread_count:int}
     */
    public function executeAction(int $userId, string $action, int $id = 0): array
    {
        $normalizedAction = strtolower(trim($action));

        switch ($normalizedAction) {
            case 'mark_read':
                if ($id <= 0) {
                    throw new ServiceException('ID notifikasi tidak valid.', 422);
                }
                $this->repository->markRead($id, $userId);
                $message = 'Notifikasi ditandai sudah dibaca.';
                break;

            case 'mark_all_read':
                $this->repository->markAllRead($userId);
                $message = 'Semua notifikasi ditandai sudah dibaca.';
                break;

            case 'dismiss':
                if ($id <= 0) {
                    throw new ServiceException('ID notifikasi tidak valid.', 422);
                }
                $this->repository->deleteById($id, $userId);
                $message = 'Notifikasi dihapus.';
                break;

            case 'clear_read':
                $this->repository->clearRead($userId);
                $message = 'Notifikasi yang sudah dibaca berhasil dihapus.';
                break;

            default:
                throw new ServiceException('Aksi notifikasi tidak dikenali.', 422);
        }

        return [
            'message'      => $message,
            'unread_count' => $this->repository->countUnread($userId),
        ];
    }
}
