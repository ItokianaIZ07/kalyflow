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

$router = $app->router();
require __DIR__ . $ds . 'routes.php';

$app->start();
