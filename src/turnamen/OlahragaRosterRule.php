<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use MabarLokal\Core\ServiceException;

final class OlahragaRosterRule implements RosterRuleInterface
{
    public function category(): string { return 'olahraga'; }

    private array $sizes = [
        'futsal' => 5, 'mini soccer' => 7, 'sepak bola' => 11, 'basket' => 5,
        'basket ball' => 5, 'voli' => 6, 'bulu tangkis' => 2, 'badminton' => 2,
        'padel' => 2, 'tenis lapangan' => 2, 'tenis meja' => 2, 'tenis' => 2,
        'billiard' => 2, 'biliar' => 2, 'running' => 1, 'lari' => 1,
    ];

    public function expectedPlayers(string $game): int
    {
        $key = strtolower(trim($game));
        foreach ($this->sizes as $name => $size) {
            if ($key === $name || ($key !== '' && str_contains($key, $name))) return $size;
        }
        return 5;
    }

    public function validate(string $game, array $roster): array
    {
        $roster = array_values(array_filter(array_map(static fn ($name): string => trim((string) $name), $roster)));
        $required = $this->expectedPlayers($game);
        if (count($roster) < $required) {
            throw new ServiceException("Turnamen {$game} membutuhkan {$required} pemain roster.", 422);
        }
        return array_slice($roster, 0, $required);
    }
}

