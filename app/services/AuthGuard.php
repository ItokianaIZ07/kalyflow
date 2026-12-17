<?php
declare(strict_types=1);

namespace app\services;

use app\models\UserModel;
use Flight;
use PDO;

class AuthGuard
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private static function normalize(array $user): array
    {
        $user['role'] = $user['role_label'] ?? ($user['role'] ?? '');
        return $user;
    }

    public static function currentUser(PDO $db, bool $refreshFromDb = true): ?array
    {
        self::startSession();

        $userConnected = $_SESSION['user'] ?? null;
        if ($userConnected === null) {
            return null;
        }

        $userId = $userConnected['id'] ?? null;
        if (!is_int($userId) && !ctype_digit((string) $userId)) {
            return null;
        }
        $userId = (int) $userId;

        if ($refreshFromDb) {
            $user = (new UserModel($db))->getById($userId);
            if (!$user || (int) $user['is_active'] !== 1) {
                unset($_SESSION['user']);
                return null;
            }
            $user = self::normalize($user);
            $_SESSION['user'] = $user;
            return $user;
        }

        return self::normalize($userConnected);
    }

    public static function requireAuth(PDO $db): array
    {
        $user = self::currentUser($db, true);
        if (!$user) {
            IntendedActionService::captureFromRequest();
            $_SESSION['flash_info'] = 'Connectez-vous pour poursuivre votre action.';
            Flight::redirect('/login');
            Flight::halt();
        }
        return $user;
    }

    public static function requireRole(PDO $db, string ...$allowedRoles): array
    {
        $user = self::requireAuth($db);
        $role = strtoupper((string) ($user['role_label'] ?? ''));

        if (!in_array($role, array_map('strtoupper', $allowedRoles), true)) {
            self::deny();
        }
        return $user;
    }

    public static function requireManagerOrAdmin(PDO $db): array
    {
        $user = self::requireVerified($db);
        if (!Access::isManagerOrAdmin($user)) {
            self::deny();
        }
        return $user;
    }

    public static function requireAdmin(PDO $db): array
    {
        $user = self::requireVerified($db);
        if (!Access::isAdmin($user)) {
            self::deny();
        }
        return $user;
    }

    public static function requireVerified(PDO $db): array
    {
        $user = self::requireAuth($db);
        if (empty($user['email_verified_at'])) {
            $_SESSION['flash_error'] = 'Vérifiez votre adresse e-mail avant cette action.';
            Flight::redirect('/profile');
            Flight::halt();
        }
        return $user;
    }

    private static function deny(): void
    {
        $_SESSION['flash_error'] = "Accès refusé : vous n'avez pas les droits nécessaires pour cette action.";
        Flight::redirect('/dashboard');
        Flight::halt();
    }
}
