<?php
declare(strict_types=1);

namespace MabarLokal\User;

/**
 * Subclass untuk pengguna terdaftar yang terautentikasi di database.
 */
class RegisteredUser extends User
{
    private int $id;
    private string $usernameTag;
    private string $email;
    private string $phone;
    private string $bio;
    private string $avatarPath;
    private string $bannerPath;
    private ?string $prefCategory;
    /** @var array<int, string> */
    private array $prefGames;
    private bool $questionnaireCompleted;
    private bool $isActive;
    private string $createdAt;

    /**
     * @param array<int, string> $prefGames
     */
    public function __construct(
        int $id,
        string $name,
        string $usernameTag,
        string $email,
        string $phone = '',
        string $city = 'Kota Malang',
        string $bio = '',
        string $avatarPath = '',
        string $bannerPath = '',
        ?string $prefCategory = null,
        array $prefGames = [],
        bool $questionnaireCompleted = false,
        bool $isActive = true,
        string $createdAt = ''
    ) {
        parent::__construct($name, $city !== '' ? $city : 'Kota Malang');
        $this->id                     = $id;
        $this->usernameTag            = $usernameTag;
        $this->email                  = $email;
        $this->phone                  = $phone;
        $this->bio                    = $bio;
        $this->avatarPath             = $avatarPath;
        $this->bannerPath             = $bannerPath;
        $this->prefCategory           = $prefCategory;
        $this->prefGames              = $prefGames;
        $this->questionnaireCompleted = $questionnaireCompleted;
        $this->isActive               = $isActive;
        $this->createdAt              = $createdAt;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        $prefGames = [];
        if (!empty($row['pref_games_json'])) {
            $decoded = json_decode((string) $row['pref_games_json'], true);
            if (is_array($decoded)) {
                $prefGames = array_values(array_filter(array_map('strval', $decoded)));
            }
        } elseif (isset($row['pref_games']) && is_array($row['pref_games'])) {
            $prefGames = array_values(array_filter(array_map('strval', $row['pref_games'])));
        }

        $isActive = array_key_exists('is_active', $row)
            ? (filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $row['is_active'])
            : true;

        $qCompleted = filter_var($row['questionnaire_completed'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return new self(
            (int) $row['id'],
            (string) ($row['name'] ?? ''),
            (string) ($row['username_tag'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['phone'] ?? ''),
            (string) ($row['city'] ?? 'Kota Malang'),
            (string) ($row['bio'] ?? ''),
            (string) ($row['avatar_path'] ?? ''),
            (string) ($row['banner_path'] ?? ''),
            isset($row['pref_category']) && $row['pref_category'] !== '' ? (string) $row['pref_category'] : null,
            $prefGames,
            $qCompleted,
            $isActive,
            (string) ($row['created_at'] ?? '')
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function isAuthenticated(): bool
    {
        return $this->isActive && $this->id > 0;
    }

    public function isGuest(): bool
    {
        return false;
    }

    public function getAccessLevel(): string
    {
        return 'registered';
    }

    public function canAccessProfileEdit(): bool
    {
        return $this->isActive;
    }

    public function canUploadMedia(): bool
    {
        return $this->isActive;
    }

    public function canChangePassword(): bool
    {
        return $this->isActive;
    }

    public function canSavePreferences(): bool
    {
        return $this->isActive;
    }

    public function getDisplayName(): string
    {
        return $this->name;
    }

    public function getDisplayTag(): string
    {
        return $this->usernameTag === 'wnwnwnrwn' ? 'wnwnwnrwn' : '@' . $this->usernameTag;
    }

    public function getStatusLabel(): string
    {
        return 'Online';
    }

    public function getStatusDotClass(): string
    {
        return 'bg-green';
    }

    public function getUsernameTag(): string
    {
        return $this->usernameTag;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getBio(): string
    {
        return $this->bio;
    }

    public function getAvatarPath(): string
    {
        return $this->avatarPath;
    }

    public function getBannerPath(): string
    {
        return $this->bannerPath;
    }

    public function getPrefCategory(): ?string
    {
        return $this->prefCategory;
    }

    /**
     * @return array<int, string>
     */
    public function getPrefGames(): array
    {
        return $this->prefGames;
    }

    public function isQuestionnaireCompleted(): bool
    {
        return $this->questionnaireCompleted;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicPayload(): array
    {
        return [
            'id'                      => $this->id,
            'name'                    => $this->name,
            'username_tag'            => $this->usernameTag,
            'email'                   => $this->email,
            'phone'                   => $this->phone,
            'city'                    => $this->city,
            'bio'                     => $this->bio,
            'avatar_path'             => $this->avatarPath,
            'banner_path'             => $this->bannerPath,
            'pref_category'           => $this->prefCategory,
            'pref_games'              => $this->prefGames,
            'questionnaire_completed' => $this->questionnaireCompleted,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuthState(): array
    {
        return [
            'authenticated' => true,
            'guest'         => false,
            'access_level'  => $this->getAccessLevel(),
            'user'          => $this->toPublicPayload(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toProfileViewData(string $basePath = ''): array
    {
        return [
            'is_logged_in'  => true,
            'is_guest'      => false,
            'access_level'  => $this->getAccessLevel(),
            'name'          => $this->name,
            'username_tag'  => $this->getDisplayTag(),
            'city'          => $this->city ?: 'Kota Malang',
            'email'         => $this->email,
            'phone'         => $this->phone,
            'bio'           => $this->bio,
            'avatar_url'    => self::resolveMediaPath($this->avatarPath, $basePath),
            'banner_url'    => self::resolveMediaPath($this->bannerPath, $basePath),
            'pref_category' => $this->prefCategory ?: 'Keduanya',
            'can_edit'      => $this->canAccessProfileEdit(),
            'can_password'  => $this->canChangePassword(),
            'can_upload'    => $this->canUploadMedia(),
        ];
    }

    /**
     * Representasi baris array untuk kompatibilitas modul lain yang memakai currentUser().
     *
     * @return array<string, mixed>
     */
    public function toRecord(): array
    {
        return [
            'id'                      => $this->id,
            'name'                    => $this->name,
            'username_tag'            => $this->usernameTag,
            'email'                   => $this->email,
            'phone'                   => $this->phone,
            'city'                    => $this->city,
            'bio'                     => $this->bio,
            'avatar_path'             => $this->avatarPath,
            'banner_path'             => $this->bannerPath,
            'pref_category'           => $this->prefCategory,
            'pref_games_json'         => json_encode($this->prefGames, JSON_UNESCAPED_UNICODE),
            'questionnaire_completed' => $this->questionnaireCompleted,
            'is_active'               => $this->isActive,
            'created_at'              => $this->createdAt,
        ];
    }

    private static function resolveMediaPath(string $path, string $basePath): string
    {
        $clean = trim($path);
        if ($clean === '') {
            return '';
        }
        if (function_exists('resolveMediaUrl')) {
            return resolveMediaUrl($clean, $basePath);
        }
        if (preg_match('/^(?:https?:\/\/|data:|blob:|\/)/i', $clean)) {
            return $clean;
        }
        return ($basePath !== '' && str_starts_with($clean, $basePath)) ? $clean : $basePath . $clean;
    }
}
