<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use MabarLokal\Core\ServiceException;

final class EsportsRosterRule implements RosterRuleInterface
{
    public function category(): string { return 'esports'; }

    private array $sizes = [
        'valorant' => 5, 'mobile legends' => 5, 'honor of kings' => 5, 'dota 2' => 5,
        'counter-strike 2' => 5, 'cs2' => 5, 'league of legends' => 5,
        'pubg mobile' => 4, 'pubg pc' => 4, 'free fire' => 4, 'apex legends' => 3,
    ];

    public function expectedPlayers(string $game): int
    {
        return $this->lookup($game, 5);
    }

    public function validate(string $game, array $roster): array
    {
        $roster = $this->clean($roster);
        $required = $this->expectedPlayers($game);
        if (count($roster) < $required) {
            throw new ServiceException("Turnamen {$game} membutuhkan {$required} pemain roster.", 422);
        }
        return array_slice($roster, 0, $required);
    }

    private function lookup(string $game, int $fallback): int
    {
        $key = strtolower(trim($game));
        foreach ($this->sizes as $name => $size) {
            if ($key === $name || ($key !== '' && str_contains($key, $name))) return $size;
        }
        return $fallback;
    }

    private function clean(array $roster): array
    {
        return array_values(array_filter(array_map(static fn ($name): string => trim((string) $name), $roster)));
    }
}

