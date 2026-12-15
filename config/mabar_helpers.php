<?php
if (!function_exists('mabarGameIcon')) {
    function mabarGameIcon(string $game, string $category = 'esports'): string
    {
        $map = [
            'mobile legends'    => 'asset/icon/ml-logo.jpeg',
            'valorant'          => 'asset/icon/Valoran1.svg',
            'pubg mobile'       => 'asset/icon/pubgm-logo.jpeg',
            'pubg pc'           => 'asset/icon/pubg-pc-logo.jpeg',
            'dota 2'            => 'asset/icon/dota2-logo.jpeg',
            'counter-strike 2'  => 'asset/icon/cs2-logo.jpeg',
            'cs2'               => 'asset/icon/cs2-logo.jpeg',
            'league of legends' => 'asset/icon/lol-logo.jpeg',
            'honor of kings'    => 'asset/icon/hok-logo.png',
            'futsal'            => 'asset/icon/Futsal.png',
            'basket'            => 'asset/icon/Basket.png',
            'badminton'         => 'asset/icon/Bulu Tangkis.png',
            'bulu tangkis'      => 'asset/icon/Bulu Tangkis.png',
            'sepak bola'        => 'asset/icon/sepak-bola.svg',
            'mini soccer'       => 'asset/icon/sepak-bola.svg',
            'tenis'             => 'asset/icon/tenis.svg',
            'tenis lapangan'    => 'asset/icon/tenis.svg',
            'voli'              => 'asset/icon/voli.svg',
            'biliar'            => 'asset/icon/Billiard.png',
            'billiard'          => 'asset/icon/Billiard.png',
            'padel'             => 'asset/icon/padel.png',
            'lari'              => 'asset/icon/lARI.png',
        ];

        $key = strtolower(trim($game));
        if (isset($map[$key])) {
            return $map[$key];
        }
        foreach ($map as $k => $icon) {
            if ($key !== '' && str_contains($key, $k)) {
                return $icon;
            }
        }

        return $category === 'olahraga' ? 'asset/icon/Futsal.png' : 'asset/icon/Valoran1.svg';
    }
}

if (!function_exists('mabarGameCapacity')) {
    function mabarGameCapacity(string $game, string $category = 'esports'): int
    {
        $map = [
            'mobile legends'    => 5,
            'honor of kings'    => 5,
            'valorant'          => 5,
            'pubg mobile'       => 4,
            'pubg pc'           => 4,
            'free fire'         => 4,
            'dota 2'            => 5,
            'counter-strike 2'  => 5,
            'cs2'               => 5,
            'league of legends' => 5,
            'apex legends'      => 3,
            'futsal'            => 10,
            'mini soccer'       => 14,
            'sepak bola'        => 22,
            'basket'            => 10,
            'badminton'         => 4,
            'bulu tangkis'      => 4,
            'tenis'             => 8,
            'tenis lapangan'    => 8,
            'tenis meja'        => 4,
            'voli'              => 12,
            'biliar'            => 4,
            'billiard'          => 4,
            'padel'             => 4,
            'lari'              => 12,
        ];

        $key = strtolower(trim($game));
        if (isset($map[$key])) {
            return $map[$key];
        }
        foreach ($map as $k => $cap) {
            if ($key !== '' && str_contains($key, $k)) {
                return $cap;
            }
        }

        return $category === 'olahraga' ? 10 : 5;
    }
}

