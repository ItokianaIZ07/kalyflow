<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;

class AuditLogModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function log(?int $userId, string $action, string $entityType, ?int $entityId = null, string $details = ''): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO " . TableNames::AUDIT_LOG . " (user_id, action, entity_type, entity_id, details)
             VALUES (:user_id, :action, :entity_type, :entity_id, :details)"
        );
        $stmt->execute([
            ':user_id'     => $userId,
            ':action'      => strtoupper(trim($action)),
            ':entity_type' => strtolower(trim($entityType)),
            ':entity_id'   => $entityId,
            ':details'     => trim($details) !== '' ? trim($details) : null,
        ]);
    }

    public function paginate(string $search = '', string $entityType = '', string $date = '', int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];

        if ($search !== '') {
            $where[] = "(a.action LIKE :q1 OR a.details LIKE :q2 OR u.username LIKE :q3)";
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if ($entityType !== '') {
            $where[] = "a.entity_type = :etype";
            $params[':etype'] = $entityType;
        }
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $where[] = "DATE(a.created_at) = :date";
            $params[':date'] = $date;
        }

        $whereSql = implode(' AND ', $where);
        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM " . TableNames::AUDIT_LOG . " a
             LEFT JOIN " . TableNames::USER . " u ON u.id = a.user_id
             WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT a.*, u.username, u.first_name, u.last_name
                FROM " . TableNames::AUDIT_LOG . " a
                LEFT JOIN " . TableNames::USER . " u ON u.id = a.user_id
                WHERE {$whereSql}
                ORDER BY a.created_at DESC, a.id DESC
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
}
