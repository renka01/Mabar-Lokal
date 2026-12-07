<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/mabar_helpers.php';

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$sessionKey = trim((string) ($input['session_id'] ?? $input['slug'] ?? ''));
if ($sessionKey === '') {
    jsonError('ID sesi tidak valid.', 422);
}

try {
    $pdo     = getDB();
    $session = mabarFindSession($pdo, $sessionKey);
    if (!$session) {
        jsonError('Sesi tidak ditemukan.', 404);
    }

    if ((int) $session['host_user_id'] !== (int) $user['id']) {
        jsonError('Hanya Host sesi yang dapat mengubah pengaturan.', 403);
    }

    $title       = trim((string) ($input['title'] ?? $session['title']));
    $description = trim((string) ($input['description'] ?? ''));
    $joinRule    = trim((string) ($input['join_rule'] ?? $session['join_rule']));
    $startTime   = trim((string) ($input['start_time'] ?? ''));
    $endTime     = trim((string) ($input['end_time'] ?? ''));

    if ($title === '' || mb_strlen($title) < 3) {
        jsonError('Nama sesi minimal 3 karakter.', 422);
    }
    validateMaxLength($title, 50, 'Nama sesi');
    validateMaxLength($description, 120, 'Deskripsi sesi');
    validateMaxLength($startTime, 10, 'Jam mulai');
    validateMaxLength($endTime, 10, 'Jam selesai');

    if (!in_array($joinRule, ['Langsung Gabung', 'Otomatis', 'Ask For Join'], true)) {
        $joinRule = 'Ask For Join';
    }

    $filledSlot = (int) $session['filled_slot'];
    $maxCap     = max(mabarGameCapacity((string) $session['game'], (string) $session['category']), 22);
    $maxSlot    = isset($input['max_slot']) && is_numeric($input['max_slot'])
        ? (int) $input['max_slot']
        : (int) $session['max_slot'];
    $maxSlot = max(2, min($maxSlot, $maxCap));

    if ($maxSlot < $filledSlot) {
        jsonError("Jumlah slot tidak boleh lebih kecil dari peserta yang sudah bergabung ({$filledSlot} pemain).", 422);
    }

    $rulesRaw = $input['rules'] ?? [];
    if (is_string($rulesRaw)) {
        validateMaxLength($rulesRaw, 500, 'Aturan sesi');
        $rulesRaw = preg_split('/\r\n|\r|\n/', $rulesRaw) ?: [];
    }
    $rules = [];
    if (is_array($rulesRaw)) {
        $totalRuleLen = 0;
        foreach ($rulesRaw as $r) {
            $clean = trim((string) $r);
            if ($clean !== '') {
                validateMaxLength($clean, 120, 'Tiap baris aturan sesi');
                $totalRuleLen += mb_strlen($clean);
                if ($totalRuleLen > 500) {
                    jsonError('Total panjang aturan sesi maksimal 500 karakter.', 422);
                }
                $rules[] = $clean;
            }
        }
    }

    $specsRaw = $input['specs'] ?? [];
    $specs    = [];
    if (is_array($specsRaw)) {
        foreach ($specsRaw as $k => $v) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $k);
            if ($cleanKey !== '') {
                $valStr = trim((string) $v);
                validateMaxLength($valStr, 255, 'Parameter khusus sesi');
                $specs[$cleanKey] = $valStr;
            }
        }
    }

    if ($startTime !== '') {
        $scheduleLabel = $endTime !== '' ? "Hari ini, {$startTime} - {$endTime} WIB" : "Hari ini, {$startTime} WIB";
    } else {
        $scheduleLabel = 'Jadwal fleksibel';
    }

    $stmt = $pdo->prepare('
        UPDATE mabar_sessions
        SET title = ?, description = ?, join_rule = ?, start_time = ?, end_time = ?,
            schedule_label = ?, max_slot = ?, rules_json = ?, specs_json = ?
        WHERE id = ?
    ');
    $stmt->execute([
        $title,
        $description,
        $joinRule,
        mb_substr($startTime, 0, 10),
        mb_substr($endTime, 0, 10),
        $scheduleLabel,
        $maxSlot,
        json_encode($rules, JSON_UNESCAPED_UNICODE),
        json_encode($specs, JSON_UNESCAPED_UNICODE),
        (int) $session['id'],
    ]);

    mabarSyncSessionStatus($pdo, (int) $session['id']);
    $updated = mabarFindSession($pdo, (string) $session['id']);

    jsonSuccess('Perubahan sesi berhasil disimpan!', [
        'session' => $updated ? mabarFormatSessionCard($updated) : null,
    ]);
} catch (PDOException $e) {
    jsonError('Gagal menyimpan pengaturan sesi.', 500);
}
