<?php

declare(strict_types=1);

use Emalted\App;
use Emalted\Database;
use Emalted\Http\Request;
use Emalted\Http\Response;

require dirname(__DIR__) . '/bootstrap.php';

if (!is_file(database_path())) {
    Response::error(503, 'no_database', 'База не створена: php bin/migrate.php')->send();
    return;
}

$app = new App(Database::connect(database_path()), getenv('CORS_ORIGIN') ?: '*');
$app->handle(Request::fromGlobals())->send();
