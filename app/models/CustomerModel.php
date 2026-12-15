<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;

class CustomerModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function allActive(): array
    {
        $sql = "SELECT id, name, nickname, phone FROM " . TableNames::CUSTOMER . " WHERE deleted_at IS NULL ORDER BY name ASC";
        return $this->db->query($sql)->fetchAll() ?: [];
    }

    public function paginate(string $search = '', string $sort = 'recent', int $page = 1, int $perPage = 12): array
    {
        $where = ['c.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $where[] = "(c.name LIKE :q1 OR c.nickname LIKE :q2 OR c.phone LIKE :q3)";
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $orderBy = match ($sort) {
            'name_asc'  => 'c.name ASC',
            'name_desc' => 'c.name DESC',
            'orders'    => 'order_count DESC, c.name ASC',
            default     => 'c.id DESC',
        };

        $whereSql = implode(' AND ', $where);
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM " . TableNames::CUSTOMER . " c WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT c.*, COUNT(o.id) AS order_count, COALESCE(SUM(CASE WHEN o.status = 'PAYEE' THEN o.total_amount ELSE 0 END), 0) AS total_spent
                FROM " . TableNames::CUSTOMER . " c
                LEFT JOIN " . TableNames::ORDER . " o ON o.customer_id = c.id AND o.deleted_at IS NULL
                WHERE {$whereSql}
                GROUP BY c.id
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

    public function findById(int $id, bool $includeDeleted = false): ?array
    {
        $sql = "SELECT * FROM " . TableNames::CUSTOMER . " WHERE id = :id";
        if (!$includeDeleted) {
            $sql .= " AND deleted_at IS NULL";
        }
        $stmt = $this->db->prepare($sql . " LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getOrders(int $customerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT o.*, t.code AS table_code, t.name AS table_name
             FROM " . TableNames::ORDER . " o
             INNER JOIN " . TableNames::TABLE . " t ON t.id = o.table_id
             WHERE o.customer_id = :cid AND o.deleted_at IS NULL
             ORDER BY o.created_at DESC"
        );
        $stmt->execute([':cid' => $customerId]);
        return $stmt->fetchAll() ?: [];
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO " . TableNames::CUSTOMER . " (name, nickname, phone, notes)
             VALUES (:name, :nickname, :phone, :notes)"
        );
        $stmt->execute([
            ':name'     => trim((string) $data['name']),
            ':nickname' => ($data['nickname'] ?? '') !== '' ? trim((string) $data['nickname']) : null,
            ':phone'    => ($data['phone'] ?? '') !== '' ? trim((string) $data['phone']) : null,
            ':notes'    => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::CUSTOMER . "
             SET name = :name, nickname = :nickname, phone = :phone, notes = :notes
             WHERE id = :id AND deleted_at IS NULL"
        );
        return $stmt->execute([
            ':name'     => trim((string) $data['name']),
            ':nickname' => ($data['nickname'] ?? '') !== '' ? trim((string) $data['nickname']) : null,
            ':phone'    => ($data['phone'] ?? '') !== '' ? trim((string) $data['phone']) : null,
            ':notes'    => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
            ':id'       => $id,
        ]);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::CUSTOMER . " SET deleted_at = :now WHERE id = :id");
        return $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::CUSTOMER . " SET deleted_at = NULL WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function forceDelete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM " . TableNames::CUSTOMER . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function listTrashed(): array
    {
        return $this->db->query("SELECT * FROM " . TableNames::CUSTOMER . " WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC")->fetchAll() ?: [];
    }
}
