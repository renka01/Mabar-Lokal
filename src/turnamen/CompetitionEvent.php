<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use InvalidArgumentException;

/** Entitas dasar yang memetakan kolom tabel tournaments. */
abstract class CompetitionEvent
{
    private ?int $id;
    private string $slug;
    private ?int $creatorUserId;
    private string $title;
    private string $game;
    private string $category;
    private string $statusLabel;
    private string $statusBadge;
    private string $statusType;
    private bool $isFeatured;
    private string $city;
    private string $location;
    private string $scheduleText;
    private string $prizePool;
    private string $feeLabel;
    private int $maxTeams;
    private string $formatLabel;
    private string $organizer;
    private ?string $posterPath;
    private ?string $gameIcon;
    private ?string $description;
    private array $prizeDistribution;
    private array $bracket;
    private ?string $winnerTeam;
    private ?string $runnerUpTeam;
    private ?string $finalScore;
    private ?string $createdAt;
    private ?string $updatedAt;

    public function __construct(
        string $title,
        string $game,
        string $category,
        string $status = 'upcoming',
        int $maxTeams = 16,
        string $schedule = 'Pekan Ini',
        string $city = 'Malang',
        string $slug = '',
        ?int $id = null,
        ?int $creatorUserId = null,
        string $statusLabel = '',
        string $statusBadge = 'Slot Terbuka',
        bool $isFeatured = false,
        string $location = '',
        string $prizePool = 'Gratis',
        string $feeLabel = 'Gratis',
        string $organizer = 'Komunitas Mabar Lokal',
        ?string $posterPath = null,
        ?string $gameIcon = null,
        ?string $description = null,
        array $prizeDistribution = [],
        array $bracket = [],
        ?string $winnerTeam = null,
        ?string $runnerUpTeam = null,
        ?string $finalScore = null,
        ?string $createdAt = null,
        ?string $updatedAt = null,
        string $formatLabel = ''
    ) {
        $this->id = $id;
        $this->creatorUserId = $creatorUserId;
        $this->slug = trim($slug) !== '' ? trim($slug) : 'trn-' . bin2hex(random_bytes(4));
        $this->title = self::required($title, 'Nama turnamen');
        $this->game = self::required($game, 'Game / olahraga');
        $this->category = strtolower(trim($category));
        if (!in_array($this->category, ['esports', 'olahraga'], true)) {
            throw new InvalidArgumentException('Kategori turnamen tidak valid.');
        }
        if ($maxTeams < 2 || $maxTeams > 32) {
            throw new InvalidArgumentException('Kapasitas turnamen harus antara 2 sampai 32 tim.');
        }
        $this->maxTeams = $maxTeams;
        $this->setStatus($status);
        $this->statusLabel = $statusLabel !== '' ? $statusLabel : strtoupper($status);
        $this->statusBadge = $statusBadge;
        $this->isFeatured = $isFeatured;
        $this->city = trim($city) !== '' ? trim($city) : 'Malang';
        $this->location = trim($location) !== '' ? trim($location) : $this->city;
        $this->scheduleText = trim($schedule) !== '' ? trim($schedule) : 'Pekan Ini';
        $this->prizePool = $prizePool;
        $this->feeLabel = $feeLabel;
        $this->formatLabel = trim($formatLabel) !== '' ? trim($formatLabel) : $this->getDefaultFormatLabel();
        $this->organizer = $organizer;
        $this->posterPath = $posterPath;
        $this->gameIcon = $gameIcon;
        $this->description = $description;
        $this->prizeDistribution = $prizeDistribution;
        $this->bracket = $bracket;
        $this->winnerTeam = $winnerTeam;
        $this->runnerUpTeam = $runnerUpTeam;
        $this->finalScore = $finalScore;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    abstract public function getDefaultFormatLabel(): string;
    abstract public function getRosterCategory(): string;
    abstract public function canRegister(): bool;

    public function setStatus(string $status): void
    {
        $status = strtolower(trim($status));
        if (!in_array($status, ['upcoming', 'live', 'done'], true)) {
            throw new InvalidArgumentException('Status turnamen harus upcoming, live, atau done.');
        }
        $this->statusType = $status;
    }

    public function getId(): ?int { return $this->id; }
    public function getSlug(): string { return $this->slug; }
    public function getCreatorUserId(): ?int { return $this->creatorUserId; }
    public function getTitle(): string { return $this->title; }
    public function getGame(): string { return $this->game; }
    public function getCategory(): string { return $this->category; }
    public function getStatus(): string { return $this->statusType; }
    public function getStatusLabel(): string { return $this->statusLabel; }
    public function getStatusBadge(): string { return $this->statusBadge; }
    public function isFeatured(): bool { return $this->isFeatured; }
    public function getCity(): string { return $this->city; }
    public function getLocation(): string { return $this->location; }
    public function getSchedule(): string { return $this->scheduleText; }
    public function getPrizePool(): string { return $this->prizePool; }
    public function getFeeLabel(): string { return $this->feeLabel; }
    public function getMaxTeams(): int { return $this->maxTeams; }
    public function getFormatLabel(): string { return $this->formatLabel; }
    public function getOrganizer(): string { return $this->organizer; }
    public function getPosterPath(): ?string { return $this->posterPath; }
    public function getGameIcon(): ?string { return $this->gameIcon; }
    public function getDescription(): ?string { return $this->description; }
    public function getPrizeDistribution(): array { return $this->prizeDistribution; }
    public function getBracket(): array { return $this->bracket; }
    public function getWinnerTeam(): ?string { return $this->winnerTeam; }
    public function getRunnerUpTeam(): ?string { return $this->runnerUpTeam; }
    public function getFinalScore(): ?string { return $this->finalScore; }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'slug' => $this->slug, 'creator_user_id' => $this->creatorUserId,
            'title' => $this->title, 'game' => $this->game, 'category' => $this->category,
            'status_label' => $this->statusLabel, 'status_badge' => $this->statusBadge,
            'status_type' => $this->statusType, 'is_featured' => $this->isFeatured,
            'city' => $this->city, 'location' => $this->location, 'schedule_text' => $this->scheduleText,
            'prize_pool' => $this->prizePool, 'fee_label' => $this->feeLabel, 'max_teams' => $this->maxTeams,
            'format_label' => $this->formatLabel, 'organizer' => $this->organizer,
            'poster_path' => $this->posterPath, 'game_icon' => $this->gameIcon, 'description' => $this->description,
            'prize_distribution_json' => $this->prizeDistribution,
            'bracket_json' => $this->bracket,
            'winner_team' => $this->winnerTeam, 'runner_up_team' => $this->runnerUpTeam,
            'final_score' => $this->finalScore, 'created_at' => $this->createdAt, 'updated_at' => $this->updatedAt,
            'roster_category' => $this->getRosterCategory(), 'can_register' => $this->canRegister(),
        ];
    }

    protected static function required(string $value, string $label): string
    {
        $value = trim($value);
        if ($value === '') throw new InvalidArgumentException($label . ' wajib diisi.');
        return $value;
    }
}
