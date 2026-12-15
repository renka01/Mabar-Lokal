<?php

declare(strict_types=1);

namespace MabarLokal\Session;

use MabarLokal\Core\ServiceException;

/**
 * Abstract parent untuk sesi mabar (Pewarisan & Polimorfisme).
 */
abstract class MabarSession
{
    private int $id;
    private string $slug;
    private int $hostUserId;
    private string $hostName;
    private string $game;
    private string $title;
    private string $description;
    private string $city;
    private string $placeLabel;
    private string $scheduleLabel;
    private string $startTime;
    private string $endTime;
    private string $mode;
    private string $joinRule;
    private int $filledSlot;
    private int $maxSlot;
    private bool $isFeatured;
    private string $status;
    /** @var string[] */
    private array $rules;
    /** @var array<string, string> */
    private array $specs;
    /** @var array<int, array{name:string, avatar:string}> */
    private array $avatars;

    /**
     * @param string[] $rules
     * @param array<string, string> $specs
     * @param array<int, array{name:string, avatar:string}> $avatars
     */
    public function __construct(
        int $id,
        string $slug,
        int $hostUserId,
        string $hostName,
        string $game,
        string $title,
        string $description,
        string $city,
        string $placeLabel,
        string $scheduleLabel,
        string $startTime,
        string $endTime,
        string $mode,
        string $joinRule,
        int $filledSlot,
        int $maxSlot,
        bool $isFeatured,
        string $status,
        array $rules = [],
        array $specs = [],
        array $avatars = []
    ) {
        $this->id            = $id;
        $this->slug          = $slug;
        $this->hostUserId    = $hostUserId;
        $this->hostName      = $hostName;
        $this->game          = $game;
        $this->title         = $title;
        $this->description   = $description;
        $this->city          = $city;
        $this->placeLabel    = $placeLabel;
        $this->scheduleLabel = $scheduleLabel;
        $this->startTime     = $startTime;
        $this->endTime       = $endTime;
        $this->mode          = $mode;
        $this->joinRule      = $joinRule;
        $this->filledSlot    = $filledSlot;
        $this->maxSlot       = $maxSlot;
        $this->isFeatured    = $isFeatured;
        $this->status        = $status;
        $this->rules         = $rules;
        $this->specs         = $specs;
        $this->avatars       = $avatars;
    }

    abstract public function getCategory(): string;

    abstract public function getSlugPrefix(): string;

    abstract public function resolveDefaultMode(string $game): string;

    abstract public function getHostRankLabel(): string;

    abstract public function getMemberRankLabel(): string;

    abstract public function getGameCapacity(string $game): int;

    abstract public function getGameIcon(string $game): string;

    /**
     * @return array{city:string, place_label:string}
     */
    abstract public function resolveLocation(string $rawCity): array;

