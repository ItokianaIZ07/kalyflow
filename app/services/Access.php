<?php
declare(strict_types=1);

namespace app\services;

/**
 * Contrôle d'accès basé sur les 4 rôles KalyFlow :
 * VISITEUR, UTILISATEUR, GESTIONNAIRE, ADMINISTRATEUR.
 */
class Access
{
    public const VISITOR_ROLE = 'VISITEUR';
    public const USER_ROLE    = 'UTILISATEUR';
    public const MANAGER_ROLE = 'GESTIONNAIRE';
    public const ADMIN_ROLE   = 'ADMINISTRATEUR';

    public const STAFF_ROLES   = ['UTILISATEUR', 'GESTIONNAIRE', 'ADMINISTRATEUR'];
    public const MANAGER_ROLES = ['GESTIONNAIRE', 'ADMINISTRATEUR'];

    public static function role(?array $user): string
    {
        if ($user === null || $user === []) {
            return self::VISITOR_ROLE;
        }
        return strtoupper((string) ($user['role_label'] ?? ($user['role'] ?? self::VISITOR_ROLE)));
    }

    public static function isAuthenticated(?array $user): bool
    {
        return $user !== null && !empty($user['id']) && self::role($user) !== self::VISITOR_ROLE;
    }

    public static function isAdmin(?array $user): bool
    {
        return $user !== null && self::role($user) === self::ADMIN_ROLE;
    }

    public static function isManagerOrAdmin(?array $user): bool
    {
        return $user !== null && in_array(self::role($user), self::MANAGER_ROLES, true);
    }

    public static function isStaff(?array $user): bool
    {
        return $user !== null && in_array(self::role($user), self::STAFF_ROLES, true);
    }
}
