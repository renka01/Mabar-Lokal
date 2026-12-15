<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/turnamen_helpers.php';

requirePostMethod();
$user  = requireAuth();
$input = !empty($_POST) ? $_POST : getJsonInput();

$trnKey = trim((string) ($input['tournament_id'] ?? $input['slug'] ?? ''));
if ($trnKey === '') {
    jsonError('ID turnamen tidak valid.', 422);
}

try {
    $pdo = getDB();
    $trn = turnamenFindByKey($pdo, $trnKey);
    if (!$trn) {
        jsonError('Turnamen tidak ditemukan.', 404);
    }

    if ($trn['creator_user_id'] === null || (int) $trn['creator_user_id'] !== (int) $user['id']) {
        jsonError('Hanya penyelenggara (Host) yang dapat mengubah pengaturan turnamen.', 403);
    }

    if (array_key_exists('bracket', $input) && !isset($input['title']) && !isset($_FILES['poster'])) {
        $decodedBracket = is_string($input['bracket'])
            ? json_decode($input['bracket'], true)
            : $input['bracket'];
        if (!is_array($decodedBracket)) {
            jsonError('Format data bagan turnamen tidak valid.', 422);
        }
        $sanitizedBracket = turnamenSanitizeBracket($decodedBracket, (string) $trn['format']);
        $nextMaxTeams     = (int) ($sanitizedBracket['teamCount'] ?? $trn['max_teams']);
        if (!in_array($nextMaxTeams, [4, 8, 16], true)) {
            $nextMaxTeams = (int) $trn['max_teams'];
        } else {
            $sanitizedBracket['teamCount'] = $nextMaxTeams;
        }

        $regStmt = $pdo->prepare("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id = ? AND status IN ('verified', 'pending')");
        $regStmt->execute([(int) $trn['db_id']]);
        $registeredCount = (int) $regStmt->fetchColumn();
        if ($nextMaxTeams < $registeredCount) {
            jsonError(sprintf('Kapasitas bagan (%d tim) tidak boleh lebih kecil dari tim yang sudah mendaftar (%d tim).', $nextMaxTeams, $registeredCount), 422);
        }

        $bracketJson = json_encode($sanitizedBracket, JSON_UNESCAPED_UNICODE);
        $pdo->prepare('UPDATE tournaments SET bracket_json = ?, max_teams = ? WHERE id = ?')
            ->execute([$bracketJson, $nextMaxTeams, (int) $trn['db_id']]);

        $updatedTrn = turnamenFindByKey($pdo, $trn['slug']);

        jsonSuccess('Perubahan bagan & kapasitas turnamen berhasil disimpan!', [
            'slug'      => $trn['slug'],
            'max_teams' => $updatedTrn ? (int) $updatedTrn['max_teams'] : $nextMaxTeams,
            'tim'       => $updatedTrn ? (string) $updatedTrn['tim'] : "{$registeredCount} / {$nextMaxTeams} Tim",
        ]);
    }

    if (isset($_FILES['poster']) && is_array($_FILES['poster']) && !isset($input['title'])) {
        $upload = turnamenSaveUploadedPoster($_FILES['poster'], (int) $user['id'], (string) $trn['poster_path']);
        if (!$upload['ok']) {
            jsonError($upload['error'] ?? 'Gagal mengunggah poster.', 422);
        }
        $newPath = (string) ($upload['path'] ?? '');
        $pdo->prepare('UPDATE tournaments SET poster_path = ? WHERE id = ?')
            ->execute([$newPath !== '' ? $newPath : null, (int) $trn['db_id']]);

        jsonSuccess('Poster turnamen berhasil diperbarui!', [
            'poster_path' => $newPath,
            'slug'        => $trn['slug'],
        ]);
    }

    $title       = trim((string) ($input['title'] ?? $trn['judul']));
    $schedule    = trim((string) ($input['schedule_text'] ?? $trn['tanggal']));
    $city        = trim((string) ($input['city'] ?? $trn['kota']));
    $location    = trim((string) ($input['location'] ?? $trn['lokasi']));
    $prize       = trim((string) ($input['prize_pool'] ?? $trn['prize']));
    $feeLabel    = trim((string) ($input['fee_label'] ?? $trn['biaya'] ?? 'Gratis'));
    $prizeJ1     = trim((string) ($input['prize_j1'] ?? ($trn['distribusi']['Juara 1'] ?? '60% Total Hadiah + Trophy')));
    $prizeJ2     = trim((string) ($input['prize_j2'] ?? ($trn['distribusi']['Juara 2'] ?? '30% Total Hadiah + Medali')));
    $prizeJ3     = trim((string) ($input['prize_j3'] ?? ($trn['distribusi']['Juara 3'] ?? '10% Total Hadiah')));
    $formatLabel = trim((string) ($input['format_label'] ?? $trn['format']));
    $description = trim((string) ($input['description'] ?? $trn['deskripsi']));

    if ($title === '' || mb_strlen($title) < 3) {
        jsonError('Nama turnamen minimal 3 karakter.', 422);
    }
    validateMaxLength($title, 50, 'Nama turnamen');
    validateMaxLength($schedule, 60, 'Tanggal pelaksanaan');
    validateMaxLength($city, 60, 'Kota');
    validateMaxLength($location, 60, 'Lokasi venue / server');
    validateMaxLength($prize, 30, 'Total hadiah (Prize Pool)');
    validateMaxLength($feeLabel, 30, 'Biaya registrasi');
    validateMaxLength($prizeJ1, 60, 'Hadiah Juara 1');
    validateMaxLength($prizeJ2, 60, 'Hadiah Juara 2');
    validateMaxLength($formatLabel, 120, 'Format pertandingan');
    validateMaxLength($description, 500, 'Deskripsi turnamen');

    $distribusi = json_encode([
        'Juara 1' => $prizeJ1 !== '' ? $prizeJ1 : '60% Total Hadiah + Trophy',
        'Juara 2' => $prizeJ2 !== '' ? $prizeJ2 : '30% Total Hadiah + Medali',
        'Juara 3' => $prizeJ3 !== '' ? $prizeJ3 : '10% Total Hadiah',
    ], JSON_UNESCAPED_UNICODE);

    $posterPath = (string) $trn['poster_path'];
    if (isset($_FILES['poster']) && is_array($_FILES['poster'])) {
        $upload = turnamenSaveUploadedPoster($_FILES['poster'], (int) $user['id'], $posterPath);
        if (!$upload['ok']) {
            jsonError($upload['error'] ?? 'Gagal mengunggah poster.', 422);
        }
        $posterPath = (string) ($upload['path'] ?? $posterPath);
    }

    $stmt = $pdo->prepare('
        UPDATE tournaments
        SET title = ?, schedule_text = ?, city = ?, location = ?, prize_pool = ?, fee_label = ?,
            format_label = ?, description = ?, prize_distribution_json = ?, poster_path = ?
        WHERE id = ?
    ');
    $stmt->execute([
        $title,
        $schedule,
        $city,
        $location,
        $prize,
        $feeLabel !== '' ? $feeLabel : 'Gratis',
        $formatLabel,
        $description,
        $distribusi,
        $posterPath !== '' ? $posterPath : null,
        (int) $trn['db_id'],
    ]);

    jsonSuccess('Perubahan informasi turnamen berhasil disimpan!', [
        'slug'        => $trn['slug'],
        'poster_path' => $posterPath,
    ]);
} catch (PDOException $e) {
    jsonError('Gagal menyimpan perubahan turnamen.', 500);
}
