<?php

declare(strict_types=1);

namespace MabarLokal\Session;

use MabarLokal\Notification\ActivityNotification;
use MabarLokal\Notification\NotificationItem;

/**
 * Aturan gabung yang membutuhkan persetujuan Host (Ask For Join).
 */
class ApprovalJoinPolicy implements JoinPolicyInterface
{
    public function supports(string $joinRule): bool
    {
        return trim($joinRule) === 'Ask For Join' || trim($joinRule) === '';
    }

    public function getParticipantRole(): string
    {
        return 'pending';
    }

    public function isPending(): bool
    {
        return true;
    }

    public function buildHostNotification(MabarSession $session, string $joinerName): NotificationItem
    {
        return new ActivityNotification(
            $session->getHostUserId(),
            'mabar',
            'Permintaan Gabung Sesi Baru',
            sprintf('%s meminta izin bergabung ke sesi %s (%s).', $joinerName, $session->getTitle(), $session->getGame()),
            'Tinjau Permintaan',
            'pages/sesi/index.php?id=' . urlencode($session->getSlug())
        );
    }

    public function getSuccessMessage(): string
    {
        return 'Permintaan bergabung dikirim! Menunggu persetujuan Host sesi.';
    }
}
