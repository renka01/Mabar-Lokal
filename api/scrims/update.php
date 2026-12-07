<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/scrim_helpers.php';

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$scrimKey = trim((string) ($input['scrim_id'] ?? $input['slug'] ?? ''));
if ($scrimKey === '') {
    jsonError('ID scrim tidak valid.', 422);
}

try {
    $pdo   = getDB();
    $scrim = scrimFindByKey($pdo, $scrimKey);
    if (!$scrim) {
        jsonError('Tantangan scrim tidak ditemukan.', 404);
    }

    if ((int) $scrim['creator_user_id'] !== (int) $user['id']) {
        jsonError('Hanya Kapten Host yang dapat mengubah pengaturan match.', 403);
    }

    $teamName    = trim((string) ($input['team_name'] ?? $scrim['nama_tim']));
    $dateVal     = trim((string) ($input['date'] ?? 'Hari ini'));
    $timeVal     = trim((string) ($input['time'] ?? '20:30 WIB'));
    $formatShort = trim((string) ($input['format_short'] ?? $scrim['format_short']));
    $formatLabel = trim((string) ($input['format_label'] ?? scrimFormatLabelFromShort($formatShort)));
    $venueVal    = trim((string) ($input['venue'] ?? $scrim['lokasi']));
    $notesVal    = trim((string) ($input['notes'] ?? ''));
    $roomId      = trim((string) ($input['room_id'] ?? ''));
    $roomPass    = trim((string) ($input['room_password'] ?? ''));

    if ($teamName === '') {
        jsonError('Nama sesi tidak boleh kosong.', 422);
    }
    validateMaxLength($teamName, 50, 'Nama sesi / tim');
    validateMaxLength($dateVal, 30, 'Tanggal pertandingan');
    validateMaxLength($timeVal, 20, 'Jam main');
    validateMaxLength($formatShort, 20, 'Format pertandingan');
    validateMaxLength($venueVal, 60, 'Server / venue pertandingan');
    validateMaxLength($notesVal, 300, 'Catatan & kesepakatan');
    validateMaxLength($roomId, 40, 'Room ID');
    validateMaxLength($roomPass, 20, 'Password room');

    $scheduleLabel = $dateVal !== '' && $timeVal !== '' ? "{$dateVal}, {$timeVal}" : ($dateVal ?: $timeVal ?: $scrim['jadwal']);

    $lowerDate   = strtolower($dateVal);
    $dayCategory = 'lainnya';
    if (str_contains($lowerDate, 'hari ini')) {
        $dayCategory = 'hari_ini';
    } elseif (str_contains($lowerDate, 'sabtu') || str_contains($lowerDate, 'minggu') || str_contains($lowerDate, 'weekend') || str_contains($lowerDate, 'akhir pekan')) {
        $dayCategory = 'weekend';
    }

    $stmt = $pdo->prepare('
        UPDATE scrim_matches
        SET team_name = ?,
            schedule_label = ?,
            day_category = ?,
            format_short = ?,
            format_label = ?,
            location_label = ?,
            notes = ?,
            room_id = ?,
            room_password = ?
        WHERE id = ?
    ');
    $stmt->execute([
        $teamName,
        mb_substr($scheduleLabel, 0, 100),
        $dayCategory,
        $formatShort,
        mb_substr($formatLabel, 0, 100),
        $venueVal,
        $notesVal,
        $roomId !== '' ? $roomId : null,
        $roomPass !== '' ? $roomPass : null,
        (int) $scrim['db_id'],
    ]);

    jsonSuccess('Pengaturan jadwal tanding & rules berhasil disimpan!', [
        'nama_tim'      => mb_substr($teamName, 0, 120),
        'jadwal'        => $scheduleLabel,
        'format_short'  => $formatShort,
        'format_label'  => $formatLabel,
        'lokasi'        => $venueVal,
        'catatan'       => $notesVal,
        'room_id'       => $roomId,
        'room_password' => $roomPass,
    ]);
} catch (PDOException $e) {
    jsonError('Gagal menyimpan pengaturan scrim.', 500);
}
