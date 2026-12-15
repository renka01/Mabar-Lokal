<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

final class EsportsTournamentEvent extends TournamentEvent
{
    public function getDefaultFormatLabel(): string { return 'Single Elimination (BO3)'; }
    public function getRosterCategory(): string { return 'esports'; }
}
