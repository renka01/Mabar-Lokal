<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

/** Bentuk umum turnamen; aturan format khusus diberikan oleh subclass. */
abstract class TournamentEvent extends CompetitionEvent
{
    public function canRegister(): bool
    {
        return $this->getStatus() === 'upcoming';
    }
}
