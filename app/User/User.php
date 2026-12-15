<?php
declare(strict_types=1);

namespace MabarLokal\User;

/**
 * Kelas induk abstrak untuk merepresentasikan identitas dan hak akses pengguna (RegisteredUser vs GuestUser).
 */
abstract class User
{
    protected string $name;
    protected string $city;

    public function __construct(string $name, string $city)
    {
        $this->name = $name;
        $this->city = $city;
    }

    /**
     * Factory polimorfik untuk membentuk objek User sesuai status sesi saat ini.
     *
     * @param array<string, mixed>|null $row
     */
    public static function fromSessionAndRecord(?array $row, bool $isExplicitGuest = false): self
    {
        if (is_array($row) && !empty($row['id'])) {
            return RegisteredUser::fromArray($row);
        }

        return new GuestUser($isExplicitGuest);
    }

    abstract public function getId(): ?int;

    abstract public function isAuthenticated(): bool;

    abstract public function isGuest(): bool;

    abstract public function getAccessLevel(): string;

    abstract public function canAccessProfileEdit(): bool;

    abstract public function canUploadMedia(): bool;

    abstract public function canChangePassword(): bool;

    abstract public function canSavePreferences(): bool;

    abstract public function getDisplayName(): string;

    abstract public function getDisplayTag(): string;

    abstract public function getStatusLabel(): string;

    abstract public function getStatusDotClass(): string;

    /**
     * @return array<string, mixed>|null
     */
    abstract public function toPublicPayload(): ?array;

    /**
     * @return array<string, mixed>
     */
    abstract public function toAuthState(): array;

    /**
     * @return array<string, mixed>
     */
    abstract public function toProfileViewData(string $basePath = ''): array;

    public function getCity(): string
    {
        return $this->city;
    }
}
