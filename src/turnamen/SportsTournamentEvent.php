<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

final class SportsTournamentEvent extends TournamentEvent
{
    public function getDefaultFormatLabel(): string { return 'Grup & Gugur'; }
    public function getRosterCategory(): string { return 'olahraga'; }
}
