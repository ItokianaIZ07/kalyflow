<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;
use Throwable;

class OrderModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Liste paginée, triée et filtrée côté serveur avec chargement optimisé (sans N+1).
     */
    public function paginate(
        string $search = '',
        string $status = '',
        ?int $tableId = null,
        string $date = '',
        string $sort = 'recent',
        int $page = 1,
        int $perPage = 12,
        bool $late = false
    ): array {
        $where = ['o.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = "(o.order_number LIKE :q1 OR c.name LIKE :q2 OR t.code LIKE :q3 OR u.first_name LIKE :q4 OR u.last_name LIKE :q5)";
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }
        if ($status !== '' && in_array($status, ['EN_COURS', 'SERVIE', 'PAYEE', 'ANNULEE'], true)) {
            $where[] = "o.status = :status";
            $params[':status'] = $status;
        }
        if ($tableId !== null && $tableId > 0) {
            $where[] = "o.table_id = :table_id";
            $params[':table_id'] = $tableId;
        }
        if ($date !== '') {
            $where[] = "DATE(o.created_at) = :order_date";
            $params[':order_date'] = $date;
        }
        if ($late) {
            $where[] = "o.status IN ('EN_COURS', 'SERVIE')";
            $where[] = "o.created_at <= DATETIME('now', 'localtime', '-45 minutes')";
        }

        $orderBy = match ($sort) {
            'amount_desc' => 'o.total_amount DESC, o.id DESC',
            'amount_asc'  => 'o.total_amount ASC, o.id DESC',
            'oldest'      => 'o.created_at ASC, o.id ASC',
            default       => 'o.created_at DESC, o.id DESC',
        };

        $whereSql = implode(' AND ', $where);
        $countStmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM " . TableNames::ORDER . " o
             LEFT JOIN " . TableNames::CUSTOMER . " c ON c.id = o.customer_id
             INNER JOIN " . TableNames::TABLE . " t ON t.id = o.table_id
             INNER JOIN " . TableNames::USER . " u ON u.id = o.user_id
             WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT o.*,
                       c.name AS customer_name,
                       t.code AS table_code, t.name AS table_name,
                       u.first_name AS user_first_name, u.last_name AS user_last_name,
                       (SELECT COUNT(*) FROM " . TableNames::ORDER_LINE . " ol WHERE ol.order_id = o.id) AS line_count
                FROM " . TableNames::ORDER . " o
                LEFT JOIN " . TableNames::CUSTOMER . " c ON c.id = o.customer_id
                INNER JOIN " . TableNames::TABLE . " t ON t.id = o.table_id
                INNER JOIN " . TableNames::USER . " u ON u.id = o.user_id
                WHERE {$whereSql}
                ORDER BY {$orderBy}
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return [
            'items'       => $stmt->fetchAll() ?: [],
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function findByIdWithLines(int $id, bool $includeDeleted = false): ?array
    {
        $sql = "SELECT o.*,
                       c.name AS customer_name, c.phone AS customer_phone,
                       t.code AS table_code, t.name AS table_name, t.status AS table_status,
                       u.first_name AS user_first_name, u.last_name AS user_last_name
                FROM " . TableNames::ORDER . " o
                LEFT JOIN " . TableNames::CUSTOMER . " c ON c.id = o.customer_id
                INNER JOIN " . TableNames::TABLE . " t ON t.id = o.table_id
                INNER JOIN " . TableNames::USER . " u ON u.id = o.user_id
                WHERE o.id = :id";
        if (!$includeDeleted) {
            $sql .= " AND o.deleted_at IS NULL";
        }
        $stmt = $this->db->prepare($sql . " LIMIT 1");
        $stmt->execute([':id' => $id]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        // Requête unique pour toutes les lignes (prévention N+1)
        $lineStmt = $this->db->prepare(
            "SELECT ol.*, p.name AS product_name, cat.name AS category_name
             FROM " . TableNames::ORDER_LINE . " ol
             INNER JOIN " . TableNames::PRODUCT . " p ON p.id = ol.product_id
             INNER JOIN " . TableNames::CATEGORY . " cat ON cat.id = p.category_id
             WHERE ol.order_id = :order_id
             ORDER BY ol.id ASC"
        );
        $lineStmt->execute([':order_id' => $id]);
        $order['lines'] = $lineStmt->fetchAll() ?: [];

        return $order;
    }

    public function generateOrderNumber(): string
    {
        $prefix = 'CMD-' . date('Y') . '-';
        $stmt = $this->db->prepare("SELECT COUNT(*) + 1 FROM " . TableNames::ORDER);
        $stmt->execute();
        $seq = (int) $stmt->fetchColumn();
        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Crée une commande et ses lignes dans une transaction atomique.
     * @param array<int, array{product_id:int, quantity:int, prep_note:?string}> $lines
     */
    public function createWithLines(int $userId, int $tableId, ?int $customerId, string $notes, array $lines): int|false
    {
        if ($lines === []) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $productStmt = $this->db->prepare("SELECT id, unit_price, stock_qty FROM " . TableNames::PRODUCT . " WHERE id = :id AND is_deleted = 0 LIMIT 1");
            $preparedLines = [];
            $total = 0.0;

            foreach ($lines as $line) {
                $pid = (int) ($line['product_id'] ?? 0);
                $qty = max(1, (int) ($line['quantity'] ?? 1));
                $productStmt->execute([':id' => $pid]);
                $prod = $productStmt->fetch();
                if (!$prod) {
                    $this->db->rollBack();
                    return false;
                }
                $unitPrice = (float) $prod['unit_price'];
                $subtotal = $unitPrice * $qty;
                $total += $subtotal;
                $preparedLines[] = [
                    'product_id' => $pid,
                    'quantity'   => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal'   => $subtotal,
                    'prep_note'  => ($line['prep_note'] ?? '') !== '' ? trim((string) $line['prep_note']) : null,
                ];
            }

            $orderNumber = $this->generateOrderNumber();
            $orderStmt = $this->db->prepare(
                "INSERT INTO " . TableNames::ORDER . " (order_number, customer_id, table_id, user_id, status, total_amount, notes)
                 VALUES (:order_number, :customer_id, :table_id, :user_id, 'EN_COURS', :total_amount, :notes)"
            );
            $orderStmt->execute([
                ':order_number' => $orderNumber,
                ':customer_id'  => ($customerId !== null && $customerId > 0) ? $customerId : null,
                ':table_id'     => $tableId,
                ':user_id'      => $userId,
                ':total_amount' => $total,
                ':notes'        => trim($notes) !== '' ? trim($notes) : null,
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $lineInsert = $this->db->prepare(
                "INSERT INTO " . TableNames::ORDER_LINE . " (order_id, product_id, quantity, unit_price, subtotal, prep_note)
                 VALUES (:order_id, :product_id, :quantity, :unit_price, :subtotal, :prep_note)"
            );
            $stockUpdate = $this->db->prepare(
                "UPDATE " . TableNames::PRODUCT . " SET stock_qty = MAX(0, stock_qty - :qty) WHERE id = :id"
            );

            foreach ($preparedLines as $pl) {
                $lineInsert->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => $pl['product_id'],
                    ':quantity'   => $pl['quantity'],
                    ':unit_price' => $pl['unit_price'],
                    ':subtotal'   => $pl['subtotal'],
                    ':prep_note'  => $pl['prep_note'],
                ]);
                $stockUpdate->execute([':qty' => $pl['quantity'], ':id' => $pl['product_id']]);
            }

            // Passe la table à OCCUPEE
            $this->db->prepare("UPDATE " . TableNames::TABLE . " SET status = 'OCCUPEE' WHERE id = :tid")
                ->execute([':tid' => $tableId]);

            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function updateWithLines(int $orderId, int $tableId, ?int $customerId, string $notes, array $lines): bool
    {
        if ($lines === []) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $productStmt = $this->db->prepare("SELECT id, unit_price FROM " . TableNames::PRODUCT . " WHERE id = :id AND is_deleted = 0 LIMIT 1");
            $preparedLines = [];
            $total = 0.0;

            foreach ($lines as $line) {
                $pid = (int) ($line['product_id'] ?? 0);
                $qty = max(1, (int) ($line['quantity'] ?? 1));
                $productStmt->execute([':id' => $pid]);
                $prod = $productStmt->fetch();
                if (!$prod) {
                    $this->db->rollBack();
                    return false;
                }
                $unitPrice = (float) $prod['unit_price'];
                $subtotal = $unitPrice * $qty;
                $total += $subtotal;
                $preparedLines[] = [
                    'product_id' => $pid,
                    'quantity'   => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal'   => $subtotal,
                    'prep_note'  => ($line['prep_note'] ?? '') !== '' ? trim((string) $line['prep_note']) : null,
                ];
            }

            $upd = $this->db->prepare(
                "UPDATE " . TableNames::ORDER . "
                 SET customer_id = :customer_id, table_id = :table_id, total_amount = :total_amount, notes = :notes
                 WHERE id = :id AND deleted_at IS NULL"
            );
            $upd->execute([
                ':customer_id'  => ($customerId !== null && $customerId > 0) ? $customerId : null,
                ':table_id'     => $tableId,
                ':total_amount' => $total,
                ':notes'        => trim($notes) !== '' ? trim($notes) : null,
                ':id'           => $orderId,
            ]);

            $this->db->prepare("DELETE FROM " . TableNames::ORDER_LINE . " WHERE order_id = :id")
                ->execute([':id' => $orderId]);

            $lineInsert = $this->db->prepare(
                "INSERT INTO " . TableNames::ORDER_LINE . " (order_id, product_id, quantity, unit_price, subtotal, prep_note)
                 VALUES (:order_id, :product_id, :quantity, :unit_price, :subtotal, :prep_note)"
            );
            foreach ($preparedLines as $pl) {
                $lineInsert->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => $pl['product_id'],
                    ':quantity'   => $pl['quantity'],
                    ':unit_price' => $pl['unit_price'],
                    ':subtotal'   => $pl['subtotal'],
                    ':prep_note'  => $pl['prep_note'],
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function updateStatus(int $orderId, string $status, string $role, int $changedBy): bool
    {
        if (!in_array($status, ['EN_COURS', 'SERVIE', 'PAYEE', 'ANNULEE'], true)) {
            return false;
        }
        $order = $this->findByIdWithLines($orderId);
        if (!$order) {
            return false;
        }
        $oldStatus = (string) $order['status'];
        $role = strtoupper(trim($role));
        $allowed = match ($oldStatus) {
            'EN_COURS' => ['SERVIE'],
            'SERVIE' => in_array($role, ['GESTIONNAIRE', 'ADMINISTRATEUR'], true) ? ['PAYEE', 'ANNULEE'] : [],
            default => [],
        };
        if ($oldStatus === 'EN_COURS' && in_array($role, ['GESTIONNAIRE', 'ADMINISTRATEUR'], true)) {
            $allowed[] = 'ANNULEE';
        }
        if (!in_array($status, $allowed, true) || $status === $oldStatus) {
            return false;
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("UPDATE " . TableNames::ORDER . " SET status = :status WHERE id = :id");
            $ok = $stmt->execute([':status' => $status, ':id' => $orderId]);
            if (!$ok) {
                $this->db->rollBack();
                return false;
            }
            $history = $this->db->prepare(
                "INSERT INTO " . TableNames::ORDER_STATUS_HISTORY . "
                 (order_id, old_status, new_status, changed_by)
                 VALUES (:order_id, :old_status, :new_status, :changed_by)"
            );
            $historyOk = $history->execute([
                ':order_id'   => $orderId,
                ':old_status' => $oldStatus,
                ':new_status' => $status,
                ':changed_by' => $changedBy,
            ]);
            if (!$historyOk) {
                $this->db->rollBack();
                return false;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }

        // Libère la table si aucune autre commande active n'est rattachée
        if (in_array($status, ['PAYEE', 'ANNULEE'], true)) {
            $tid = (int) $order['table_id'];
            $activeStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM " . TableNames::ORDER . "
                 WHERE table_id = :tid AND status IN ('EN_COURS', 'SERVIE') AND deleted_at IS NULL"
            );
            $activeStmt->execute([':tid' => $tid]);
            if ((int) $activeStmt->fetchColumn() === 0) {
                $this->db->prepare("UPDATE " . TableNames::TABLE . " SET status = 'LIBRE' WHERE id = :tid")
                    ->execute([':tid' => $tid]);
            }
        }
        return true;
    }

    public function statusHistory(int $orderId): array
    {
        $stmt = $this->db->prepare(
            "SELECT h.*, u.username
             FROM " . TableNames::ORDER_STATUS_HISTORY . " h
             LEFT JOIN " . TableNames::USER . " u ON u.id = h.changed_by
             WHERE h.order_id = :order_id
             ORDER BY h.changed_at ASC, h.id ASC"
        );
        $stmt->execute([':order_id' => $orderId]);
        return $stmt->fetchAll() ?: [];
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::ORDER . " SET deleted_at = :now WHERE id = :id");
        return $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::ORDER . " SET deleted_at = NULL WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function forceDelete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM " . TableNames::ORDER . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function listTrashed(): array
    {
        $sql = "SELECT o.*, t.code AS table_code
                FROM " . TableNames::ORDER . " o
                INNER JOIN " . TableNames::TABLE . " t ON t.id = o.table_id
                WHERE o.deleted_at IS NOT NULL
                ORDER BY o.deleted_at DESC";
        return $this->db->query($sql)->fetchAll() ?: [];
    }

    /**
     * KPIs et séries pour le tableau de bord.
     */
    public function getDashboardStats(int $days = 7): array
    {
        $todayOrders = (int) $this->db->query(
            "SELECT COUNT(*) FROM " . TableNames::ORDER . " WHERE DATE(created_at) = DATE('now', 'localtime') AND deleted_at IS NULL"
        )->fetchColumn();

        $todayRevenue = (float) $this->db->query(
            "SELECT COALESCE(SUM(total_amount), 0) FROM " . TableNames::ORDER . "
             WHERE DATE(created_at) = DATE('now', 'localtime') AND status IN ('SERVIE', 'PAYEE') AND deleted_at IS NULL"
        )->fetchColumn();

        $activeOrders = (int) $this->db->query(
            "SELECT COUNT(*) FROM " . TableNames::ORDER . " WHERE status IN ('EN_COURS', 'SERVIE') AND deleted_at IS NULL"
        )->fetchColumn();

        $occupiedTables = (int) $this->db->query(
            "SELECT COUNT(*) FROM " . TableNames::TABLE . " WHERE status = 'OCCUPEE'"
        )->fetchColumn();

        $totalTables = (int) $this->db->query("SELECT COUNT(*) FROM " . TableNames::TABLE)->fetchColumn();

        // Chiffre d'affaires par jour sur N jours
        $stmt = $this->db->prepare(
            "SELECT DATE(created_at) AS day, COALESCE(SUM(total_amount), 0) AS revenue, COUNT(*) AS orders_count
             FROM " . TableNames::ORDER . "
             WHERE DATE(created_at) >= DATE('now', 'localtime', :days_offset)
               AND status <> 'ANNULEE'
               AND deleted_at IS NULL
             GROUP BY DATE(created_at)
             ORDER BY day ASC"
        );
        $stmt->execute([':days_offset' => '-' . max(1, $days - 1) . ' days']);
        $dailyRows = $stmt->fetchAll() ?: [];

        // Top plats commandés
        $topProducts = $this->db->query(
            "SELECT p.name, SUM(ol.quantity) AS total_qty, SUM(ol.subtotal) AS total_sales
             FROM " . TableNames::ORDER_LINE . " ol
             INNER JOIN " . TableNames::ORDER . " o ON o.id = ol.order_id
             INNER JOIN " . TableNames::PRODUCT . " p ON p.id = ol.product_id
             WHERE o.status <> 'ANNULEE' AND o.deleted_at IS NULL
             GROUP BY p.id, p.name
             ORDER BY total_qty DESC
             LIMIT 5"
        )->fetchAll() ?: [];

        // Répartition par catégorie
        $byCategory = $this->db->query(
            "SELECT c.name, COALESCE(SUM(ol.subtotal), 0) AS revenue
             FROM " . TableNames::CATEGORY . " c
             LEFT JOIN " . TableNames::PRODUCT . " p ON p.category_id = c.id
             LEFT JOIN " . TableNames::ORDER_LINE . " ol ON ol.product_id = p.id
             LEFT JOIN " . TableNames::ORDER . " o ON o.id = ol.order_id AND o.status <> 'ANNULEE' AND o.deleted_at IS NULL
             GROUP BY c.id, c.name
             ORDER BY revenue DESC"
        )->fetchAll() ?: [];

        // Dernières commandes
        $recentOrders = $this->db->query(
            "SELECT o.*, t.code AS table_code, c.name AS customer_name
             FROM " . TableNames::ORDER . " o
             INNER JOIN " . TableNames::TABLE . " t ON t.id = o.table_id
             LEFT JOIN " . TableNames::CUSTOMER . " c ON c.id = o.customer_id
             WHERE o.deleted_at IS NULL
             ORDER BY o.created_at DESC
             LIMIT 6"
        )->fetchAll() ?: [];

        $lowStockCount = (int) $this->db->query(
            "SELECT COUNT(*) FROM " . TableNames::PRODUCT . "
             WHERE is_deleted = 0 AND stock_qty <= 5"
        )->fetchColumn();

        $overdueOrders = (int) $this->db->query(
            "SELECT COUNT(*) FROM " . TableNames::ORDER . "
             WHERE deleted_at IS NULL
               AND status IN ('EN_COURS', 'SERVIE')
               AND created_at <= DATETIME('now', 'localtime', '-45 minutes')"
        )->fetchColumn();

        return [
            'today_orders'    => $todayOrders,
            'today_revenue'   => $todayRevenue,
            'active_orders'   => $activeOrders,
            'occupied_tables' => $occupiedTables,
            'total_tables'    => $totalTables,
            'low_stock_count' => $lowStockCount,
            'overdue_orders'  => $overdueOrders,
            'daily_series'    => $dailyRows,
            'top_products'    => $topProducts,
            'by_category'     => $byCategory,
            'recent_orders'   => $recentOrders,
        ];
    }
}
