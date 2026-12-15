<?php

declare(strict_types=1);

namespace MabarLokal\Session;

use MabarLokal\Notification\NotificationItem;

/**
 * Kontrak kebijakan bergabung ke sesi mabar (Interface, DIP & OCP).
 */
interface JoinPolicyInterface
{
    public function supports(string $joinRule): bool;

    public function getParticipantRole(): string;

    public function isPending(): bool;

    public function buildHostNotification(MabarSession $session, string $joinerName): NotificationItem;

    public function getSuccessMessage(): string;
}
