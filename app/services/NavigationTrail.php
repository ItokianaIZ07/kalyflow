<?php
declare(strict_types=1);

namespace app\services;

class NavigationTrail
{
    private const SESSION_KEY = 'nav_trail';
    private const MAX_ITEMS = 6;

    private const IGNORED_PATHS = [
        '/login',
        '/logout',
        '/register',
        '/forgot-password',
        '/reset-password',
    ];

    private const LABELS = [
        '/'                 => 'Accueil',
        '/menu'             => 'Carte des plats',
        '/tables'           => 'Tables',
        '/dashboard'        => 'Tableau de bord',
        '/profile'          => 'Mon profil',
        '/orders'           => 'Commandes',
        '/orders/create'    => 'Nouvelle commande',
        '/customers'        => 'Clients',
        '/customers/create' => 'Nouveau client',
        '/catalog/create'   => 'Nouveau plat',
        '/categories'       => 'Catégories',
        '/tables/create'    => 'Nouvelle table',
        '/admin/users'      => 'Utilisateurs',
        '/admin/users/create' => 'Nouvel utilisateur',
        '/admin/trash'      => 'Corbeille',
        '/admin/audit'      => 'Journal d\'audit',
    ];

    public static function record(string $requestUri, string $method = 'GET', ?string $currentTitle = null): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        if (strtoupper($method) !== 'GET' || $isAjax) {
            return;
        }

        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        if ($path === '/' || in_array($path, self::IGNORED_PATHS, true)) {
            return;
        }

        $query = parse_url($requestUri, PHP_URL_QUERY);
        $fullUrl = $path . ($query ? '?' . $query : '');
        $label = self::resolveLabel($path, $currentTitle);

        $trail = $_SESSION[self::SESSION_KEY] ?? [];

        foreach ($trail as $index => $item) {
            if (($item['path'] ?? '') === $path) {
                $trail = array_slice($trail, 0, $index);
                break;
            }
        }

        if ($path === '/dashboard' || $path === '/menu') {
            $trail = [];
        }

        $trail[] = [
            'path'  => $path,
            'url'   => $fullUrl,
            'label' => $label,
        ];

        if (count($trail) > self::MAX_ITEMS) {
            $trail = array_slice($trail, -self::MAX_ITEMS);
        }

        $_SESSION[self::SESSION_KEY] = array_values($trail);
    }

    public static function getTrail(?string $lastLabelOverride = null): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $trail = $_SESSION[self::SESSION_KEY] ?? [];
        if (empty($trail)) {
            return [['label' => 'Accueil', 'url' => '/']];
        }

        if ($lastLabelOverride !== null && $lastLabelOverride !== '') {
            $lastIdx = count($trail) - 1;
            $trail[$lastIdx]['label'] = $lastLabelOverride;
        }

        return $trail;
    }

    private static function resolveLabel(string $path, ?string $currentTitle): string
    {
        if ($currentTitle !== null && trim($currentTitle) !== '') {
            return trim($currentTitle);
        }

        if (isset(self::LABELS[$path])) {
            return self::LABELS[$path];
        }

        if (preg_match('#^/([a-z/]+)/([0-9]+)/edit$#', $path, $m)) {
            return 'Modifier #' . $m[2];
        }

        if (preg_match('#^/([a-z/]+)/([0-9]+)$#', $path, $m)) {
            return 'Détail #' . $m[2];
        }

        $lastSegment = basename($path);
        return $lastSegment !== '' ? ucfirst($lastSegment) : 'Page';
    }
}
