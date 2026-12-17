<?php

namespace App\Models;

use Flight;
use app\services\TableNames;

class CommandeModel
{
    public static function lister(): array
    {
        return self::orderModel()->listForApi();
    }

    public static function trouver(int $id): ?array
    {
        return self::orderModel()->findForApi($id);
    }

    public static function creer(array $data): int|false
    {
        return self::orderModel()->createWithLines(
            (int) $data['user_id'],
            (int) $data['table_id'],
            isset($data['customer_id']) && $data['customer_id'] !== '' ? (int) $data['customer_id'] : null,
            (string) ($data['notes'] ?? ''),
            $data['lines']
        );
    }

    public static function modifier(int $id, array $data): bool
    {
        return self::orderModel()->updateWithLines(
            $id,
            (int) $data['table_id'],
            isset($data['customer_id']) && $data['customer_id'] !== '' ? (int) $data['customer_id'] : null,
            (string) ($data['notes'] ?? ''),
            $data['lines']
        );
    }

    public static function supprimer(int $id): bool
    {
        return self::orderModel()->softDelete($id);
    }

    public static function valider(array $data): array
    {
        $erreurs = [];
        $db = Flight::db();

        $tableId = self::entierPositif($data['table_id'] ?? null);
        if ($tableId === null) {
            $erreurs['table_id'] = 'Sélectionnez une table valide.';
        } else {
            $stmt = $db->prepare('SELECT id FROM ' . TableNames::TABLE . ' WHERE id = :id');
            $stmt->execute([':id' => $tableId]);
            if (!$stmt->fetchColumn()) {
                $erreurs['table_id'] = 'La table sélectionnée est introuvable.';
            }
        }

        if (\array_key_exists('customer_id', $data) && $data['customer_id'] !== null && $data['customer_id'] !== '') {
            $customerId = self::entierPositif($data['customer_id']);
            if ($customerId === null) {
                $erreurs['customer_id'] = 'Sélectionnez un client valide.';
            } else {
                $stmt = $db->prepare(
                    'SELECT id FROM ' . TableNames::CUSTOMER . ' WHERE id = :id AND deleted_at IS NULL'
                );
                $stmt->execute([':id' => $customerId]);
                if (!$stmt->fetchColumn()) {
                    $erreurs['customer_id'] = 'Le client sélectionné est introuvable.';
                }
            }
        }

        if (\array_key_exists('notes', $data) && !\is_string($data['notes'])) {
            $erreurs['notes'] = 'Les notes doivent être du texte.';
        }

        $lines = $data['lines'] ?? null;
        if (!\is_array($lines) || $lines === []) {
            $erreurs['lines'] = 'Ajoutez au moins un plat à la commande.';
        } else {
            foreach ($lines as $line) {
                if (!\is_array($line)) {
                    $erreurs['lines'] = 'Chaque plat doit être un objet valide.';
                    break;
                }

                $productId = self::entierPositif($line['product_id'] ?? null);
                $quantity = self::entierPositif($line['quantity'] ?? null);
                if ($productId === null || $quantity === null) {
                    $erreurs['lines'] = 'Chaque plat doit avoir un produit et une quantité entière positive.';
                    break;
                }

                if (\array_key_exists('prep_note', $line) && !\is_string($line['prep_note'])) {
                    $erreurs['lines'] = 'La note de préparation doit être du texte.';
                    break;
                }

                $stmt = $db->prepare(
                    'SELECT id FROM ' . TableNames::PRODUCT . ' WHERE id = :id AND is_deleted = 0'
                );
                $stmt->execute([':id' => $productId]);
                if (!$stmt->fetchColumn()) {
                    $erreurs['lines'] = 'Un des plats sélectionnés est introuvable.';
                    break;
                }
            }
        }

        if (\array_key_exists('user_id', $data)) {
            $userId = self::entierPositif($data['user_id']);
            if ($userId === null) {
                $erreurs['user_id'] = 'Un utilisateur valide est requis.';
            } else {
                $stmt = $db->prepare(
                    'SELECT id FROM ' . TableNames::USER . ' WHERE id = :id AND is_active = 1'
                );
                $stmt->execute([':id' => $userId]);
                if (!$stmt->fetchColumn()) {
                    $erreurs['user_id'] = 'L’utilisateur sélectionné est introuvable ou inactif.';
                }
            }
        }

        return $erreurs;
    }

    private static function orderModel(): OrderModel
    {
        return new OrderModel(Flight::db());
    }

    private static function entierPositif($value): ?int
    {
        if (\is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (\is_string($value) && \ctype_digit($value)) {
            $int = (int) $value;
            return $int > 0 ? $int : null;
        }

        return null;
    }
}
