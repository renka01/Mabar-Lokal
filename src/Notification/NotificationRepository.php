<?php

declare(strict_types=1);

namespace MabarLokal\Notification;

use MabarLokal\Core\Database;
use PDO;

/**
 * Repository query PostgreSQL untuk tabel notifications (SRP).
 */
class NotificationRepository
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    /**
     * @return NotificationItem[]
     */
    public function findByUser(int $userId, int $limit = 40): array
    {
        $pdo  = $this->database->getConnection();
        $stmt = $pdo->prepare('
            SELECT id, user_id, category, title, message, action_label, href, action_type, meta_json, is_read, created_at
            FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC, id DESC
            LIMIT ?
        ');
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = NotificationItem::fromDatabaseRow($row);
        }

        return $items;
    }

    public function save(NotificationItem $notification): bool
    {
        $data = $notification->toPersistenceData();
        $pdo  = $this->database->getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO notifications (user_id, category, title, message, action_label, href, action_type, meta_json, is_read)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');

        $stmt->bindValue(1, (int) $data['user_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, (string) $data['category'], PDO::PARAM_STR);
        $stmt->bindValue(3, (string) $data['title'], PDO::PARAM_STR);
        $stmt->bindValue(4, (string) $data['message'], PDO::PARAM_STR);
        $stmt->bindValue(5, $data['action_label'], $data['action_label'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(6, $data['href'], $data['href'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(7, $data['action_type'], $data['action_type'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(8, $data['meta_json'], $data['meta_json'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(9, (bool) $data['is_read'], PDO::PARAM_BOOL);

        return $stmt->execute();
    }

    public function markRead(int $id, int $userId): void
    {
        $this->database->getConnection()
            ->prepare('UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?')
            ->execute([$id, $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->database->getConnection()
            ->prepare('UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE')
            ->execute([$userId]);
    }

    public function deleteById(int $id, int $userId): void
    {
        $this->database->getConnection()
            ->prepare('DELETE FROM notifications WHERE id = ? AND user_id = ?')
            ->execute([$id, $userId]);
    }

    public function clearRead(int $userId): void
    {
        $this->database->getConnection()
            ->prepare('DELETE FROM notifications WHERE user_id = ? AND is_read = TRUE')
            ->execute([$userId]);
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->database->getConnection()
            ->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE');
        $stmt->execute([$userId]);

        return (int) $stmt->fetchColumn();
    }
}
