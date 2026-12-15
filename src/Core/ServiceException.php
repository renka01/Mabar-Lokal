<?php

declare(strict_types=1);

namespace MabarLokal\Core;

use RuntimeException;

/**
 * Exception bisnis dengan kode status HTTP agar Service tidak memanggil exit().
 */
class ServiceException extends RuntimeException
{
    private int $statusCode;

    public function __construct(string $message, int $statusCode = 400)
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
