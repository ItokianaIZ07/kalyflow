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

    private static function orderModel(): OrderModel
    {
        return new OrderModel(Flight::db());
    }
}
