<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

use MabarLokal\Core\ServiceException;
use Throwable;

/**
 * Service logika obrolan Direct Message (SRP & DIP).
 */
class ChatService
{
    private ChatRepository $repository;
    private NotificationDispatcherInterface $dispatcher;

    public function __construct(
        ChatRepository $repository,
        NotificationDispatcherInterface $dispatcher
    ) {
        $this->repository = $repository;
        $this->dispatcher = $dispatcher;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getThreadsForUser(int $userId): array
    {
        $threads = $this->repository->findThreadsForUser($userId);

        return array_map(
            static fn (ChatThread $thread): array => $thread->toArray(),
            $threads
        );
    }

    /**
     * @return array{thread_id:int, peer:array<string, mixed>}
     */
    public function openDirectThread(
        int $userId,
        int $targetUserId,
        string $targetName,
        string $subtitle = 'Obrolan Langsung (DM)'
    ): array {
        $cleanSubtitle = trim($subtitle) !== '' ? trim($subtitle) : 'Obrolan Langsung (DM)';

        if ($targetUserId > 0) {
            $peer = $this->repository->findActivePeerById($targetUserId);
        } elseif (trim($targetName) !== '') {
            $cleanTarget = trim((string) preg_replace('/\s*\((?:You|Anda)\)\s*$/i', '', trim($targetName)));
            $peer = $this->repository->findActivePeerByNameOrTag($cleanTarget);
        } else {
            throw new ServiceException('Target pengguna obrolan tidak valid.', 422);
        }

        if (!$peer) {
            throw new ServiceException('Akun pemain tersebut belum terdaftar di MabarLokal.', 404);
        }

        $peerId = (int) $peer['id'];
        if ($peerId === $userId) {
            throw new ServiceException('Anda tidak dapat mengirim pesan ke diri sendiri.', 422);
        }

        $thread   = $this->repository->findOrCreateDirectThread($userId, $peerId, $cleanSubtitle);
        $threadId = (int) $thread['id'];

        $this->repository->markMessagesRead($threadId, $userId);

        return [
            'thread_id' => $threadId,
            'peer'      => [
                'id'       => $peerId,
                'name'     => (string) $peer['name'],
                'tag'      => (string) $peer['username_tag'],
                'avatar'   => (string) ($peer['avatar_path'] ?? ''),
                'subtitle' => (string) $thread['subtitle'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function sendMessage(int $userId, string $senderName, int $threadId, string $rawBody): array
    {
        $body = trim($rawBody);
        if ($threadId <= 0) {
            throw new ServiceException('Thread obrolan tidak valid.', 422);
        }
        if ($body === '') {
            throw new ServiceException('Pesan tidak boleh kosong.', 422);
        }
        if (mb_strlen($body) > 1000) {
            throw new ServiceException('Isi pesan maksimal 1000 karakter.', 422);
        }

        $thread = $this->repository->findThreadById($threadId);
        if (!$thread || ((int) $thread['user_one_id'] !== $userId && (int) $thread['user_two_id'] !== $userId)) {
            throw new ServiceException('Anda tidak memiliki akses ke percakapan ini.', 403);
        }

        $recipientId = ((int) $thread['user_one_id'] === $userId)
            ? (int) $thread['user_two_id']
            : (int) $thread['user_one_id'];

        $preview      = mb_strlen($body) > 80 ? (mb_substr($body, 0, 80) . '...') : $body;
        $chatSubtitle = (string) ($thread['subtitle'] ?: 'Obrolan Langsung (DM)');
        $notification = new ChatNotification(
            $recipientId,
            'Pesan Baru dari ' . $senderName,
            sprintf('%s: "%s"', $senderName, $preview),
            $senderName,
            $chatSubtitle,
            $threadId
        );

        try {
            $this->repository->beginTransaction();
            $message = $this->repository->insertMessage($threadId, $userId, $body);
            $this->dispatcher->dispatch($notification);
            $this->repository->commit();

            return $message->toArray();
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }
    }

    public function markThreadRead(int $userId, int $threadId): void
    {
        if ($threadId <= 0) {
            throw new ServiceException('Thread obrolan tidak valid.', 422);
        }

        $thread = $this->repository->findThreadById($threadId);
        if (!$thread || ((int) $thread['user_one_id'] !== $userId && (int) $thread['user_two_id'] !== $userId)) {
            throw new ServiceException('Anda tidak memiliki akses ke percakapan ini.', 403);
        }

        $this->repository->markMessagesRead($threadId, $userId);
    }
}
