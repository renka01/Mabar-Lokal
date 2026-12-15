<?php

declare(strict_types=1);

namespace MabarLokal\Session;

use MabarLokal\Core\ServiceException;

/**
 * Subclass sesi khusus kegiatan Olahraga fisik.
 */
class OlahragaSession extends MabarSession
{
    public function getCategory(): string
    {
        return 'olahraga';
    }

    public function getSlugPrefix(): string
    {
        return 'ol-';
    }

    public function resolveDefaultMode(string $game): string
    {
        return in_array(strtolower($game), ['futsal', 'basket'], true) ? '5v5' : 'Fun Game';
    }

    public function getHostRankLabel(): string
    {
        return 'Host Lapangan';
    }

    public function getMemberRankLabel(): string
    {
        return 'Komunitas';
    }

    public function resolveLocation(string $rawCity): array
    {
        $city = trim($rawCity);
        if ($city === '' || str_contains(strtolower($city), 'online')) {
            throw new ServiceException('Untuk sesi olahraga, wajib memilih kota lapangan.', 422);
        }

        return [
            'city'        => $city,
            'place_label' => $city,
        ];
    }

    public function getGameCapacity(string $game): int
    {
        $map = [
            'futsal'         => 10,
            'mini soccer'    => 14,
            'sepak bola'     => 22,
            'basket'         => 10,
            'badminton'      => 4,
            'bulu tangkis'   => 4,
            'tenis'          => 8,
            'tenis lapangan' => 8,
            'tenis meja'     => 4,
            'voli'           => 12,
            'biliar'         => 4,
            'billiard'       => 4,
            'padel'          => 4,
            'lari'           => 12,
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

        return 10;
    }

    public function getGameIcon(string $game): string
    {
        $map = [
            'futsal'         => 'asset/icon/Futsal.png',
            'basket'         => 'asset/icon/Basket.png',
            'badminton'      => 'asset/icon/Bulu Tangkis.png',
            'bulu tangkis'   => 'asset/icon/Bulu Tangkis.png',
            'sepak bola'     => 'asset/icon/sepak-bola.svg',
            'mini soccer'    => 'asset/icon/sepak-bola.svg',
            'tenis'          => 'asset/icon/tenis.svg',
            'tenis lapangan' => 'asset/icon/tenis.svg',
            'voli'           => 'asset/icon/voli.svg',
            'biliar'         => 'asset/icon/Billiard.png',
            'billiard'       => 'asset/icon/Billiard.png',
            'padel'          => 'asset/icon/padel.png',
            'lari'           => 'asset/icon/lARI.png',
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

        return 'asset/icon/Futsal.png';
    }
}
