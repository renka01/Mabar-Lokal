<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/turnamen_helpers.php';

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$trnKey     = trim((string) ($input['tournament_id'] ?? $input['slug'] ?? ''));
$teamId     = isset($input['team_id']) && is_numeric($input['team_id']) ? (int) $input['team_id'] : 0;
$isAccepted = filter_var($input['accept'] ?? false, FILTER_VALIDATE_BOOLEAN);

if ($trnKey === '' || $teamId <= 0) {
    jsonError('Parameter turnamen atau tim tidak valid.', 422);
}

try {
    $pdo = getDB();
    $trn = turnamenFindByKey($pdo, $trnKey);
    if (!$trn) {
        jsonError('Turnamen tidak ditemukan.', 404);
    }

    if ($trn['creator_user_id'] === null || (int) $trn['creator_user_id'] !== (int) $user['id']) {
        jsonError('Hanya penyelenggara (Host) yang dapat memverifikasi peserta.', 403);
    }

    $teamStmt = $pdo->prepare('SELECT id, user_id, team_name, status FROM tournament_teams WHERE id = ? AND tournament_id = ? LIMIT 1');
    $teamStmt->execute([$teamId, (int) $trn['db_id']]);
    $team = $teamStmt->fetch();
    if (!$team) {
        jsonError('Data tim pendaftar tidak ditemukan.', 404);
    }

    if ($isAccepted && $team['status'] !== 'verified') {
        $verCountStmt = $pdo->prepare("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id = ? AND status = 'verified'");
        $verCountStmt->execute([(int) $trn['db_id']]);
        if ((int) $verCountStmt->fetchColumn() >= (int) $trn['max_teams']) {
            jsonError('Kuota tim terverifikasi pada turnamen ini sudah penuh.', 409);
        }
    }

    $newStatus = $isAccepted ? 'verified' : 'rejected';
    $pdo->prepare('UPDATE tournament_teams SET status = ? WHERE id = ?')
        ->execute([$newStatus, $teamId]);

    if ($isAccepted && is_array($trn['bracket']) && !empty($trn['bracket']['rounds'][0])) {
        $bracket = $trn['bracket'];
        $placed  = false;
        foreach ($bracket['rounds'][0] as &$m) {
            if (isset($m['team1']) && str_starts_with((string) $m['team1'], 'Slot Tim #')) {
                $m['team1'] = (string) $team['team_name'];
                $placed = true;
                break;
            }
            if (isset($m['team2']) && str_starts_with((string) $m['team2'], 'Slot Tim #')) {
                $m['team2'] = (string) $team['team_name'];
                $placed = true;
                break;
            }
        }
        unset($m);
        if ($placed) {
            $pdo->prepare('UPDATE tournaments SET bracket_json = ? WHERE id = ?')
                ->execute([json_encode($bracket, JSON_UNESCAPED_UNICODE), (int) $trn['db_id']]);
        }
    }

    if (!empty($team['user_id'])) {
        mabarCreateNotification(
            $pdo,
            (int) $team['user_id'],
            'turnamen',
            $isAccepted ? 'Tim Kamu Resmi Terverifikasi!' : 'Pendaftaran Tim Ditolak',
            $isAccepted
                ? sprintf('Tim "%s" telah diverifikasi untuk bertanding di %s.', $team['team_name'], $trn['judul'])
                : sprintf('Maaf, pendaftaran tim "%s" di %s belum dapat disetujui panitia.', $team['team_name'], $trn['judul']),
            'Lihat Turnamen',
            'pages/turnamen/detail.php?id=' . urlencode($trn['slug'])
        );
    }

    jsonSuccess(
        $isAccepted
            ? "Tim \"{$team['team_name']}\" berhasil diverifikasi!"
            : "Pendaftaran tim \"{$team['team_name']}\" telah ditolak.",
        [
            'team_id' => $teamId,
            'status'  => $newStatus,
        ]
    );
} catch (PDOException $e) {
    jsonError('Gagal memperbarui status verifikasi tim.', 500);
}
