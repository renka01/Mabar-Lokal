<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use InvalidArgumentException;

/** Entitas jadwal/hasil pertandingan sesuai tabel tournament_matches. */
final class TournamentMatch
{
    private ?int $id;
    private int $tournamentId;
    private string $roundName;
    private int $matchOrder;
    private string $teamAName;
    private string $teamBName;
    private ?int $scoreA;
    private ?int $scoreB;
    private ?string $winnerName;
    private ?string $scheduleLabel;
    private string $status;

    public function __construct(
        int $tournamentId,
        string $roundName,
        int $matchOrder = 1,
        string $teamAName = 'TBD',
        string $teamBName = 'TBD',
        ?int $scoreA = null,
        ?int $scoreB = null,
        ?string $winnerName = null,
        ?string $scheduleLabel = null,
        string $status = 'scheduled',
        ?int $id = null
    ) {
        if ($tournamentId <= 0 || $matchOrder < 1 || $matchOrder > 32767) {
            throw new InvalidArgumentException('ID turnamen atau urutan pertandingan tidak valid.');
        }
        foreach ([$scoreA, $scoreB] as $score) {
            if ($score !== null && ($score < 0 || $score > 32767)) {
                throw new InvalidArgumentException('Skor harus berada dalam rentang 0 sampai 32767.');
            }
        }
        $status = strtolower(trim($status));
        if (!in_array($status, ['scheduled', 'live', 'finished'], true)) {
            throw new InvalidArgumentException('Status pertandingan tidak valid.');
        }
        $this->id = $id;
        $this->tournamentId = $tournamentId;
        $this->roundName = self::required($roundName, 'Babak pertandingan');
        $this->matchOrder = $matchOrder;
        $this->teamAName = self::required($teamAName, 'Nama tim A');
        $this->teamBName = self::required($teamBName, 'Nama tim B');
        $this->scoreA = $scoreA;
        $this->scoreB = $scoreB;
        $this->winnerName = self::optional($winnerName);
        $this->scheduleLabel = self::optional($scheduleLabel);
        $this->status = $status;
    }

    public function id(): ?int { return $this->id; }
    public function tournamentId(): int { return $this->tournamentId; }
    public function roundName(): string { return $this->roundName; }
    public function matchOrder(): int { return $this->matchOrder; }
    public function teamAName(): string { return $this->teamAName; }
    public function teamBName(): string { return $this->teamBName; }
    public function scoreA(): ?int { return $this->scoreA; }
    public function scoreB(): ?int { return $this->scoreB; }
    public function winnerName(): ?string { return $this->winnerName; }
    public function scheduleLabel(): ?string { return $this->scheduleLabel; }
    public function status(): string { return $this->status; }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'tournament_id' => $this->tournamentId, 'round_name' => $this->roundName,
            'match_order' => $this->matchOrder, 'team_a_name' => $this->teamAName, 'team_b_name' => $this->teamBName,
            'score_a' => $this->scoreA, 'score_b' => $this->scoreB, 'winner_name' => $this->winnerName,
            'schedule_label' => $this->scheduleLabel, 'status' => $this->status,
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
