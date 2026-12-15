<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use InvalidArgumentException;

/** Entitas pendaftaran tim yang memetakan tabel tournament_teams. */
final class TournamentTeam
{
    private ?int $id;
    private int $tournamentId;
    private ?int $userId;
    private string $name;
    private string $captain;
    private ?string $contact;
    private ?string $city;
    private array $roster;
    private ?string $seedLabel;
    private string $status;
    private ?string $createdAt;

    public function __construct(
        int $tournamentId,
        ?int $userId,
        string $name,
        string $captain,
        ?string $contact,
        ?string $city,
        array $roster,
        ?int $id = null,
        ?string $seedLabel = null,
        string $status = 'pending',
        ?string $createdAt = null
    ) {
        if ($tournamentId <= 0) throw new InvalidArgumentException('Turnamen tidak valid.');
        $this->id = $id;
        $this->tournamentId = $tournamentId;
        $this->userId = $userId;
        $this->name = self::required($name, 'Nama tim');
        $this->captain = self::required($captain, 'Nama kapten');
        $this->contact = self::optional($contact);
        $this->city = self::optional($city);
        $this->roster = array_values(array_map('strval', $roster));
        $this->seedLabel = self::optional($seedLabel);
        $status = strtolower(trim($status));
        if (!in_array($status, ['pending', 'verified', 'rejected'], true)) {
            throw new InvalidArgumentException('Status tim harus pending, verified, atau rejected.');
        }
        $this->status = $status;
        $this->createdAt = $createdAt;
    }

    public function id(): ?int { return $this->id; }
    public function tournamentId(): int { return $this->tournamentId; }
    public function userId(): ?int { return $this->userId; }
    public function name(): string { return $this->name; }
    public function captain(): string { return $this->captain; }
    public function contact(): ?string { return $this->contact; }
    public function city(): ?string { return $this->city; }
    public function roster(): array { return $this->roster; }
    public function seedLabel(): ?string { return $this->seedLabel; }
    public function status(): string { return $this->status; }
    public function createdAt(): ?string { return $this->createdAt; }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'tournament_id' => $this->tournamentId, 'user_id' => $this->userId,
            'team_name' => $this->name, 'captain_name' => $this->captain, 'captain_contact' => $this->contact,
            'city' => $this->city, 'roster_json' => $this->roster, 'seed_label' => $this->seedLabel,
            'status' => $this->status, 'created_at' => $this->createdAt,
        ];
    }

    private static function required(string $value, string $label): string
    {
        $value = trim($value);
        if ($value === '') throw new InvalidArgumentException($label . ' wajib diisi.');
        return $value;
    }

    private static function optional(?string $value): ?string
    {
        $value = trim((string) $value);
        return $value !== '' ? $value : null;
    }
}
