<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

/**
 * Entitas thread percakapan antar dua pengguna.
 */
class ChatThread
{
    private int $id;
    private string $threadKey;
    private int $peerId;
    private string $name;
    private string $tag;
    private string $avatar;
    private string $subtitle;
    private int $unread;
    private bool $online;
    /** @var ChatMessage[] */
    private array $messages;

    /**
     * @param ChatMessage[] $messages
     */
    public function __construct(
        int $id,
        string $threadKey,
        int $peerId,
        string $name,
        string $tag,
        string $avatar,
        string $subtitle,
        int $unread,
        bool $online = true,
        array $messages = []
    ) {
        $this->id        = $id;
        $this->threadKey = $threadKey;
        $this->peerId    = $peerId;
        $this->name      = $name;
        $this->tag       = $tag;
        $this->avatar    = $avatar;
        $this->subtitle  = $subtitle !== '' ? $subtitle : 'Pemain Mabar Lokal';
        $this->unread    = $unread;
        $this->online    = $online;
        $this->messages  = $messages;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'thread_key' => $this->threadKey,
            'peer_id'    => $this->peerId,
            'name'       => $this->name,
            'tag'        => $this->tag,
            'avatar'     => $this->avatar,
            'subtitle'   => $this->subtitle,
            'unread'     => $this->unread,
            'online'     => $this->online,
            'messages'   => array_map(
                static fn (ChatMessage $message): array => $message->toArray(),
                $this->messages
            ),
        ];
    }
}
