<?php

declare(strict_types=1);

// Creates the SQLite database from database/schema.sql and database/seed.sql.
// Usage: php bin/migrate.php [--fresh]

use Emalted\Database;

require dirname(__DIR__) . '/bootstrap.php';

$path = database_path();
$fresh = in_array('--fresh', $argv, true);

if (is_file($path)) {
    if (!$fresh) {
        fwrite(STDOUT, "База вже існує: $path\nПерестворити: php bin/migrate.php --fresh\n");
        exit(0);
    }
    unlink($path);
}

if (!is_dir(dirname($path))) {
    mkdir(dirname($path), 0775, true);
}

$pdo = Database::connect($path);
Database::migrate($pdo, dirname(__DIR__) . '/database');

$count = static fn (string $table) => $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
fwrite(STDOUT, sprintf(
    "Готово: %s\nкатегорій %d, товарів %d, характеристик %d, промокодів %d\n",
    $path,
    $count('categories'),
    $count('products'),
    $count('product_specs'),
    $count('promo_codes'),
));
