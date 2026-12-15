<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Implementasi tiruan/buffer di memori untuk pengujian unit, pratinjau, atau log.
 */
class BufferedNotificationDispatcher implements NotificationDispatcherInterface
{
    /** @var NotificationItem[] */
    private array $items = [];

    public function dispatch(NotificationItem $notification): bool
    {
        $this->items[] = $notification;

        return true;
    }

    /**
     * @return NotificationItem[]
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function toArrays(): array
    {
        return array_map(
            static fn (NotificationItem $item): array => $item->toFrontendArray(),
            $this->items
        );
    }
}
