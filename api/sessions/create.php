<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/mabar_helpers.php';

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$category = strtolower(trim((string) ($input['category'] ?? 'esports')));
if (!in_array($category, ['esports', 'olahraga'], true)) {
    $category = 'esports';
}

$title = trim((string) ($input['title'] ?? ''));
$game  = trim((string) ($input['game'] ?? ''));
$city  = trim((string) ($input['city'] ?? ''));

if ($title === '' || mb_strlen($title) < 3) {
    jsonError('Nama sesi minimal 3 karakter.', 422);
}
validateMaxLength($title, 50, 'Nama sesi');

if ($game === '') {
    jsonError('Harap pilih game atau cabang olahraga.', 422);
}
validateMaxLength($game, 80, 'Nama game / olahraga');

if ($category === 'olahraga') {
    if ($city === '' || str_contains(strtolower($city), 'online')) {
        jsonError('Untuk sesi olahraga, wajib memilih kota lapangan.', 422);
    }
} else {
    if ($city === '' || str_contains(strtolower($city), 'bebas')) {
        $city = 'Online';
    }
}
validateMaxLength($city, 60, 'Kota');

$maxAllowed = mabarGameCapacity($game, $category);
$maxSlot    = (int) ($input['max_slot'] ?? $maxAllowed);
$maxSlot    = max(2, min($maxSlot, max($maxAllowed, 22)));

$placeLabel = $category === 'olahraga'
    ? $city
    : (strtolower($city) === 'online' ? 'Online (Server Indo)' : "Online / {$city}");

$description = trim((string) ($input['description'] ?? ''));
validateMaxLength($description, 120, 'Deskripsi sesi');

$mode = $category === 'olahraga'
    ? (in_array(strtolower($game), ['futsal', 'basket'], true) ? '5v5' : 'Fun Game')
    : 'Ranked';

$defaultRules = [];

$slug = ($category === 'olahraga' ? 'ol-' : 'es-') . bin2hex(random_bytes(4));

try {
    $pdo = getDB();
    mabarCleanupExpiredSessions($pdo);

    $uid = (int) $user['id'];

    $hostCheck = $pdo->prepare("
        SELECT slug, title
        FROM mabar_sessions
        WHERE host_user_id = ? AND status IN ('open', 'full', 'ongoing')
        LIMIT 1
    ");
    $hostCheck->execute([$uid]);
    if ($existingHost = $hostCheck->fetch()) {
        jsonError(
            sprintf('Anda sudah memiliki sesi aktif "%s". Selesaikan atau batalkan sesi tersebut sebelum membuat sesi baru.', $existingHost['title']),
            409
        );
    }

    $inSessionCheck = $pdo->prepare("
        SELECT s.slug, s.title
        FROM mabar_participants mp
        JOIN mabar_sessions s ON s.id = mp.session_id
        WHERE mp.user_id = ?
          AND mp.role IN ('host', 'member')
          AND s.status IN ('open', 'full', 'ongoing')
        LIMIT 1
    ");
    $inSessionCheck->execute([$uid]);
    if ($activeJoined = $inSessionCheck->fetch()) {
        jsonError(
            sprintf('Anda sedang tergabung di sesi "%s". Keluar dari sesi tersebut terlebih dahulu sebelum membuat sesi baru.', $activeJoined['title']),
            409
        );
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO mabar_sessions
            (slug, host_user_id, category, game, title, description, city, place_label, schedule_label, start_time, end_time, mode, join_rule, max_slot, rules_json, specs_json, is_featured, status)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, FALSE, 'open')
        RETURNING id
    ");
    $stmt->execute([
        $slug,
        (int) $user['id'],
        $category,
        $game,
        $title,
        $description,
        $city,
        $placeLabel,
        'Jadwal fleksibel',
        '',
        '',
        $mode,
        'Ask For Join',
        $maxSlot,
        json_encode($defaultRules, JSON_UNESCAPED_UNICODE),
        json_encode([], JSON_UNESCAPED_UNICODE),
    ]);
    $sessionId = (int) $stmt->fetchColumn();

    $rankLabel = $category === 'olahraga' ? 'Host Lapangan' : 'Host Sesi';
    $partStmt = $pdo->prepare("
        INSERT INTO mabar_participants (session_id, user_id, role, rank_label, is_ready)
        VALUES (?, ?, 'host', ?, TRUE)
    ");
    $partStmt->execute([$sessionId, (int) $user['id'], $rankLabel]);

    $pdo->commit();

    jsonSuccess('Sesi mabar berhasil dibuat!', [
        'id'       => $sessionId,
        'slug'     => $slug,
        'redirect' => 'pages/sesi/index.php?id=' . urlencode($slug),
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonError('Gagal membuat sesi baru di database.', 500);
}
