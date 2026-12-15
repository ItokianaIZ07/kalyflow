<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;

class CategoryModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function allWithCounts(): array
    {
        $sql = "SELECT c.*, COUNT(CASE WHEN p.is_deleted = 0 THEN 1 END) AS product_count
                FROM " . TableNames::CATEGORY . " c
                LEFT JOIN " . TableNames::PRODUCT . " p ON p.category_id = c.id
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.name ASC";
        return $this->db->query($sql)->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM " . TableNames::CATEGORY . " WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO " . TableNames::CATEGORY . " (name, description, sort_order)
             VALUES (:name, :description, :sort_order)"
        );
        $stmt->execute([
            ':name'        => trim((string) $data['name']),
            ':description' => ($data['description'] ?? '') !== '' ? trim((string) $data['description']) : null,
            ':sort_order'  => (int) ($data['sort_order'] ?? 0),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::CATEGORY . "
             SET name = :name, description = :description, sort_order = :sort_order
             WHERE id = :id"
        );
        return $stmt->execute([
            ':name'        => trim((string) $data['name']),
            ':description' => ($data['description'] ?? '') !== '' ? trim((string) $data['description']) : null,
            ':sort_order'  => (int) ($data['sort_order'] ?? 0),
            ':id'          => $id,
        ]);
    }

    public function hasProducts(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM " . TableNames::PRODUCT . " WHERE category_id = :id AND is_deleted = 0 LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function delete(int $id): bool
    {
        if ($this->hasProducts($id)) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM " . TableNames::CATEGORY . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
