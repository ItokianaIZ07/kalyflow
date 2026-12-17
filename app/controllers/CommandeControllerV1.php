<?php

namespace App\Controllers;

use App\Models\CommandeModel;
use Flight;

class CommandeControllerV1
{
    public static function lister(): void
    {
        Flight::json(CommandeModel::lister());
    }

    public static function lire(string $id): void
    {
        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        Flight::json($commande);
    }
}
