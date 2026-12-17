<?php
declare(strict_types=1);

namespace app\models;

use app\services\TableNames;
use PDO;
use PDOException;

class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function baseSelect(): string
    {
        return "SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.phone,
                       u.id_role, r.label AS role_label, u.is_active, u.created_at
                FROM " . TableNames::USER . " u
                INNER JOIN " . TableNames::ROLE . " r ON r.id = u.id_role";
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare($this->baseSelect() . " WHERE u.id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByUsername(string $username, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM " . TableNames::USER . " WHERE username = :username";
        $params = [':username' => trim($username)];
        if ($excludeId !== null) {
            $sql .= " AND id <> :id";
            $params[':id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function existsByEmail(string $email, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM " . TableNames::USER . " WHERE email = :email";
        $params = [':email' => trim($email)];
        if ($excludeId !== null) {
            $sql .= " AND id <> :id";
            $params[':id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function save(
        string $username,
        string $email,
        string $password,
        string $firstName,
        string $lastName,
        ?string $phone = null,
        ?int $idRole = null,
        bool $active = true
    ): int|false {
        if ($this->existsByUsername($username) || $this->existsByEmail($email)) {
            return false;
        }

        if ($idRole === null) {
            $roleStmt = $this->db->prepare("SELECT id FROM " . TableNames::ROLE . " WHERE label = 'UTILISATEUR' LIMIT 1");
            $roleStmt->execute();
            $roleId = $roleStmt->fetchColumn();
            if ($roleId === false) {
                return false;
            }
            $idRole = (int) $roleId;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . TableNames::USER . "
                    (username, email, password, first_name, last_name, phone, id_role, is_active)
                 VALUES
                    (:username, :email, :password, :first_name, :last_name, :phone, :id_role, :is_active)"
            );
            $stmt->execute([
                ':username'   => trim($username),
                ':email'      => trim($email),
                ':password'   => password_hash($password, PASSWORD_DEFAULT),
                ':first_name' => trim($firstName),
                ':last_name'  => trim($lastName),
                ':phone'      => ($phone !== null && trim($phone) !== '') ? trim($phone) : null,
                ':id_role'    => $idRole,
                ':is_active'  => $active ? 1 : 0,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function verifyCredentials(string $identifier, string $password): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.email, u.password, u.first_name, u.last_name, u.phone,
                    u.id_role, r.label AS role_label, u.is_active
             FROM " . TableNames::USER . " u
             INNER JOIN " . TableNames::ROLE . " r ON r.id = u.id_role
             WHERE (u.username = :identifier OR u.email = :identifier2)
             LIMIT 1"
        );
        $clean = trim($identifier);
        $stmt->execute([':identifier' => $clean, ':identifier2' => $clean]);
        $user = $stmt->fetch();

        if (!$user || (int) $user['is_active'] !== 1 || !password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function verifyCurrentPassword(int $userId, string $plainPassword): bool
    {
        $stmt = $this->db->prepare("SELECT password FROM " . TableNames::USER . " WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify($plainPassword, $hash);
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::USER . " SET password = :password WHERE id = :id");
        return $stmt->execute([
            ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id'       => $userId,
        ]);
    }

    public function updateProfile(int $userId, string $email, string $firstName, string $lastName, ?string $phone): bool
    {
        if ($this->existsByEmail($email, $userId)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET email = :email, first_name = :first_name, last_name = :last_name, phone = :phone
             WHERE id = :id"
        );
        return $stmt->execute([
            ':email'      => trim($email),
            ':first_name' => trim($firstName),
            ':last_name'  => trim($lastName),
            ':phone'      => ($phone !== null && trim($phone) !== '') ? trim($phone) : null,
            ':id'         => $userId,
        ]);
    }

    public function adminUpdate(int $userId, array $data): bool
    {
        if ($this->existsByUsername($data['username'], $userId) || $this->existsByEmail($data['email'], $userId)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET username = :username, email = :email, first_name = :first_name, last_name = :last_name,
                 phone = :phone, id_role = :id_role, is_active = :is_active
             WHERE id = :id"
        );
        return $stmt->execute([
            ':username'   => trim($data['username']),
            ':email'      => trim($data['email']),
            ':first_name' => trim($data['first_name']),
            ':last_name'  => trim($data['last_name']),
            ':phone'      => ($data['phone'] ?? '') !== '' ? trim((string) $data['phone']) : null,
            ':id_role'    => (int) $data['id_role'],
            ':is_active'  => !empty($data['is_active']) ? 1 : 0,
            ':id'         => $userId,
        ]);
    }

    public function toggleActive(int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE " . TableNames::USER . " SET is_active = 1 - is_active WHERE id = :id");
        return $stmt->execute([':id' => $userId]);
    }

    public function paginate(string $search = '', ?int $roleId = null, int $page = 1, int $perPage = 12): array
    {
        $where = ['1=1'];
        $params = [];
        if ($search !== '') {
            $where[] = "(u.username LIKE :q1 OR u.email LIKE :q2 OR u.first_name LIKE :q3 OR u.last_name LIKE :q4)";
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        if ($roleId !== null && $roleId > 0) {
            $where[] = "u.id_role = :role_id";
            $params[':role_id'] = $roleId;
        }
        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM " . TableNames::USER . " u WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = $this->baseSelect() . " WHERE {$whereSql} ORDER BY u.id DESC LIMIT {$perPage} OFFSET {$offset}";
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

    public function createPasswordResetToken(string $email): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT id, reset_request_count, reset_requested_at
             FROM " . TableNames::USER . "
             WHERE email = :email AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $now = time();
        $windowStart = strtotime((string) ($user['reset_requested_at'] ?? ''));
        $count = (int) ($user['reset_request_count'] ?? 0);
        if ($windowStart === false || $now - $windowStart >= 900) {
            $count = 0;
            $windowStart = $now;
        }
        if ($count >= 5) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $upd = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET reset_token = :token, reset_expires_at = :exp,
                 reset_request_count = :count, reset_requested_at = :window_start
             WHERE id = :id"
        );
        $upd->execute([
            ':token'        => hash('sha256', $token),
            ':exp'          => $expires,
            ':count'        => $count + 1,
            ':window_start' => date('Y-m-d H:i:s', $windowStart),
            ':id'           => (int) $user['id'],
        ]);
        return $token;
    }

    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, email, first_name, last_name FROM " . TableNames::USER . "
             WHERE reset_token = :token AND reset_expires_at >= :now AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([':token' => hash('sha256', $token), ':now' => date('Y-m-d H:i:s')]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function resetPasswordWithToken(string $token, string $newPassword): bool
    {
        $user = $this->findByResetToken($token);
        if (!$user) {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET password = :pw, reset_token = NULL, reset_expires_at = NULL
             WHERE id = :id"
        );
        return $stmt->execute([
            ':pw' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id' => (int) $user['id'],
        ]);
    }
}
