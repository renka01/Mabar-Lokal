<?php
declare(strict_types=1);

namespace MabarLokal\Auth;

use RuntimeException;

/**
 * Exception terstruktur untuk kegagalan validasi, autentikasi, atau otorisasi modul Auth & Profil.
 */
class AuthException extends RuntimeException
{
    private int $statusCode;
    /** @var array<string, mixed> */
    private array $extra;

    /**
     * @param array<string, mixed> $extra
     */
    public function __construct(string $message, int $statusCode = 400, array $extra = [])
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->extra      = $extra;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtra(): array
    {
        return $this->extra;
    }
}
