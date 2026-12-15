<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Notifikasi aktivitas umum (Mabar, Scrim, Turnamen, Info sistem).
 */
class ActivityNotification extends NotificationItem
{
    private string $category;
    private string $actionLabel;
    private string $href;

    public function __construct(
        int $userId,
        string $category,
        string $title,
        string $message,
        string $actionLabel = '',
        string $href = '',
        bool $isRead = false,
        int $id = 0,
        ?int $createdAtMs = null
    ) {
        parent::__construct($userId, $title, $message, $isRead, $id, $createdAtMs);
        $this->category    = $category !== '' ? $category : 'info';
        $this->actionLabel = $actionLabel;
        $this->href        = $href;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getActionType(): string
    {
        return '';
    }

    public function getActionLabel(): string
    {
        return $this->actionLabel;
    }

    public function getHref(): string
    {
        return $this->href;
    }

    protected function buildMeta(): array
    {
        return [];
    }
}
