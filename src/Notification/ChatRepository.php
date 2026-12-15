<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

use MabarLokal\Core\Database;

/**
 * Repository query PostgreSQL untuk chat_threads dan chat_messages (SRP).
 */
class ChatRepository
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function beginTransaction(): void
    {
        $this->database->getConnection()->beginTransaction();
    }

    public function commit(): void
    {
        $this->database->getConnection()->commit();
    }

    public function rollBack(): void
    {
        $pdo = $this->database->getConnection();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    /**
     * @return ChatThread[]
     */
    public function findThreadsForUser(int $userId): array
    {
        $pdo  = $this->database->getConnection();
        $stmt = $pdo->prepare("
            SELECT ct.id,
                   ct.thread_key,
                   ct.subtitle,
                   ct.updated_at,
                   CASE WHEN ct.user_one_id = ? THEN ct.user_two_id ELSE ct.user_one_id END AS peer_id,
                   u.name AS peer_name,
                   u.username_tag AS peer_tag,
                   u.avatar_path AS peer_avatar,
                   (
                       SELECT COUNT(*)
                       FROM chat_messages cm
                       WHERE cm.thread_id = ct.id AND cm.sender_user_id <> ? AND cm.is_read = FALSE
                   ) AS unread_count
            FROM chat_threads ct
            JOIN users u ON u.id = (CASE WHEN ct.user_one_id = ? THEN ct.user_two_id ELSE ct.user_one_id END)
            WHERE ct.user_one_id = ? OR ct.user_two_id = ?
            ORDER BY ct.updated_at DESC, ct.id DESC
        ");
        $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
        $threadRows = $stmt->fetchAll();

        $threadIds   = array_map(static fn (array $row): int => (int) $row['id'], $threadRows);
        $messagesMap = $this->findMessagesByThreadIds($threadIds, $userId);

        $threads = [];
        foreach ($threadRows as $tr) {
            $tid = (int) $tr['id'];
            $threads[] = new ChatThread(
                $tid,
                (string) $tr['thread_key'],
                (int) $tr['peer_id'],
                (string) $tr['peer_name'],
                (string) $tr['peer_tag'],
                (string) ($tr['peer_avatar'] ?? ''),
                (string) ($tr['subtitle'] ?: 'Pemain Mabar Lokal'),
                (int) $tr['unread_count'],
                true,
                $messagesMap[$tid] ?? []
            );
        }

        return $threads;
    }

    /**
     * @param int[] $threadIds
     * @return array<int, ChatMessage[]>
     */
    private function findMessagesByThreadIds(array $threadIds, int $viewerUserId): array
    {
        if (empty($threadIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($threadIds), '?'));
        $stmt = $this->database->getConnection()->prepare("
            SELECT id, thread_id, sender_user_id, body, is_read, created_at
            FROM chat_messages
            WHERE thread_id IN ({$placeholders})
            ORDER BY created_at ASC, id ASC
        ");
        $stmt->execute($threadIds);

        $messagesMap = [];
        foreach ($stmt->fetchAll() as $row) {
            $tid = (int) $row['thread_id'];
            $messagesMap[$tid][] = ChatMessage::fromDatabaseRow($row, $viewerUserId);
        }

        return $messagesMap;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActivePeerById(int $userId): ?array
    {
        $stmt = $this->database->getConnection()
            ->prepare('SELECT id, name, username_tag, avatar_path FROM users WHERE id = ? AND is_active = TRUE LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActivePeerByNameOrTag(string $cleanTarget): ?array
    {
        $stmt = $this->database->getConnection()
            ->prepare('SELECT id, name, username_tag, avatar_path FROM users WHERE (LOWER(name) = LOWER(?) OR LOWER(username_tag) = LOWER(?)) AND is_active = TRUE LIMIT 1');
        $stmt->execute([$cleanTarget, ltrim($cleanTarget, '@')]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array{id:int, subtitle:string}
     */
    public function findOrCreateDirectThread(int $userId, int $peerId, string $subtitle): array
    {
        $userOne   = min($userId, $peerId);
        $userTwo   = max($userId, $peerId);
        $threadKey = "dm-{$userOne}-{$userTwo}";
        $pdo       = $this->database->getConnection();

        $findStmt = $pdo->prepare('SELECT id, subtitle FROM chat_threads WHERE thread_key = ? LIMIT 1');
        $findStmt->execute([$threadKey]);
        $existing = $findStmt->fetch();

        if ($existing) {
            return [
                'id'       => (int) $existing['id'],
                'subtitle' => (string) ($existing['subtitle'] ?: $subtitle),
            ];
        }

        $insStmt = $pdo->prepare('
            INSERT INTO chat_threads (thread_key, user_one_id, user_two_id, subtitle)
            VALUES (?, ?, ?, ?)
            RETURNING id
        ');
        $insStmt->execute([$threadKey, $userOne, $userTwo, mb_substr($subtitle, 0, 140)]);

        return [
            'id'       => (int) $insStmt->fetchColumn(),
            'subtitle' => $subtitle,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findThreadById(int $threadId): ?array
    {
        $stmt = $this->database->getConnection()
            ->prepare('SELECT id, user_one_id, user_two_id, subtitle FROM chat_threads WHERE id = ? LIMIT 1');
        $stmt->execute([$threadId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function insertMessage(int $threadId, int $senderId, string $body): ChatMessage
    {
        $pdo     = $this->database->getConnection();
        $insStmt = $pdo->prepare('
            INSERT INTO chat_messages (thread_id, sender_user_id, body, is_read)
            VALUES (?, ?, ?, FALSE)
            RETURNING id, created_at
        ');
        $insStmt->execute([$threadId, $senderId, $body]);
        $inserted = $insStmt->fetch() ?: [];

        $pdo->prepare('UPDATE chat_threads SET updated_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([$threadId]);

        $ts = strtotime((string) ($inserted['created_at'] ?? 'now'));

        return new ChatMessage(
            (int) ($inserted['id'] ?? 0),
            'me',
            $body,
            $ts !== false ? date('H:i', $ts) : date('H:i'),
            'Hari ini'
        );
    }

    public function markMessagesRead(int $threadId, int $readerUserId): void
    {
        $this->database->getConnection()
            ->prepare('UPDATE chat_messages SET is_read = TRUE WHERE thread_id = ? AND sender_user_id <> ? AND is_read = FALSE')
            ->execute([$threadId, $readerUserId]);
    }
}
