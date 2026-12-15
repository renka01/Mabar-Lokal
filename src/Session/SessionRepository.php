<?php

declare(strict_types=1);

namespace MabarLokal\Session;

use MabarLokal\Core\Database;
use PDO;
use Throwable;

/**
 * Repository query PostgreSQL untuk mabar_sessions dan mabar_participants (SRP).
 */
class SessionRepository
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

    public function cleanupExpired(): void
    {
        $pdo = $this->database->getConnection();

        try {
            $pdo->exec("DELETE FROM mabar_sessions WHERE status IN ('finished', 'cancelled')");

            $stmt = $pdo->query("
                SELECT id, start_time, end_time, created_at
                FROM mabar_sessions
                WHERE status IN ('open', 'full', 'ongoing')
            ");
            $now        = time();
            $expiredIds = [];

            foreach ($stmt->fetchAll() as $row) {
                $endRaw    = str_replace('.', ':', trim((string) ($row['end_time'] ?? '')));
                $startRaw  = str_replace('.', ':', trim((string) ($row['start_time'] ?? '')));
                $createdTs = strtotime((string) ($row['created_at'] ?? 'now'));
                if ($createdTs === false) {
                    continue;
                }

                if ($endRaw !== '' && preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $endRaw, $m)) {
                    $baseDate = date('Y-m-d', $createdTs);
                    $endTs    = strtotime("{$baseDate} {$m[1]}:{$m[2]}:00");
                    if ($endTs !== false) {
                        if ($startRaw !== '' && preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $startRaw, $sm)) {
                            $startTs = strtotime("{$baseDate} {$sm[1]}:{$sm[2]}:00");
                            if ($startTs !== false && $endTs <= $startTs) {
                                $endTs += 86400;
                            }
                        }
                        if ($now > ($endTs + 900)) {
                            $expiredIds[] = (int) $row['id'];
                        }
                    }
                } elseif (($now - $createdTs) > (48 * 3600)) {
                    $expiredIds[] = (int) $row['id'];
                }
            }

            if (!empty($expiredIds)) {
                $placeholders = implode(',', array_fill(0, count($expiredIds), '?'));
                $del          = $pdo->prepare("DELETE FROM mabar_sessions WHERE id IN ({$placeholders})");
                $del->execute($expiredIds);
            }
        } catch (Throwable $e) {
        }
    }

    /**
     * @return array{total:int, items:MabarSession[], my_roles:array<int, string>}
     */
    public function listFiltered(
        string $category,
        string $game,
        string $city,
        string $query,
        bool $availableOnly,
        int $limit,
        int $offset,
        ?int $currentUserId
    ): array {
        $pdo    = $this->database->getConnection();
        $where  = ["s.status IN ('open', 'full')"];
        $params = [];

        if (in_array($category, ['esports', 'olahraga'], true)) {
            $where[]  = 's.category = ?';
            $params[] = $category;
        }

        if ($game !== '') {
            $where[]  = 'LOWER(s.game) LIKE ?';
            $params[] = '%' . $game . '%';
        }

        if ($city !== '' && !str_contains($city, 'online') && !str_contains($city, 'semua')) {
            $where[]  = '(LOWER(s.city) LIKE ? OR LOWER(s.place_label) LIKE ?)';
            $params[] = '%' . $city . '%';
            $params[] = '%' . $city . '%';
        }

        if ($query !== '') {
            $where[]  = '(LOWER(s.title) LIKE ? OR LOWER(s.game) LIKE ? OR LOWER(s.place_label) LIKE ? OR LOWER(s.city) LIKE ? OR LOWER(u.name) LIKE ?)';
            $like     = '%' . $query . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $availSql = $availableOnly
            ? "AND (SELECT COUNT(*) FROM mabar_participants mp2 WHERE mp2.session_id = s.id AND mp2.role IN ('host', 'member')) < s.max_slot"
            : '';

        $countStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM mabar_sessions s
            JOIN users u ON u.id = s.host_user_id
            WHERE {$whereSql} {$availSql}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $listStmt = $pdo->prepare("
            SELECT s.*,
                   u.name AS host_name,
                   (SELECT COUNT(*) FROM mabar_participants mp WHERE mp.session_id = s.id AND mp.role IN ('host', 'member')) AS filled_slot
            FROM mabar_sessions s
            JOIN users u ON u.id = s.host_user_id
            WHERE {$whereSql} {$availSql}
            ORDER BY s.is_featured DESC, s.created_at DESC, s.id DESC
            LIMIT ? OFFSET ?
        ");
        $idx = 1;
        foreach ($params as $param) {
            $listStmt->bindValue($idx++, $param, PDO::PARAM_STR);
        }
        $listStmt->bindValue($idx++, $limit, PDO::PARAM_INT);
        $listStmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $listStmt->execute();
        $rows = $listStmt->fetchAll();

        $sessionIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $avatarsMap = $this->fetchAvatarsMap($sessionIds);
        $myRoles    = $this->fetchUserRolesMap($sessionIds, $currentUserId);

        $items = [];
        foreach ($rows as $row) {
            $sid     = (int) $row['id'];
            $items[] = MabarSession::fromDatabaseRow($row, $avatarsMap[$sid] ?? []);
        }

        return [
            'total'    => $total,
            'items'    => $items,
            'my_roles' => $myRoles,
        ];
    }

    /**
     * @param int[] $sessionIds
     * @return array<int, array<int, array{name:string, avatar:string}>>
     */
    private function fetchAvatarsMap(array $sessionIds): array
    {
        if (empty($sessionIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($sessionIds), '?'));
        $stmt = $this->database->getConnection()->prepare("
            SELECT mp.session_id, u.name, u.avatar_path
            FROM mabar_participants mp
            JOIN users u ON u.id = mp.user_id
            WHERE mp.session_id IN ({$placeholders}) AND mp.role IN ('host', 'member')
            ORDER BY CASE WHEN mp.role = 'host' THEN 0 ELSE 1 END, mp.joined_at ASC
        ");
        $stmt->execute($sessionIds);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $sid = (int) $row['session_id'];
            if (!isset($map[$sid])) {
                $map[$sid] = [];
            }
            if (count($map[$sid]) < 4) {
                $map[$sid][] = [
                    'name'   => (string) $row['name'],
                    'avatar' => (string) ($row['avatar_path'] ?? ''),
                ];
            }
        }

        return $map;
    }

    /**
     * @param int[] $sessionIds
     * @return array<int, string>
     */
    private function fetchUserRolesMap(array $sessionIds, ?int $userId): array
    {
        if (empty($sessionIds) || $userId === null) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($sessionIds), '?'));
        $stmt = $this->database->getConnection()->prepare("
            SELECT session_id, role
            FROM mabar_participants
            WHERE user_id = ? AND session_id IN ({$placeholders})
        ");
        $stmt->execute(array_merge([$userId], $sessionIds));

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['session_id']] = (string) $row['role'];
        }

        return $map;
    }

    public function findByIdentifier(string $identifier): ?MabarSession
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        $pdo     = $this->database->getConnection();
        $sqlBase = "
            SELECT s.*,
                   u.name AS host_name,
                   u.username_tag AS host_tag,
                   u.avatar_path AS host_avatar,
                   (SELECT COUNT(*) FROM mabar_participants mp WHERE mp.session_id = s.id AND mp.role IN ('host', 'member')) AS filled_slot
            FROM mabar_sessions s
            JOIN users u ON u.id = s.host_user_id
        ";

        if (ctype_digit($identifier)) {
            $stmt = $pdo->prepare($sqlBase . ' WHERE s.id = ? OR s.slug = ? LIMIT 1');
            $stmt->execute([(int) $identifier, $identifier]);
        } else {
            $stmt = $pdo->prepare($sqlBase . ' WHERE s.slug = ? LIMIT 1');
            $stmt->execute([$identifier]);
        }

        $row = $stmt->fetch();

        return $row ? MabarSession::fromDatabaseRow($row) : null;
    }

    public function findActiveHostedSessionTitle(int $userId): ?string
    {
        $stmt = $this->database->getConnection()->prepare("
            SELECT title
            FROM mabar_sessions
            WHERE host_user_id = ? AND status IN ('open', 'full', 'ongoing')
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        return $row ? (string) $row['title'] : null;
    }

    public function findActiveJoinedSessionTitle(int $userId): ?string
    {
        $stmt = $this->database->getConnection()->prepare("
            SELECT s.title
            FROM mabar_participants mp
            JOIN mabar_sessions s ON s.id = mp.session_id
            WHERE mp.user_id = ?
              AND mp.role IN ('host', 'member')
              AND s.status IN ('open', 'full', 'ongoing')
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        return $row ? (string) $row['title'] : null;
    }

    public function createWithHost(MabarSession $session): int
    {
        $pdo = $this->database->getConnection();

        $stmt = $pdo->prepare("
            INSERT INTO mabar_sessions
                (slug, host_user_id, category, game, title, description, city, place_label, schedule_label, start_time, end_time, mode, join_rule, max_slot, rules_json, specs_json, is_featured, status)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, FALSE, 'open')
            RETURNING id
        ");
        $stmt->execute([
            $session->getSlug(),
            $session->getHostUserId(),
            $session->getCategory(),
            $session->getGame(),
            $session->getTitle(),
            $session->getDescription(),
            $session->getCity(),
            $session->getPlaceLabel(),
            $session->getScheduleLabel(),
            '',
            '',
            $session->getMode(),
            $session->getJoinRule(),
            $session->getMaxSlot(),
            json_encode([], JSON_UNESCAPED_UNICODE),
            json_encode([], JSON_UNESCAPED_UNICODE),
        ]);
        $sessionId = (int) $stmt->fetchColumn();

        $partStmt = $pdo->prepare("
            INSERT INTO mabar_participants (session_id, user_id, role, rank_label, is_ready)
            VALUES (?, ?, 'host', ?, TRUE)
        ");
        $partStmt->execute([$sessionId, $session->getHostUserId(), $session->getHostRankLabel()]);

        return $sessionId;
    }

    public function findParticipantRole(int $sessionId, int $userId): ?string
    {
        $stmt = $this->database->getConnection()
            ->prepare('SELECT role FROM mabar_participants WHERE session_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$sessionId, $userId]);
        $row = $stmt->fetch();

        return $row ? (string) ($row['role'] ?? 'member') : null;
    }

    public function addParticipant(int $sessionId, int $userId, string $role, string $rankLabel): void
    {
        $this->database->getConnection()->prepare('
            INSERT INTO mabar_participants (session_id, user_id, role, rank_label, is_ready)
            VALUES (?, ?, ?, ?, FALSE)
        ')->execute([$sessionId, $userId, $role, $rankLabel]);
    }

    /**
     * @return array{id:int, name:string}|null
     */
    public function findParticipantWithRole(int $sessionId, int $userId, string $role): ?array
    {
        $stmt = $this->database->getConnection()->prepare('
            SELECT mp.id, u.name
            FROM mabar_participants mp
            JOIN users u ON u.id = mp.user_id
            WHERE mp.session_id = ? AND mp.user_id = ? AND mp.role = ?
            LIMIT 1
        ');
        $stmt->execute([$sessionId, $userId, $role]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'id'   => (int) $row['id'],
            'name' => (string) $row['name'],
        ];
    }

    public function promotePendingToMember(int $participantId): void
    {
        $this->database->getConnection()
            ->prepare("UPDATE mabar_participants SET role = 'member' WHERE id = ?")
            ->execute([$participantId]);
    }

    public function deletePendingParticipant(int $participantId): void
    {
        $this->database->getConnection()
            ->prepare("DELETE FROM mabar_participants WHERE id = ? AND role = 'pending'")
            ->execute([$participantId]);
    }

    public function removeParticipant(int $sessionId, int $userId): int
    {
        $stmt = $this->database->getConnection()
            ->prepare('DELETE FROM mabar_participants WHERE session_id = ? AND user_id = ?');
        $stmt->execute([$sessionId, $userId]);

        return $stmt->rowCount();
    }

    /**
     * @return array{updated:int, ready_count:int, total_players:int}
     */
    public function setReady(int $sessionId, int $userId, bool $isReady): array
    {
        $pdo  = $this->database->getConnection();
        $stmt = $pdo->prepare('UPDATE mabar_participants SET is_ready = ? WHERE session_id = ? AND user_id = ?');
        $stmt->bindValue(1, $isReady, PDO::PARAM_BOOL);
        $stmt->bindValue(2, $sessionId, PDO::PARAM_INT);
        $stmt->bindValue(3, $userId, PDO::PARAM_INT);
        $stmt->execute();

        $updated = $stmt->rowCount();
        $stats   = $pdo->prepare("
            SELECT COUNT(*) AS total_players,
                   COUNT(*) FILTER (WHERE is_ready = TRUE) AS ready_count
            FROM mabar_participants
            WHERE session_id = ? AND role IN ('host', 'member')
        ");
        $stats->execute([$sessionId]);
        $row = $stats->fetch() ?: [];

        return [
            'updated'       => $updated,
            'ready_count'   => (int) ($row['ready_count'] ?? 0),
            'total_players' => (int) ($row['total_players'] ?? 0),
        ];
    }

    public function transferHostOwnership(int $sessionId, int $oldHostId, int $newHostId): void
    {
        $pdo = $this->database->getConnection();
        $pdo->prepare('UPDATE mabar_sessions SET host_user_id = ? WHERE id = ?')
            ->execute([$newHostId, $sessionId]);
        $pdo->prepare("UPDATE mabar_participants SET role = 'member' WHERE session_id = ? AND user_id = ?")
            ->execute([$sessionId, $oldHostId]);
        $pdo->prepare("UPDATE mabar_participants SET role = 'host', is_ready = TRUE WHERE session_id = ? AND user_id = ?")
            ->execute([$sessionId, $newHostId]);
    }

    /**
     * @param string[] $rules
     * @param array<string, string> $specs
     */
    public function updateSettings(
        int $sessionId,
        string $title,
        string $description,
        string $joinRule,
        string $startTime,
        string $endTime,
        string $scheduleLabel,
        int $maxSlot,
        array $rules,
        array $specs
    ): void {
        $this->database->getConnection()->prepare('
            UPDATE mabar_sessions
            SET title = ?, description = ?, join_rule = ?, start_time = ?, end_time = ?,
                schedule_label = ?, max_slot = ?, rules_json = ?, specs_json = ?
            WHERE id = ?
        ')->execute([
            $title,
            $description,
            $joinRule,
            mb_substr($startTime, 0, 10),
            mb_substr($endTime, 0, 10),
            $scheduleLabel,
            $maxSlot,
            json_encode($rules, JSON_UNESCAPED_UNICODE),
            json_encode($specs, JSON_UNESCAPED_UNICODE),
            $sessionId,
        ]);
    }

    public function deleteSession(int $sessionId): void
    {
        $this->database->getConnection()
            ->prepare('DELETE FROM mabar_sessions WHERE id = ?')
            ->execute([$sessionId]);
    }

    public function syncStatus(int $sessionId): void
    {
        $pdo  = $this->database->getConnection();
        $stmt = $pdo->prepare("
            SELECT s.max_slot, s.status,
                   (SELECT COUNT(*) FROM mabar_participants mp WHERE mp.session_id = s.id AND mp.role IN ('host', 'member')) AS filled
            FROM mabar_sessions s
            WHERE s.id = ?
            LIMIT 1
        ");
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch();
        if (!$row || in_array($row['status'], ['finished', 'cancelled'], true)) {
            return;
        }

        $nextStatus = ((int) $row['filled'] >= (int) $row['max_slot']) ? 'full' : 'open';
        if ($nextStatus !== $row['status']) {
            $pdo->prepare('UPDATE mabar_sessions SET status = ? WHERE id = ?')
                ->execute([$nextStatus, $sessionId]);
        }
    }
}
