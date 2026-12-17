<?php
declare(strict_types=1);

$ds = DIRECTORY_SEPARATOR;
require_once __DIR__ . $ds . '..' . $ds . '..' . $ds . 'vendor' . $ds . 'autoload.php';
require_once __DIR__ . $ds . '..' . $ds . 'helpers.php';

if (!file_exists(__DIR__ . $ds . 'config.php')) {
    Flight::halt(500, 'Config file not found. Copy app/config/config_sample.php to app/config/config.php.');
}

$app = Flight::app();
$config = require __DIR__ . $ds . 'config.php';

require __DIR__ . $ds . 'services.php';

$db = Flight::db();
$db->exec(
    "CREATE TABLE IF NOT EXISTS user_preferences (
        user_id INTEGER PRIMARY KEY,
        language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'mg')),
        notifications INTEGER NOT NULL DEFAULT 1,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
);

$router = $app->router();
require __DIR__ . $ds . 'routes.php';

$app->start();
