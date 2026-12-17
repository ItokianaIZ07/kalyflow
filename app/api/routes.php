<?php

use App\Controllers\CommandeControllerV1;

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Reponse.php';

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
});