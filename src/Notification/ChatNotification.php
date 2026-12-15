<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Notifikasi khusus pesan masuk di Direct Message (Chat).
 */
class ChatNotification extends NotificationItem
{
    private string $chatTarget;
    private string $chatSubtitle;
    private int $threadId;

    public function __construct(
        int $userId,
        string $title,
        string $message,
        string $chatTarget,
        string $chatSubtitle = 'Obrolan Langsung (DM)',
        int $threadId = 0,
        bool $isRead = false,
        int $id = 0,
        ?int $createdAtMs = null
    ) {
        parent::__construct($userId, $title, $message, $isRead, $id, $createdAtMs);
        $this->chatTarget   = $chatTarget;
        $this->chatSubtitle = $chatSubtitle !== '' ? $chatSubtitle : 'Obrolan Langsung (DM)';
        $this->threadId     = $threadId;
    }

    public function getCategory(): string
    {
        return 'chat';
    }

    public function getActionType(): string
    {
        return 'openChat';
    }

    public function getActionLabel(): string
    {
        return 'Balas di Chat';
    }

    public function getHref(): string
    {
        return '';
    }

    protected function buildMeta(): array
    {
        return [
            'chatTarget'   => $this->chatTarget,
            'chatSubtitle' => $this->chatSubtitle,
            'threadId'     => $this->threadId,
        ];
    }
}
