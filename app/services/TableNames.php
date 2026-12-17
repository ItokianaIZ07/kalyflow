<?php
declare(strict_types=1);

namespace app\services;

class TableNames
{
    public const ROLE        = 'roles';
    public const USER        = 'users';
    public const CUSTOMER    = 'customers';
    public const TABLE       = 'dining_tables';
    public const CATEGORY    = 'categories';
    public const PRODUCT     = 'products';
    public const ORDER       = 'orders';
    public const ORDER_LINE  = 'order_lines';
    public const AUDIT_LOG   = 'audit_logs';
    public const ORDER_STATUS_HISTORY = 'order_status_history';
}
