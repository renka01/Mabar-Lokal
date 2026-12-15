<?php

declare(strict_types=1);

namespace MabarLokal\Core;

use PDO;

require_once __DIR__ . '/../../config/database.php';

/**
 * Wrapper OOP untuk koneksi PDO bersama yang dipakai seluruh modul.
 */
class Database
{
    private ?PDO $connection;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection;
    }

    /**
     * Mengembalikan instance PDO aktif.
     */
    public function getConnection(): PDO
    {
        if (!$this->connection instanceof PDO) {
            $this->connection = getDB();
        }

        return $this->connection;
    }
}
