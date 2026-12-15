<?php
declare(strict_types=1);

namespace MabarLokal\User;

/**
 * Subclass untuk pengunjung mode tamu atau pengguna yang belum masuk akun.
 */
class GuestUser extends User
{
    private bool $explicitGuestSession;

    public function __construct(bool $explicitGuestSession = false)
    {
        parent::__construct('Tamu Mabar', 'Jawa Timur');
        $this->explicitGuestSession = $explicitGuestSession;
    }

    public function getId(): ?int
    {
        return null;
    }

    public function isAuthenticated(): bool
    {
        return false;
    }

    public function isGuest(): bool
    {
        return true;
    }

    public function hasExplicitGuestSession(): bool
    {
        return $this->explicitGuestSession;
    }

    public function getAccessLevel(): string
    {
        return 'guest';
    }

    public function canAccessProfileEdit(): bool
    {
        return false;
    }

    public function canUploadMedia(): bool
    {
        return false;
    }

    public function canChangePassword(): bool
    {
        return false;
    }

    public function canSavePreferences(): bool
    {
        return false;
    }

    public function getDisplayName(): string
    {
        return $this->name;
    }

    public function getDisplayTag(): string
    {
        return 'Mode Tamu';
    }

    public function getStatusLabel(): string
    {
        return 'Mode Tamu';
    }

    public function getStatusDotClass(): string
    {
        return 'bg-muted';
    }

    public function toPublicPayload(): ?array
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuthState(): array
    {
        return [
            'authenticated' => false,
            'guest'         => $this->explicitGuestSession,
            'access_level'  => $this->getAccessLevel(),
            'user'          => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toProfileViewData(string $basePath = ''): array
    {
        return [
            'is_logged_in'  => false,
            'is_guest'      => true,
            'access_level'  => $this->getAccessLevel(),
            'name'          => $this->name,
            'username_tag'  => $this->getDisplayTag(),
            'city'          => $this->city,
            'email'         => '',
            'phone'         => '',
            'bio'           => '',
            'avatar_url'    => '',
            'banner_url'    => '',
            'pref_category' => 'Mode Tamu',
            'can_edit'      => false,
            'can_password'  => false,
            'can_upload'    => false,
        ];
    }
}
