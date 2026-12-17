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

    public static function creer(): void
    {
        $data = self::lireCorpsJson();
        if ($data === null) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $data['user_id'] = $data['user_id'] ?? null;
        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageErreurs($erreurs), 400);
            return;
        }

        $id = CommandeModel::creer($data);
        if ($id === false) {
            Reponse::erreur('Impossible de créer la commande', 500);
            return;
        }

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandeModel::trouver($id), 201);
    }

    public static function modifier(string $id): void
    {
        $id = (int) $id;
        if (CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = self::lireCorpsJson();
        if ($data === null) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = CommandeModel::valider($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageErreurs($erreurs), 400);
            return;
        }

        if (!CommandeModel::modifier($id, $data)) {
            Reponse::erreur('Impossible de modifier la commande', 500);
            return;
        }

        Reponse::ok(CommandeModel::trouver($id));
    }

    public static function supprimer(string $id): void
    {
        $id = (int) $id;
        if (CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        if (!CommandeModel::supprimer($id)) {
            Reponse::erreur('Impossible de supprimer la commande', 500);
            return;
        }

        Flight::response()->status(204)->write('', true);
    }

    private static function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (\json_last_error() !== JSON_ERROR_NONE || !\is_array($data)) {
            return null;
        }

        return $data;
    }

    private static function messageErreurs(array $erreurs): string
    {
        $messages = [];
        foreach ($erreurs as $champ => $message) {
            $messages[] = $champ . ' : ' . $message;
        }

        return implode('; ', $messages);
    }
}
