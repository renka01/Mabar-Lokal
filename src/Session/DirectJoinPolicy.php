<?php

declare(strict_types=1);

namespace MabarLokal\Session;

use MabarLokal\Notification\ActivityNotification;
use MabarLokal\Notification\NotificationItem;

/**
 * Aturan gabung langsung tanpa persetujuan Host (Langsung Gabung / Otomatis).
 */
class DirectJoinPolicy implements JoinPolicyInterface
{
    public function supports(string $joinRule): bool
    {
        return in_array(trim($joinRule), ['Langsung Gabung', 'Otomatis'], true);
    }

    public function getParticipantRole(): string
    {
        return 'member';
    }

    public function isPending(): bool
    {
        return false;
    }

    public function buildHostNotification(MabarSession $session, string $joinerName): NotificationItem
    {
        return new ActivityNotification(
            $session->getHostUserId(),
            'mabar',
            'Pemain Baru Bergabung ke Sesi',
            sprintf('%s bergabung ke sesi %s (%s).', $joinerName, $session->getTitle(), $session->getGame()),
            'Buka Lobby',
            'pages/sesi/index.php?id=' . urlencode($session->getSlug())
        );
    }

    public function getSuccessMessage(): string
    {
        return 'Berhasil bergabung ke lobby sesi!';
    }
}
