<?php

declare(strict_types=1);

namespace MabarLokal\Session;

/**
 * Subclass sesi khusus game Esports.
 */
class EsportsSession extends MabarSession
{
    public function getCategory(): string
    {
        return 'esports';
    }

    public function getSlugPrefix(): string
    {
        return 'es-';
    }

    public function resolveDefaultMode(string $game): string
    {
        return 'Ranked';
    }

    public function getHostRankLabel(): string
    {
        return 'Host Sesi';
    }

    public function getMemberRankLabel(): string
    {
        return 'Pemain';
    }

    public function resolveLocation(string $rawCity): array
    {
        $city = trim($rawCity);
        if ($city === '' || str_contains(strtolower($city), 'bebas')) {
            $city = 'Online';
        }

        $placeLabel = strtolower($city) === 'online' ? 'Online (Server Indo)' : "Online / {$city}";

        return [
            'city'        => $city,
            'place_label' => $placeLabel,
        ];
    }

    public function getGameCapacity(string $game): int
    {
        $map = [
            'mobile legends'    => 5,
            'honor of kings'    => 5,
            'valorant'          => 5,
            'pubg mobile'       => 4,
            'pubg pc'           => 4,
            'free fire'         => 4,
            'dota 2'            => 5,
            'counter-strike 2'  => 5,
            'cs2'               => 5,
            'league of legends' => 5,
            'apex legends'      => 3,
        ];

        $key = strtolower(trim($game));
        if (isset($map[$key])) {
            return $map[$key];
        }
        foreach ($map as $k => $cap) {
            if ($key !== '' && str_contains($key, $k)) {
                return $cap;
            }
        }

        return 5;
    }

    public function getGameIcon(string $game): string
    {
        $map = [
            'mobile legends'    => 'asset/icon/ml-logo.jpeg',
            'valorant'          => 'asset/icon/Valoran1.svg',
            'pubg mobile'       => 'asset/icon/pubgm-logo.jpeg',
            'pubg pc'           => 'asset/icon/pubg-pc-logo.jpeg',
            'dota 2'            => 'asset/icon/dota2-logo.jpeg',
            'counter-strike 2'  => 'asset/icon/cs2-logo.jpeg',
            'cs2'               => 'asset/icon/cs2-logo.jpeg',
            'league of legends' => 'asset/icon/lol-logo.jpeg',
            'honor of kings'    => 'asset/icon/hok-logo.png',
        ];

        $key = strtolower(trim($game));
        if (isset($map[$key])) {
            return $map[$key];
        }
        foreach ($map as $k => $icon) {
            if ($key !== '' && str_contains($key, $k)) {
                return $icon;
            }
        }

        return 'asset/icon/Valoran1.svg';
    }
}
