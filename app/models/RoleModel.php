<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;

class RoleModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(bool $includeVisitor = false): array
    {
        $sql = "SELECT id, label, description FROM " . TableNames::ROLE;
        if (!$includeVisitor) {
            $sql .= " WHERE label <> 'VISITEUR'";
        }
        $sql .= " ORDER BY id ASC";
        return $this->db->query($sql)->fetchAll() ?: [];
    }

    public function findByLabel(string $label): ?array
    {
        $stmt = $this->db->prepare("SELECT id, label, description FROM " . TableNames::ROLE . " WHERE label = :label LIMIT 1");
        $stmt->execute([':label' => strtoupper(trim($label))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
