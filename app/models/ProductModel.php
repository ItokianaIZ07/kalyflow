<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;

class ProductModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function allAvailable(): array
    {
        $sql = "SELECT p.*, c.name AS category_name
                FROM " . TableNames::PRODUCT . " p
                INNER JOIN " . TableNames::CATEGORY . " c ON c.id = p.category_id
                WHERE p.is_deleted = 0 AND p.is_available = 1 AND p.stock_qty > 0
                ORDER BY c.sort_order ASC, p.name ASC";
        return $this->db->query($sql)->fetchAll() ?: [];
    }

    public function paginate(
        string $search = '',
        ?int $categoryId = null,
        string $availability = '',
        string $sort = 'category',
        int $page = 1,
        int $perPage = 9
    ): array {
        $where = ['p.is_deleted = 0'];
        $params = [];

        if ($search !== '') {
            $where[] = "(p.name LIKE :q1 OR p.description LIKE :q2 OR c.name LIKE :q3)";
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if ($categoryId !== null && $categoryId > 0) {
            $where[] = "p.category_id = :cat_id";
            $params[':cat_id'] = $categoryId;
        }
        if ($availability === 'available') {
            $where[] = "p.is_available = 1 AND p.stock_qty > 0";
        } elseif ($availability === 'unavailable') {
            $where[] = "(p.is_available = 0 OR p.stock_qty <= 0)";
        } elseif ($availability === 'low') {
            $where[] = "p.is_available = 1 AND p.stock_qty <= 5";
        }

        $orderBy = match ($sort) {
            'price_asc'  => 'p.unit_price ASC, p.name ASC',
            'price_desc' => 'p.unit_price DESC, p.name ASC',
            'name_asc'   => 'p.name ASC',
            default      => 'c.sort_order ASC, p.name ASC',
        };

        $whereSql = implode(' AND ', $where);
        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM " . TableNames::PRODUCT . " p
             INNER JOIN " . TableNames::CATEGORY . " c ON c.id = p.category_id
             WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT p.*, c.name AS category_name
                FROM " . TableNames::PRODUCT . " p
                INNER JOIN " . TableNames::CATEGORY . " c ON c.id = p.category_id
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

    public function findById(int $id, bool $includeDeleted = false): ?array
    {
        $sql = "SELECT p.*, c.name AS category_name
                FROM " . TableNames::PRODUCT . " p
                INNER JOIN " . TableNames::CATEGORY . " c ON c.id = p.category_id
                WHERE p.id = :id";
        if (!$includeDeleted) {
            $sql .= " AND p.is_deleted = 0";
        }
        $stmt = $this->db->prepare($sql . " LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO " . TableNames::PRODUCT . " (category_id, name, description, unit_price, stock_qty, is_available)
             VALUES (:category_id, :name, :description, :unit_price, :stock_qty, :is_available)"
        );
        $stmt->execute([
            ':category_id'  => (int) $data['category_id'],
            ':name'         => trim((string) $data['name']),
            ':description'  => ($data['description'] ?? '') !== '' ? trim((string) $data['description']) : null,
            ':unit_price'   => max(0, (float) $data['unit_price']),
            ':stock_qty'    => max(0, (int) $data['stock_qty']),
            ':is_available' => !empty($data['is_available']) ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::PRODUCT . "
             SET category_id = :category_id, name = :name, description = :description,
                 unit_price = :unit_price, stock_qty = :stock_qty, is_available = :is_available
             WHERE id = :id AND is_deleted = 0"
        );
        return $stmt->execute([
            ':category_id'  => (int) $data['category_id'],
            ':name'         => trim((string) $data['name']),
            ':description'  => ($data['description'] ?? '') !== '' ? trim((string) $data['description']) : null,
            ':unit_price'   => max(0, (float) $data['unit_price']),
            ':stock_qty'    => max(0, (int) $data['stock_qty']),
            ':is_available' => !empty($data['is_available']) ? 1 : 0,
            ':id'           => $id,
        ]);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::PRODUCT . " SET is_deleted = 1, deleted_at = :now WHERE id = :id"
        );
        return $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::PRODUCT . " SET is_deleted = 0, deleted_at = NULL WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    public function forceDelete(int $id): bool
    {
        $check = $this->db->prepare("SELECT 1 FROM " . TableNames::ORDER_LINE . " WHERE product_id = :id LIMIT 1");
        $check->execute([':id' => $id]);
        if ($check->fetchColumn() !== false) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM " . TableNames::PRODUCT . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function listTrashed(): array
    {
        $sql = "SELECT p.*, c.name AS category_name
                FROM " . TableNames::PRODUCT . " p
                INNER JOIN " . TableNames::CATEGORY . " c ON c.id = p.category_id
                WHERE p.is_deleted = 1
                ORDER BY p.deleted_at DESC";
        return $this->db->query($sql)->fetchAll() ?: [];
    }
}
