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
                       u.id_role, r.label AS role_label, u.is_active, u.email_verified_at,
                       u.pending_email, u.created_at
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

    public function getPreferences(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT user_id, language, notifications
             FROM user_preferences WHERE user_id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: ['user_id' => $userId, 'language' => 'fr', 'notifications' => 1];
    }

    public function savePreferences(int $userId, string $language, bool $notifications): bool
    {
        if (!in_array($language, ['fr', 'mg'], true)) {
            $language = 'fr';
        }
        $stmt = $this->db->prepare(
            "INSERT INTO user_preferences (user_id, language, notifications, updated_at)
             VALUES (:user_id, :language, :notifications, CURRENT_TIMESTAMP)
             ON CONFLICT(user_id) DO UPDATE SET
                language = excluded.language,
                notifications = excluded.notifications,
                updated_at = CURRENT_TIMESTAMP"
        );
        return $stmt->execute([
            ':user_id' => $userId,
            ':language' => $language,
            ':notifications' => $notifications ? 1 : 0,
        ]);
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
                    (username, email, password, first_name, last_name, phone, id_role, is_active,
                     email_verified_at)
                 VALUES
                    (:username, :email, :password, :first_name, :last_name, :phone, :id_role, :is_active,
                     NULL)"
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
        $current = $this->getById($userId);
        if (!$current) {
            return false;
        }
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET first_name = :first_name, last_name = :last_name, phone = :phone
             WHERE id = :id"
        );
        $ok = $stmt->execute([
            ':first_name' => trim($firstName),
            ':last_name'  => trim($lastName),
            ':phone'      => ($phone !== null && trim($phone) !== '') ? trim($phone) : null,
            ':id'         => $userId,
        ]);
        if (!$ok) {
            return false;
        }
        return true;
    }

    public function createEmailVerificationToken(int $userId): ?string
    {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET email_verification_token = :token,
                 email_verification_expires_at = :expires
             WHERE id = :id"
        );
        $ok = $stmt->execute([
            ':token'   => hash('sha256', $token),
            ':expires' => $expires,
            ':id'      => $userId,
        ]);
        return $ok ? $token : null;
    }

    public function resendEmailVerification(int $userId): ?string
    {
        $stmt = $this->db->prepare(
            "SELECT email_verified_at FROM " . TableNames::USER . " WHERE id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $userId]);
        $verifiedAt = $stmt->fetchColumn();
        if ($verifiedAt !== false && $verifiedAt !== null) {
            return null;
        }
        return $this->createEmailVerificationToken($userId);
    }

    public function verifyEmailToken(string $token): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET email_verified_at = :now,
                 email_verification_token = NULL,
                 email_verification_expires_at = NULL
             WHERE email_verification_token = :token
               AND email_verification_expires_at >= :now
               AND email_verified_at IS NULL"
        );
        $ok = $stmt->execute([
            ':token' => hash('sha256', $token),
            ':now'   => date('Y-m-d H:i:s'),
        ]);
        return $ok && $stmt->rowCount() === 1;
    }

    public function requestEmailChange(int $userId, string $email): ?string
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $this->existsByEmail($email, $userId)) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET pending_email = :email,
                 pending_email_verification_token = :token,
                 pending_email_expires_at = :expires
             WHERE id = :id"
        );
        $ok = $stmt->execute([
            ':email'   => $email,
            ':token'   => hash('sha256', $token),
            ':expires' => date('Y-m-d H:i:s', time() + 3600),
            ':id'      => $userId,
        ]);
        return $ok ? $token : null;
    }

    public function confirmPendingEmail(string $token): bool
    {
        $stmt = $this->db->prepare(
            "SELECT id, pending_email FROM " . TableNames::USER . "
             WHERE pending_email_verification_token = :token
               AND pending_email_expires_at >= :now
               AND pending_email IS NOT NULL LIMIT 1"
        );
        $stmt->execute([
            ':token' => hash('sha256', $token),
            ':now'   => date('Y-m-d H:i:s'),
        ]);
        $user = $stmt->fetch();
        if (!$user || $this->existsByEmail((string) $user['pending_email'], (int) $user['id'])) {
            return false;
        }
        $update = $this->db->prepare(
            "UPDATE " . TableNames::USER . "
             SET email = :email,
                 pending_email = NULL,
                 pending_email_verification_token = NULL,
                 pending_email_expires_at = NULL,
                 email_verified_at = :now
             WHERE id = :id"
        );
        return $update->execute([
            ':email' => (string) $user['pending_email'],
            ':now'   => date('Y-m-d H:i:s'),
            ':id'    => (int) $user['id'],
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
