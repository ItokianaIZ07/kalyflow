<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;

class TableModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function allWithActiveOrders(?string $statusFilter = null): array
    {
        $where = '1=1';
        $params = [];
        if ($statusFilter !== null && in_array($statusFilter, ['LIBRE', 'OCCUPEE', 'RESERVEE'], true)) {
            $where = 't.status = :status';
            $params[':status'] = $statusFilter;
        }

        $sql = "SELECT t.*,
                       COUNT(CASE WHEN o.status IN ('EN_COURS', 'SERVIE') AND o.deleted_at IS NULL THEN 1 END) AS active_orders_count,
                       COALESCE(SUM(CASE WHEN o.status IN ('EN_COURS', 'SERVIE') AND o.deleted_at IS NULL THEN o.total_amount ELSE 0 END), 0) AS active_total
                FROM " . TableNames::TABLE . " t
                LEFT JOIN " . TableNames::ORDER . " o ON o.table_id = t.id
                WHERE {$where}
                GROUP BY t.id
                ORDER BY t.code ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM " . TableNames::TABLE . " WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM " . TableNames::TABLE . " WHERE code = :code";
        $params = [':code' => strtoupper(trim($code))];
        if ($excludeId !== null) {
            $sql .= " AND id <> :id";
            $params[':id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO " . TableNames::TABLE . " (code, name, capacity, status)
             VALUES (:code, :name, :capacity, :status)"
        );
        $stmt->execute([
            ':code'     => strtoupper(trim((string) $data['code'])),
            ':name'     => trim((string) $data['name']),
            ':capacity' => max(1, (int) ($data['capacity'] ?? 4)),
            ':status'   => in_array($data['status'] ?? '', ['LIBRE', 'OCCUPEE', 'RESERVEE'], true) ? $data['status'] : 'LIBRE',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::TABLE . "
             SET code = :code, name = :name, capacity = :capacity, status = :status
             WHERE id = :id"
        );
        return $stmt->execute([
            ':code'     => strtoupper(trim((string) $data['code'])),
            ':name'     => trim((string) $data['name']),
            ':capacity' => max(1, (int) ($data['capacity'] ?? 4)),
            ':status'   => in_array($data['status'] ?? '', ['LIBRE', 'OCCUPEE', 'RESERVEE'], true) ? $data['status'] : 'LIBRE',
            ':id'       => $id,
        ]);
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['LIBRE', 'OCCUPEE', 'RESERVEE'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE " . TableNames::TABLE . " SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    public function hasOrders(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM " . TableNames::ORDER . " WHERE table_id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function delete(int $id): bool
    {
        if ($this->hasOrders($id)) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM " . TableNames::TABLE . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