    /**
     * Factory polimorfik berdasarkan kategori sesi.
     *
     * @param array<string, mixed> $row
     * @param array<int, array{name:string, avatar:string}> $avatars
     */
    public static function fromDatabaseRow(array $row, array $avatars = []): self
    {
        $category = strtolower(trim((string) ($row['category'] ?? 'esports')));

        $rules = [];
        if (!empty($row['rules_json'])) {
            $decoded = json_decode((string) $row['rules_json'], true);
            if (is_array($decoded)) {
                $rules = array_values(array_filter(array_map('strval', $decoded)));
            }
        }

        $specs = [];
        if (!empty($row['specs_json'])) {
            $decoded = json_decode((string) $row['specs_json'], true);
            if (is_array($decoded)) {
                $specs = $decoded;
            }
        }

        $startTime = trim((string) ($row['start_time'] ?? ''));
        $endTime   = trim((string) ($row['end_time'] ?? ''));
        $dateLabel = trim((string) ($row['schedule_label'] ?? ''));
        if ($dateLabel === '') {
            if ($startTime !== '' && $endTime !== '') {
                $dateLabel = "{$startTime} - {$endTime} WIB";
            } elseif ($startTime !== '') {
                $dateLabel = "{$startTime} WIB";
            } else {
                $dateLabel = 'Jadwal fleksibel';
            }
        }

        $args = [
            (int) ($row['id'] ?? 0),
            (string) ($row['slug'] ?? ''),
            (int) ($row['host_user_id'] ?? 0),
            (string) ($row['host_name'] ?? 'Host'),
            (string) ($row['game'] ?? 'Valorant'),
            (string) ($row['title'] ?? ''),
            (string) ($row['description'] ?? ''),
            (string) ($row['city'] ?? 'Online'),
            (string) ($row['place_label'] ?? ($row['city'] ?? 'Online')),
            $dateLabel,
            $startTime,
            $endTime,
            (string) ($row['mode'] ?? 'Ranked'),
            (string) ($row['join_rule'] ?? 'Ask For Join'),
            (int) ($row['filled_slot'] ?? 0),
            (int) ($row['max_slot'] ?? 5),
            filter_var($row['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN),
            (string) ($row['status'] ?? 'open'),
            $rules,
            $specs,
            $avatars,
        ];

        return $category === 'olahraga'
            ? new OlahragaSession(...$args)
            : new EsportsSession(...$args);
    }

    public static function createDraft(
        string $category,
        int $hostUserId,
        string $hostName,
        string $game,
        string $title,
        string $description,
        string $rawCity,
        ?int $requestedSlot = null
    ): self {
        $normalized = strtolower(trim($category)) === 'olahraga' ? 'olahraga' : 'esports';
        $stub = $normalized === 'olahraga'
            ? new OlahragaSession(0, '', $hostUserId, $hostName, $game, $title, $description, '', '', 'Jadwal fleksibel', '', '', '', 'Ask For Join', 1, 10, false, 'open')
            : new EsportsSession(0, '', $hostUserId, $hostName, $game, $title, $description, '', '', 'Jadwal fleksibel', '', '', '', 'Ask For Join', 1, 5, false, 'open');

        $location   = $stub->resolveLocation($rawCity);
        $maxAllowed = $stub->getGameCapacity($game);
        $maxSlot    = $requestedSlot !== null ? max(2, min($requestedSlot, max($maxAllowed, 22))) : $maxAllowed;
        $slug       = $stub->getSlugPrefix() . bin2hex(random_bytes(4));
        $mode       = $stub->resolveDefaultMode($game);

        $args = [
            0,
            $slug,
            $hostUserId,
            $hostName,
            $game,
            $title,
            $description,
            $location['city'],
            $location['place_label'],
            'Jadwal fleksibel',
            '',
            '',
            $mode,
            'Ask For Join',
            1,
            $maxSlot,
            false,
            'open',
            [],
            [],
            [],
        ];

        return $normalized === 'olahraga'
            ? new OlahragaSession(...$args)
            : new EsportsSession(...$args);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getHostUserId(): int
    {
        return $this->hostUserId;
    }

    public function getGame(): string
    {
        return $this->game;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getPlaceLabel(): string
    {
        return $this->placeLabel;
    }

    public function getScheduleLabel(): string
    {
        return $this->scheduleLabel;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function getJoinRule(): string
    {
        return $this->joinRule;
    }

    public function getFilledSlot(): int
    {
        return $this->filledSlot;
    }

    public function getMaxSlot(): int
    {
        return $this->maxSlot;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isFeatured(): bool
    {
        return $this->isFeatured;
    }

    public function canAcceptNewJoiner(): bool
    {
        return in_array($this->status, ['open', 'full'], true);
    }

    public function hasAvailableSlot(): bool
    {
        return $this->filledSlot < $this->maxSlot;
    }

    public function assertHost(int $userId, string $errorMessage): void
    {
        if ($this->hostUserId !== $userId) {
            throw new ServiceException($errorMessage, 403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toCardArray(): array
    {
        $category = $this->getCategory();

        return [
            'id'           => $this->id,
            'slug'         => $this->slug,
            'host_user_id' => $this->hostUserId,
            'host_name'    => $this->hostName,
            'category'     => $category,
            'game'         => $this->game,
            'icon'         => $this->getGameIcon($this->game),
            'title'        => $this->title,
            'description'  => $this->description,
            'city'         => $this->city,
            'place'        => $this->placeLabel,
            'date'         => $this->scheduleLabel,
            'start_time'   => $this->startTime,
            'end_time'     => $this->endTime,
            'mode'         => $this->mode,
            'join_rule'    => $this->joinRule,
            'slot'         => $this->filledSlot,
            'maxSlot'      => $this->maxSlot,
            'is_featured'  => $this->isFeatured,
            'status'       => $this->status,
            'rules'        => $this->rules,
            'specs'        => $this->specs,
            'avatars'      => $this->avatars,
        ];
    }
}
