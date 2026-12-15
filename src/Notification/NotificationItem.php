<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Abstract parent untuk seluruh jenis notifikasi (Pewarisan & Polimorfisme).
 */
abstract class NotificationItem
{
    private int $id;
    private int $userId;
    private string $title;
    private string $message;
    private bool $isRead;
    private int $createdAtMs;

    public function __construct(
        int $userId,
        string $title,
        string $message,
        bool $isRead = false,
        int $id = 0,
        ?int $createdAtMs = null
    ) {
        $this->id          = $id;
        $this->userId      = $userId;
        $this->title       = $title;
        $this->message     = $message;
        $this->isRead      = $isRead;
        $this->createdAtMs = $createdAtMs ?? (time() * 1000);
    }

    abstract public function getCategory(): string;

    abstract public function getActionType(): string;

    abstract public function getActionLabel(): string;

    abstract public function getHref(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function buildMeta(): array;

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function getCreatedAtMs(): int
    {
        return $this->createdAtMs;
    }

    /**
     * Memetakan row database menjadi subclass NotificationItem secara polimorfik.
     *
     * @param array<string, mixed> $row
     */
    public static function fromDatabaseRow(array $row): self
    {
        $meta = [];
        if (!empty($row['meta_json'])) {
            $decoded = json_decode((string) $row['meta_json'], true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }

        $ts = strtotime((string) ($row['created_at'] ?? 'now'));
        $createdAtMs = $ts !== false ? ($ts * 1000) : (time() * 1000);
        $isRead = filter_var($row['is_read'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $category = strtolower(trim((string) ($row['category'] ?? 'info')));

        if ($category === 'chat') {
            return new ChatNotification(
                (int) ($row['user_id'] ?? 0),
                (string) ($row['title'] ?? ''),
                (string) ($row['message'] ?? ''),
                (string) ($meta['chatTarget'] ?? ''),
                (string) ($meta['chatSubtitle'] ?? ''),
                (int) ($meta['threadId'] ?? 0),
                $isRead,
                (int) ($row['id'] ?? 0),
                $createdAtMs
            );
        }

        return new ActivityNotification(
            (int) ($row['user_id'] ?? 0),
            $category,
            (string) ($row['title'] ?? ''),
            (string) ($row['message'] ?? ''),
            (string) ($row['action_label'] ?? ''),
            (string) ($row['href'] ?? ''),
            $isRead,
            (int) ($row['id'] ?? 0),
            $createdAtMs
        );
    }

    /**
     * Format JSON siap pakai untuk frontend navbar notifikasi.
     *
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        $meta = $this->buildMeta();

        return [
            'id'           => $this->id,
            'category'     => $this->getCategory(),
            'title'        => $this->title,
            'message'      => $this->message,
            'actionLabel'  => $this->getActionLabel(),
            'href'         => $this->getHref(),
            'action'       => $this->getActionType(),
            'chatTarget'   => (string) ($meta['chatTarget'] ?? ''),
            'chatSubtitle' => (string) ($meta['chatSubtitle'] ?? ''),
            'read'         => $this->isRead,
            'createdAt'    => $this->createdAtMs,
        ];
    }

    /**
     * Data terstruktur untuk disimpan ke tabel notifications.
     *
     * @return array<string, mixed>
     */
    public function toPersistenceData(): array
    {
        $meta = $this->buildMeta();
        $metaJson = !empty($meta) ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null;
        $actionLabel = $this->getActionLabel();
        $href = $this->getHref();
        $actionType = $this->getActionType();

        return [
            'user_id'      => $this->userId,
            'category'     => $this->getCategory(),
            'title'        => $this->title,
            'message'      => $this->message,
            'action_label' => $actionLabel !== '' ? $actionLabel : null,
            'href'         => $href !== '' ? $href : null,
            'action_type'  => $actionType !== '' ? $actionType : null,
            'meta_json'    => $metaJson,
            'is_read'      => $this->isRead,
        ];
    }
}
