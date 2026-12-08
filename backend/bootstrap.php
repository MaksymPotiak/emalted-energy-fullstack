<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Emalted\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

/**
 * Database path: DB_PATH env variable or backend/data/catalog.sqlite.
 */
function database_path(): string
{
    return getenv('DB_PATH') ?: __DIR__ . '/data/catalog.sqlite';
}
