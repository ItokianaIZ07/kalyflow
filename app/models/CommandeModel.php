<?php

namespace App\Models;

use Flight;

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

    private static function orderModel(): OrderModel
    {
        return new OrderModel(Flight::db());
    }
}