if (!function_exists('mabarFormatSessionCard')) {
    function mabarFormatSessionCard(array $row): array
    {
        $category = (string) ($row['category'] ?? 'esports');
        $game     = (string) ($row['game'] ?? 'Valorant');

        $rules = [];
        if (!empty($row['rules_json'])) {
            $decoded = json_decode((string) $row['rules_json'], true);
            if (is_array($decoded)) {
                $rules = array_values(array_filter(array_map('strval', $decoded)));
            }
        }

        $specs = [];
        if (!empty($row['specs_json'])) {
            $decoded = json_decode((string) $row['specs_json'], true);
            if (is_array($decoded)) {
                $specs = $decoded;
            }
        }

        $startTime = trim((string) ($row['start_time'] ?? ''));
        $endTime   = trim((string) ($row['end_time'] ?? ''));
        $dateLabel = trim((string) ($row['schedule_label'] ?? ''));
        if ($dateLabel === '') {
            if ($startTime !== '' && $endTime !== '') {
                $dateLabel = "{$startTime} - {$endTime} WIB";
            } elseif ($startTime !== '') {
                $dateLabel = "{$startTime} WIB";
            } else {
                $dateLabel = 'Jadwal fleksibel';
            }
        }

        return [
            'id'           => (int) $row['id'],
            'slug'         => (string) $row['slug'],
            'host_user_id' => (int) $row['host_user_id'],
            'host_name'    => (string) ($row['host_name'] ?? 'Host'),
            'category'     => $category,
            'game'         => $game,
            'icon'         => mabarGameIcon($game, $category),
            'title'        => (string) $row['title'],
            'description'  => (string) ($row['description'] ?? ''),
            'city'         => (string) ($row['city'] ?? 'Online'),
            'place'        => (string) ($row['place_label'] ?? ($row['city'] ?? 'Online')),
            'date'         => $dateLabel,
            'start_time'   => $startTime,
            'end_time'     => $endTime,
            'mode'         => (string) ($row['mode'] ?? 'Ranked'),
            'join_rule'    => (string) ($row['join_rule'] ?? 'Ask For Join'),
            'slot'         => (int) ($row['filled_slot'] ?? 0),
            'maxSlot'      => (int) ($row['max_slot'] ?? 5),
            'is_featured'  => filter_var($row['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'status'       => (string) ($row['status'] ?? 'open'),
            'rules'        => $rules,
            'specs'        => $specs,
            'avatars'      => isset($row['avatars']) && is_array($row['avatars']) ? $row['avatars'] : [],
        ];
    }
}

if (!function_exists('mabarFindSession')) {
    function mabarFindSession(PDO $pdo, string $identifier): ?array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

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
        return $row ?: null;
    }
}

if (!function_exists('mabarFetchParticipants')) {
    function mabarFetchParticipants(PDO $pdo, int $sessionId): array
    {
        $stmt = $pdo->prepare("
            SELECT mp.id AS participant_id,
                   mp.session_id,
                   mp.user_id,
                   mp.role,
                   mp.rank_label,
                   mp.is_ready,
                   mp.joined_at,
                   u.name,
                   u.username_tag,
                   u.city,
                   u.bio,
                   u.avatar_path,
                   u.banner_path,
                   u.pref_games_json
            FROM mabar_participants mp
            JOIN users u ON u.id = mp.user_id
            WHERE mp.session_id = ? AND mp.role IN ('host', 'member')
            ORDER BY CASE WHEN mp.role = 'host' THEN 0 ELSE 1 END, mp.joined_at ASC, mp.id ASC
        ");
        $stmt->execute([$sessionId]);
        $rows = $stmt->fetchAll();

        $result = [];
        foreach ($rows as $r) {
            $games = [];
            if (!empty($r['pref_games_json'])) {
                $decoded = json_decode((string) $r['pref_games_json'], true);
                if (is_array($decoded)) {
                    $games = array_values(array_filter(array_map('strval', $decoded)));
                }
            }
            $result[] = [
                'participant_id' => (int) $r['participant_id'],
                'user_id'        => (int) $r['user_id'],
                'role'           => (string) $r['role'],
                'isHost'         => $r['role'] === 'host',
                'isLeader'       => $r['role'] === 'host',
                'isReady'        => filter_var($r['is_ready'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'nama'           => (string) $r['name'],
                'username_tag'   => (string) $r['username_tag'],
                'rank'           => (string) ($r['rank_label'] ?: 'Pemain Komunitas'),
                'city'           => (string) ($r['city'] ?: 'Malang'),
                'bio'            => (string) ($r['bio'] ?: ''),
                'avatar'         => (string) ($r['avatar_path'] ?: ''),
                'banner'         => (string) ($r['banner_path'] ?: ''),
                'pref_games'     => $games,
            ];
        }

        return $result;
    }
}

if (!function_exists('mabarFetchPendingRequests')) {
    function mabarFetchPendingRequests(PDO $pdo, int $sessionId): array
    {
        $stmt = $pdo->prepare("
            SELECT mp.id AS participant_id,
                   mp.session_id,
                   mp.user_id,
                   mp.rank_label,
                   mp.joined_at,
                   u.name,
                   u.username_tag,
                   u.city,
                   u.bio,
                   u.avatar_path
            FROM mabar_participants mp
            JOIN users u ON u.id = mp.user_id
            WHERE mp.session_id = ? AND mp.role = 'pending'
            ORDER BY mp.joined_at ASC, mp.id ASC
        ");
        $stmt->execute([$sessionId]);
        $rows = $stmt->fetchAll();

        $result = [];
        foreach ($rows as $r) {
            $result[] = [
                'participant_id' => (int) $r['participant_id'],
                'user_id'        => (int) $r['user_id'],
                'nama'           => (string) $r['name'],
                'username_tag'   => (string) $r['username_tag'],
                'rank'           => (string) ($r['rank_label'] ?: 'Pemain Komunitas'),
                'city'           => (string) ($r['city'] ?: 'Malang'),
                'bio'            => (string) ($r['bio'] ?: ''),
                'avatar'         => (string) ($r['avatar_path'] ?: ''),
                'joined_at'      => (string) ($r['joined_at'] ?? ''),
            ];
        }
        return $result;
    }
}

if (!function_exists('mabarCleanupExpiredSessions')) {
    function mabarCleanupExpiredSessions(PDO $pdo): void
    {
        try {
            $pdo->exec("DELETE FROM mabar_sessions WHERE status IN ('finished', 'cancelled')");

            $stmt = $pdo->query("
                SELECT id, start_time, end_time, created_at
                FROM mabar_sessions
                WHERE status IN ('open', 'full', 'ongoing')
            ");
            $now = time();
            $expiredIds = [];

            foreach ($stmt->fetchAll() as $row) {
                $endRaw   = str_replace('.', ':', trim((string) ($row['end_time'] ?? '')));
                $startRaw = str_replace('.', ':', trim((string) ($row['start_time'] ?? '')));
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
                $del = $pdo->prepare("DELETE FROM mabar_sessions WHERE id IN ({$placeholders})");
                $del->execute($expiredIds);
            }
        } catch (Throwable $e) {
        }
    }
}

if (!function_exists('mabarSyncSessionStatus')) {
    function mabarSyncSessionStatus(PDO $pdo, int $sessionId): void
    {
        $stmt = $pdo->prepare("
            SELECT s.max_slot, s.status,
                   (SELECT COUNT(*) FROM mabar_participants mp WHERE mp.session_id = s.id AND mp.role IN ('host', 'member')) AS filled
            FROM mabar_sessions s
            WHERE s.id = ?
            LIMIT 1
        ");
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch();
        if (!$row) {
            return;
        }
        if (in_array($row['status'], ['finished', 'cancelled'], true)) {
            return;
        }

        $nextStatus = ((int) $row['filled'] >= (int) $row['max_slot']) ? 'full' : 'open';
        if ($nextStatus !== $row['status']) {
            $pdo->prepare('UPDATE mabar_sessions SET status = ? WHERE id = ?')
                ->execute([$nextStatus, $sessionId]);
        }
    }
}

if (!function_exists('mabarCreateNotification')) {
    function mabarCreateNotification(
        PDO $pdo,
        int $userId,
        string $category,
        string $title,
        string $message,
        ?string $actionLabel = null,
        ?string $href = null
    ): void {
        try {
            require_once __DIR__ . '/../src/autoload.php';
            $db         = new \MabarLokal\Core\Database($pdo);
            $repository = new \MabarLokal\Notification\NotificationRepository($db);
            $dispatcher = new \MabarLokal\Notification\DatabaseNotificationDispatcher($repository);
            $service    = new \MabarLokal\Notification\NotificationService($repository, $dispatcher);

            $service->send(new \MabarLokal\Notification\ActivityNotification(
                $userId,
                $category,
                $title,
                $message,
                (string) ($actionLabel ?? ''),
                (string) ($href ?? '')
            ));
        } catch (Throwable $e) {
        }
    }
}
