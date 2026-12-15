<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

interface RosterRuleInterface
{
    public function category(): string;

    public function expectedPlayers(string $game): int;

    /** @param list<string> $roster @return list<string> */
    public function validate(string $game, array $roster): array;
}
