<?php

declare(strict_types=1);

namespace Emalted;

use PDO;

final class Database
{
    public static function connect(string $path): PDO
    {
        $pdo = PDO::connect("sqlite:$path", options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 3000');

        if ($pdo instanceof \Pdo\Sqlite) {
            $pdo->createFunction(
                'ulower',
                static fn (?string $value) => $value === null ? null : mb_strtolower($value),
                1,
                \Pdo\Sqlite::DETERMINISTIC,
            );
        }

        return $pdo;
    }

    /**
     * Creates the schema and loads the seed data into an empty database.
     */
    public static function migrate(PDO $pdo, string $dir): void
    {
        $pdo->exec((string) file_get_contents("$dir/schema.sql"));
        $pdo->exec((string) file_get_contents("$dir/seed.sql"));
    }
}
