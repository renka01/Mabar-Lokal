<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Entitas pesan obrolan pada satu thread Direct Message.
 */
class ChatMessage
{
    private int $id;
    private string $from;
    private string $text;
    private string $time;
    private string $dateLabel;

    public function __construct(
        int $id,
        string $from,
        string $text,
        string $time,
        string $dateLabel
    ) {
        $this->id        = $id;
        $this->from      = $from;
        $this->text      = $text;
        $this->time      = $time;
        $this->dateLabel = $dateLabel;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromDatabaseRow(array $row, int $viewerUserId): self
    {
        $createdAt = (string) ($row['created_at'] ?? 'now');
        $ts        = strtotime($createdAt);

        return new self(
            (int) ($row['id'] ?? 0),
            ((int) ($row['sender_user_id'] ?? 0) === $viewerUserId) ? 'me' : 'them',
            (string) ($row['body'] ?? ''),
            $ts !== false ? date('H:i', $ts) : '',
            self::formatDateLabel($createdAt)
        );
    }

    public static function formatDateLabel(string $tsStr): string
    {
        $ts = strtotime($tsStr);
        if ($ts === false) {
            return 'Hari ini';
        }

        $today     = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $msgDay    = date('Y-m-d', $ts);

        if ($msgDay === $today) {
            return 'Hari ini';
        }
        if ($msgDay === $yesterday) {
            return 'Kemarin';
        }

        return date('d M', $ts);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'from'      => $this->from,
            'text'      => $this->text,
            'time'      => $this->time,
            'dateLabel' => $this->dateLabel,
        ];
    }
}
