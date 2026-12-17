<?php

namespace App\Controllers;

use App\Models\CommandeModel;
use Flight;
use Reponse;

class CommandeControllerV1
{
    public static function lister(): void
    {
        Reponse::ok(CommandeModel::lister());
    }

    public static function lire(string $id): void
    {
        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($commande);
    }
}
