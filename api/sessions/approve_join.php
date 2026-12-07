<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/mabar_helpers.php';

requirePostMethod();
$user  = requireAuth();
$input = getJsonInput();

$sessionKey   = trim((string) ($input['session_id'] ?? $input['slug'] ?? ''));
$targetUserId = isset($input['target_user_id']) && is_numeric($input['target_user_id']) ? (int) $input['target_user_id'] : 0;
$isAccepted   = filter_var($input['accept'] ?? false, FILTER_VALIDATE_BOOLEAN);

if ($sessionKey === '' || $targetUserId <= 0) {
    jsonError('Parameter sesi atau pemain target tidak valid.', 422);
}

try {
    $pdo     = getDB();
    $session = mabarFindSession($pdo, $sessionKey);
    if (!$session) {
        jsonError('Sesi tidak ditemukan.', 404);
    }

    if ((int) $session['host_user_id'] !== (int) $user['id']) {
        jsonError('Hanya Host sesi yang dapat memproses permintaan bergabung.', 403);
    }

    $sessionId = (int) $session['id'];

    $reqStmt = $pdo->prepare("
        SELECT mp.id, u.name
        FROM mabar_participants mp
        JOIN users u ON u.id = mp.user_id
        WHERE mp.session_id = ? AND mp.user_id = ? AND mp.role = 'pending'
        LIMIT 1
    ");
    $reqStmt->execute([$sessionId, $targetUserId]);
    $pending = $reqStmt->fetch();

    if (!$pending) {
        jsonError('Permintaan bergabung pemain tidak ditemukan.', 404);
    }

    if ($isAccepted) {
        if ((int) $session['filled_slot'] >= (int) $session['max_slot']) {
            jsonError('Slot sesi sudah penuh. Tidak dapat menerima pemain baru.', 409);
        }

        $pdo->prepare("UPDATE mabar_participants SET role = 'member' WHERE id = ?")
            ->execute([(int) $pending['id']]);

        mabarSyncSessionStatus($pdo, $sessionId);

        mabarCreateNotification(
            $pdo,
            $targetUserId,
            'mabar',
            'Permintaan Gabung Disetujui!',
            sprintf('Host menyetujui Anda masuk ke sesi %s (%s).', $session['title'], $session['game']),
            'Masuk Lobby',
            'pages/sesi/index.php?id=' . urlencode((string) $session['slug'])
        );

        jsonSuccess(sprintf('%s resmi diterima ke dalam lobby sesi!', $pending['name']), [
            'accepted'       => true,
            'target_user_id' => $targetUserId,
        ]);
    }

    $pdo->prepare("DELETE FROM mabar_participants WHERE id = ? AND role = 'pending'")
        ->execute([(int) $pending['id']]);

    mabarCreateNotification(
        $pdo,
        $targetUserId,
        'mabar',
        'Permintaan Gabung Ditolak',
        sprintf('Maaf, permintaan bergabung Anda ke sesi %s belum dapat disetujui Host.', $session['title']),
        'Cari Sesi Lain',
        'index.php'
    );

    jsonSuccess(sprintf('Permintaan bergabung dari %s telah ditolak.', $pending['name']), [
        'accepted'       => false,
        'target_user_id' => $targetUserId,
    ]);
} catch (PDOException $e) {
    jsonError('Gagal memproses konfirmasi permintaan gabung.', 500);
}
