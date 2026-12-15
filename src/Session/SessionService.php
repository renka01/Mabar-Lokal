<?php

declare(strict_types=1);

namespace MabarLokal\Session;

use MabarLokal\Core\ServiceException;
use MabarLokal\Notification\ActivityNotification;
use MabarLokal\Notification\NotificationDispatcherInterface;
use Throwable;

/**
 * Service logika transaksi sesi mabar (SRP, DIP, dan OCP).
 */
class SessionService
{
    private SessionRepository $repository;
    private NotificationDispatcherInterface $notificationDispatcher;
    private JoinPolicyInterface $defaultJoinPolicy;
    /** @var JoinPolicyInterface[] */
    private array $joinPolicies;

    public function __construct(
        SessionRepository $repository,
        NotificationDispatcherInterface $notificationDispatcher,
        JoinPolicyInterface $defaultJoinPolicy,
        JoinPolicyInterface ...$extraPolicies
    ) {
        $this->repository             = $repository;
        $this->notificationDispatcher = $notificationDispatcher;
        $this->defaultJoinPolicy      = $defaultJoinPolicy;
        $this->joinPolicies           = array_merge([$defaultJoinPolicy], $extraPolicies);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listSessions(array $filters, ?int $currentUserId): array
    {
        $this->repository->cleanupExpired();

        $category      = strtolower(trim((string) ($filters['category'] ?? '')));
        $game          = strtolower(trim((string) ($filters['game'] ?? '')));
        $city          = strtolower(trim((string) ($filters['city'] ?? '')));
        $query         = strtolower(trim((string) ($filters['q'] ?? '')));
        $availableOnly = !empty($filters['available_only']) && $filters['available_only'] !== '0';
        $limit         = max(1, min(50, (int) ($filters['limit'] ?? 12)));
        $offset        = max(0, (int) ($filters['offset'] ?? 0));

        $result = $this->repository->listFiltered(
            $category,
            $game,
            $city,
            $query,
            $availableOnly,
            $limit,
            $offset,
            $currentUserId
        );

        $sessions = [];
        $featured = null;
        $myRoles  = $result['my_roles'];

        foreach ($result['items'] as $item) {
            $card            = $item->toCardArray();
            $card['my_role'] = $myRoles[$item->getId()] ?? null;
            if ($featured === null && $card['is_featured']) {
                $featured = $card;
            }
            $sessions[] = $card;
        }

        if ($featured === null && count($sessions) >= 2) {
            $featured = $sessions[0];
        }

        $total        = $result['total'];
        $gridSessions = $sessions;
        if ($featured !== null && $total >= 2 && $offset === 0) {
            $gridSessions = array_values(array_filter(
                $sessions,
                static fn (array $s): bool => $s['id'] !== $featured['id']
            ));
        }

        return [
            'total'    => $total,
            'has_more' => ($offset + count($result['items'])) < $total,
            'featured' => ($total >= 2) ? $featured : null,
            'sessions' => $gridSessions,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{id:int, slug:string, redirect:string}
     */
    public function createSession(int $userId, string $userName, array $input): array
    {
        $title       = trim((string) ($input['title'] ?? ''));
        $game        = trim((string) ($input['game'] ?? ''));
        $city        = trim((string) ($input['city'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $category    = strtolower(trim((string) ($input['category'] ?? 'esports')));

        if ($title === '' || mb_strlen($title) < 3) {
            throw new ServiceException('Nama sesi minimal 3 karakter.', 422);
        }
        $this->assertMaxLength($title, 50, 'Nama sesi');

        if ($game === '') {
            throw new ServiceException('Harap pilih game atau cabang olahraga.', 422);
        }
        $this->assertMaxLength($game, 80, 'Nama game / olahraga');
        $this->assertMaxLength($city, 60, 'Kota');
        $this->assertMaxLength($description, 120, 'Deskripsi sesi');

        $requestedSlot = isset($input['max_slot']) ? (int) $input['max_slot'] : null;
        $draft         = MabarSession::createDraft(
            $category,
            $userId,
            $userName,
            $game,
            $title,
            $description,
            $city,
            $requestedSlot
        );

        $this->repository->cleanupExpired();

        $existingHostTitle = $this->repository->findActiveHostedSessionTitle($userId);
        if ($existingHostTitle !== null) {
            throw new ServiceException(
                sprintf('Anda sudah memiliki sesi aktif "%s". Selesaikan atau batalkan sesi tersebut sebelum membuat sesi baru.', $existingHostTitle),
                409
            );
        }

        $activeJoinedTitle = $this->repository->findActiveJoinedSessionTitle($userId);
        if ($activeJoinedTitle !== null) {
            throw new ServiceException(
                sprintf('Anda sedang tergabung di sesi "%s". Keluar dari sesi tersebut terlebih dahulu sebelum membuat sesi baru.', $activeJoinedTitle),
                409
            );
        }

        try {
            $this->repository->beginTransaction();
            $sessionId = $this->repository->createWithHost($draft);
            $this->repository->commit();

            return [
                'id'       => $sessionId,
                'slug'     => $draft->getSlug(),
                'redirect' => 'pages/sesi/index.php?id=' . urlencode($draft->getSlug()),
            ];
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }
    }

    /**
     * @return array{message:string, data:array<string, mixed>}
     */
    public function joinSession(int $userId, string $userName, string $sessionKey): array
    {
        $session = $this->requireSession($sessionKey, 'ID sesi tidak valid.', 'Sesi mabar tidak ditemukan.');
        if (!$session->canAcceptNewJoiner()) {
            throw new ServiceException('Sesi ini sudah tidak menerima peserta baru.', 409);
        }

        $sessionId    = $session->getId();
        $existingRole = $this->repository->findParticipantRole($sessionId, $userId);

        if ($existingRole !== null) {
            $isPending = $existingRole === 'pending';

            return [
                'message' => $isPending
                    ? 'Permintaan bergabung Anda masih menunggu persetujuan Host.'
                    : 'Anda sudah berada di dalam lobby sesi ini.',
                'data' => [
                    'already_joined' => !$isPending,
                    'pending'        => $isPending,
                    'role'           => $existingRole,
                    'slug'           => $session->getSlug(),
                    'redirect'       => 'pages/sesi/index.php?id=' . urlencode($session->getSlug()),
                ],
            ];
        }

        if (!$session->hasAvailableSlot()) {
            throw new ServiceException('Maaf, slot sesi ini sudah penuh.', 409);
        }

        $policy = $this->resolveJoinPolicy($session->getJoinRule());
        $this->repository->addParticipant(
            $sessionId,
            $userId,
            $policy->getParticipantRole(),
            $session->getMemberRankLabel()
        );

        if (!$policy->isPending()) {
            $this->repository->syncStatus($sessionId);
        }

        if ($session->getHostUserId() !== $userId) {
            $this->notificationDispatcher->dispatch($policy->buildHostNotification($session, $userName));
        }

        $filled = $session->getFilledSlot();

        return [
            'message' => $policy->getSuccessMessage(),
            'data'    => [
                'already_joined' => false,
                'pending'        => $policy->isPending(),
                'role'           => $policy->getParticipantRole(),
                'slug'           => $session->getSlug(),
                'filled_slot'    => $policy->isPending() ? $filled : ($filled + 1),
                'max_slot'       => $session->getMaxSlot(),
                'redirect'       => 'pages/sesi/index.php?id=' . urlencode($session->getSlug()),
            ],
        ];
    }

    /**
     * @return array{message:string, data:array<string, mixed>}
     */
    public function approveJoin(int $hostUserId, string $sessionKey, int $targetUserId, bool $isAccepted): array
    {
        if (trim($sessionKey) === '' || $targetUserId <= 0) {
            throw new ServiceException('Parameter sesi atau pemain target tidak valid.', 422);
        }

        $session = $this->requireSession($sessionKey, 'Parameter sesi atau pemain target tidak valid.', 'Sesi tidak ditemukan.');
        $session->assertHost($hostUserId, 'Hanya Host sesi yang dapat memproses permintaan bergabung.');

        $pending = $this->repository->findParticipantWithRole($session->getId(), $targetUserId, 'pending');
        if (!$pending) {
            throw new ServiceException('Permintaan bergabung pemain tidak ditemukan.', 404);
        }

        if ($isAccepted) {
            if (!$session->hasAvailableSlot()) {
                throw new ServiceException('Slot sesi sudah penuh. Tidak dapat menerima pemain baru.', 409);
            }

            $this->repository->promotePendingToMember($pending['id']);
            $this->repository->syncStatus($session->getId());

            $this->notificationDispatcher->dispatch(new ActivityNotification(
                $targetUserId,
                'mabar',
                'Permintaan Gabung Disetujui!',
                sprintf('Host menyetujui Anda masuk ke sesi %s (%s).', $session->getTitle(), $session->getGame()),
                'Masuk Lobby',
                'pages/sesi/index.php?id=' . urlencode($session->getSlug())
            ));

            return [
                'message' => sprintf('%s resmi diterima ke dalam lobby sesi!', $pending['name']),
                'data'    => [
                    'accepted'       => true,
                    'target_user_id' => $targetUserId,
                ],
            ];
        }

        $this->repository->deletePendingParticipant($pending['id']);

        $this->notificationDispatcher->dispatch(new ActivityNotification(
            $targetUserId,
            'mabar',
            'Permintaan Gabung Ditolak',
            sprintf('Maaf, permintaan bergabung Anda ke sesi %s belum dapat disetujui Host.', $session->getTitle()),
            'Cari Sesi Lain',
            'index.php'
        ));

        return [
            'message' => sprintf('Permintaan bergabung dari %s telah ditolak.', $pending['name']),
            'data'    => [
                'accepted'       => false,
                'target_user_id' => $targetUserId,
            ],
        ];
    }

    public function kickParticipant(int $hostUserId, string $sessionKey, int $targetUserId): void
    {
        if (trim($sessionKey) === '' || $targetUserId <= 0) {
            throw new ServiceException('Parameter sesi atau pemain target tidak valid.', 422);
        }

        $session = $this->requireSession($sessionKey, 'Parameter sesi atau pemain target tidak valid.', 'Sesi tidak ditemukan.');
        $session->assertHost($hostUserId, 'Hanya Host sesi yang dapat mengeluarkan pemain.');

        if ($targetUserId === $hostUserId) {
            throw new ServiceException('Anda tidak dapat mengeluarkan diri sendiri sebagai Host.', 422);
        }

        $deleted = $this->repository->removeParticipant($session->getId(), $targetUserId);
        if ($deleted === 0) {
            throw new ServiceException('Pemain target tidak ditemukan di sesi ini.', 404);
        }

        $this->repository->syncStatus($session->getId());

        $this->notificationDispatcher->dispatch(new ActivityNotification(
            $targetUserId,
            'mabar',
            'Dikeluarkan dari Sesi Mabar',
            sprintf('Anda telah dikeluarkan oleh Host dari sesi %s (%s).', $session->getTitle(), $session->getGame()),
            'Cari Sesi Lain',
            'index.php'
        ));
    }

    public function leaveSession(int $userId, string $sessionKey): string
    {
        $session = $this->requireSession($sessionKey, 'ID sesi tidak valid.', 'Sesi tidak ditemukan.');

        if ($session->getHostUserId() === $userId) {
            throw new ServiceException('Host tidak dapat langsung keluar. Alihkan Host ke pemain lain atau batalkan/hapus sesi.', 409);
        }

        $this->repository->removeParticipant($session->getId(), $userId);
        $this->repository->syncStatus($session->getId());

        return $session->getSlug();
    }

    /**
     * @return array{is_ready:bool, ready_count:int, total_players:int}
     */
    public function toggleReady(int $userId, string $sessionKey, bool $isReady): array
    {
        $session = $this->requireSession($sessionKey, 'ID sesi tidak valid.', 'Sesi tidak ditemukan.');
        $stats   = $this->repository->setReady($session->getId(), $userId, $isReady);

        if ($stats['updated'] === 0) {
            throw new ServiceException('Anda bukan anggota dari sesi ini.', 403);
        }

        return [
            'is_ready'      => $isReady,
            'ready_count'   => $stats['ready_count'],
            'total_players' => $stats['total_players'],
        ];
    }

    /**
     * @return array{new_host_user_id:int, new_host_name:string}
     */
    public function transferHost(int $hostUserId, string $hostName, string $sessionKey, int $targetUserId): array
    {
        if (trim($sessionKey) === '' || $targetUserId <= 0) {
            throw new ServiceException('Parameter sesi atau pemain target tidak valid.', 422);
        }

        $session = $this->requireSession($sessionKey, 'Parameter sesi atau pemain target tidak valid.', 'Sesi tidak ditemukan.');
        $session->assertHost($hostUserId, 'Hanya Host saat ini yang dapat mengalihkan kepemimpinan.');

        if ($targetUserId === $hostUserId) {
            throw new ServiceException('Anda sudah menjadi Host sesi ini.', 422);
        }

        $target = $this->repository->findParticipantWithRole($session->getId(), $targetUserId, 'member');
        if (!$target) {
            throw new ServiceException('Pemain target tidak ditemukan sebagai anggota sesi.', 404);
        }

        try {
            $this->repository->beginTransaction();
            $this->repository->transferHostOwnership($session->getId(), $hostUserId, $targetUserId);
            $this->repository->commit();
        } catch (Throwable $e) {
            $this->repository->rollBack();
            throw $e;
        }

        $this->notificationDispatcher->dispatch(new ActivityNotification(
            $targetUserId,
            'mabar',
            'Anda Menjadi Host Sesi Baru',
            sprintf('%s mengalihkan kepemimpinan Host sesi %s kepada Anda.', $hostName, $session->getTitle()),
            'Kelola Sesi',
            'pages/sesi/index.php?id=' . urlencode($session->getSlug())
        ));

        return [
            'new_host_user_id' => $targetUserId,
            'new_host_name'    => $target['name'],
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|null
     */
    public function updateSession(int $hostUserId, string $sessionKey, array $input): ?array
    {
        $session = $this->requireSession($sessionKey, 'ID sesi tidak valid.', 'Sesi tidak ditemukan.');
        $session->assertHost($hostUserId, 'Hanya Host sesi yang dapat mengubah pengaturan.');

        $title       = trim((string) ($input['title'] ?? $session->getTitle()));
        $description = trim((string) ($input['description'] ?? ''));
        $joinRule    = trim((string) ($input['join_rule'] ?? $session->getJoinRule()));
        $startTime   = trim((string) ($input['start_time'] ?? ''));
        $endTime     = trim((string) ($input['end_time'] ?? ''));

        if ($title === '' || mb_strlen($title) < 3) {
            throw new ServiceException('Nama sesi minimal 3 karakter.', 422);
        }
        $this->assertMaxLength($title, 50, 'Nama sesi');
        $this->assertMaxLength($description, 120, 'Deskripsi sesi');
        $this->assertMaxLength($startTime, 10, 'Jam mulai');
        $this->assertMaxLength($endTime, 10, 'Jam selesai');

        if (!in_array($joinRule, ['Langsung Gabung', 'Otomatis', 'Ask For Join'], true)) {
            $joinRule = 'Ask For Join';
        }

        $filledSlot = $session->getFilledSlot();
        $maxCap     = max($session->getGameCapacity($session->getGame()), 22);
        $maxSlot    = isset($input['max_slot']) && is_numeric($input['max_slot'])
            ? (int) $input['max_slot']
            : $session->getMaxSlot();
        $maxSlot    = max(2, min($maxSlot, $maxCap));

        if ($maxSlot < $filledSlot) {
            throw new ServiceException("Jumlah slot tidak boleh lebih kecil dari peserta yang sudah bergabung ({$filledSlot} pemain).", 422);
        }

        $rulesRaw = $input['rules'] ?? [];
        if (is_string($rulesRaw)) {
            $this->assertMaxLength($rulesRaw, 500, 'Aturan sesi');
            $rulesRaw = preg_split('/\r\n|\r|\n/', $rulesRaw) ?: [];
        }
        $rules = [];
        if (is_array($rulesRaw)) {
            $totalRuleLen = 0;
            foreach ($rulesRaw as $r) {
                $clean = trim((string) $r);
                if ($clean !== '') {
                    $this->assertMaxLength($clean, 120, 'Tiap baris aturan sesi');
                    $totalRuleLen += mb_strlen($clean);
                    if ($totalRuleLen > 500) {
                        throw new ServiceException('Total panjang aturan sesi maksimal 500 karakter.', 422);
                    }
                    $rules[] = $clean;
                }
            }
        }

        $specsRaw = $input['specs'] ?? [];
        $specs    = [];
        if (is_array($specsRaw)) {
            foreach ($specsRaw as $k => $v) {
                $cleanKey = (string) preg_replace('/[^a-zA-Z0-9_]/', '', (string) $k);
                if ($cleanKey !== '') {
                    $valStr = trim((string) $v);
                    $this->assertMaxLength($valStr, 255, 'Parameter khusus sesi');
                    $specs[$cleanKey] = $valStr;
                }
            }
        }

        if ($startTime !== '') {
            $scheduleLabel = $endTime !== '' ? "Hari ini, {$startTime} - {$endTime} WIB" : "Hari ini, {$startTime} WIB";
        } else {
            $scheduleLabel = 'Jadwal fleksibel';
        }

        $this->repository->updateSettings(
            $session->getId(),
            $title,
            $description,
            $joinRule,
            $startTime,
            $endTime,
            $scheduleLabel,
            $maxSlot,
            $rules,
            $specs
        );

        $this->repository->syncStatus($session->getId());
        $updated = $this->repository->findByIdentifier((string) $session->getId());

        return $updated ? $updated->toCardArray() : null;
    }

    public function deleteSession(int $hostUserId, string $sessionKey): void
    {
        $session = $this->requireSession($sessionKey, 'ID sesi tidak valid.', 'Sesi tidak ditemukan.');
        $session->assertHost($hostUserId, 'Hanya Host sesi yang dapat menghapus atau membatalkan sesi.');

        $this->repository->deleteSession($session->getId());
    }

    private function resolveJoinPolicy(string $joinRule): JoinPolicyInterface
    {
        foreach ($this->joinPolicies as $policy) {
            if ($policy->supports($joinRule)) {
                return $policy;
            }
        }

        return $this->defaultJoinPolicy;
    }

    private function requireSession(string $sessionKey, string $invalidMsg, string $notFoundMsg): MabarSession
    {
        if (trim($sessionKey) === '') {
            throw new ServiceException($invalidMsg, 422);
        }

        $session = $this->repository->findByIdentifier($sessionKey);
        if (!$session) {
            throw new ServiceException($notFoundMsg, 404);
        }

        return $session;
    }

    private function assertMaxLength(string $value, int $max, string $label): void
    {
        if (mb_strlen($value) > $max) {
            throw new ServiceException("{$label} maksimal {$max} karakter.", 422);
        }
    }
}
