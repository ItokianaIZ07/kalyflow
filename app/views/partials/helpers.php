<?php
declare(strict_types=1);

if (!function_exists('ui_h')) {
    function ui_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ui_first_upper')) {
    function ui_first_upper(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        return function_exists('mb_substr')
            ? mb_strtoupper(mb_substr($value, 0, 1))
            : strtoupper(substr($value, 0, 1));
    }
}

if (!function_exists('ui_icon')) {
    function ui_icon(string $name, string $class = ''): string
    {
        return '<svg class="' . ui_h(trim('icon ' . $class)) . '" aria-hidden="true" focusable="false"><use href="#i-' . ui_h($name) . '"></use></svg>';
    }
}

if (!function_exists('ui_user')) {
    function ui_user($currentUser = null): array
    {
        if (is_array($currentUser) && $currentUser !== []) {
            return $currentUser;
        }
        return is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : [];
    }
}

if (!function_exists('ui_is_authenticated')) {
    function ui_is_authenticated(array $user): bool
    {
        return !empty($user['id']) && \app\services\Access::isAuthenticated($user);
    }
}

if (!function_exists('ui_is_admin')) {
    function ui_is_admin(array $user): bool
    {
        return \app\services\Access::isAdmin($user ?: null);
    }
}

if (!function_exists('ui_is_manager')) {
    function ui_is_manager(array $user): bool
    {
        return \app\services\Access::isManagerOrAdmin($user ?: null);
    }
}

if (!function_exists('ui_initials')) {
    function ui_initials(array $user): string
    {
        $out = ui_first_upper((string) ($user['first_name'] ?? '')) . ui_first_upper((string) ($user['last_name'] ?? ''));
        return $out !== '' ? $out : 'V';
    }
}

if (!function_exists('ui_full_name')) {
    function ui_full_name(array $user): string
    {
        return trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
    }
}

if (!function_exists('ui_role_label')) {
    function ui_role_label(?string $role): string
    {
        static $map = [
            'VISITEUR'       => 'Visiteur',
            'UTILISATEUR'    => 'Serveur / Employé',
            'GESTIONNAIRE'   => 'Gestionnaire',
            'ADMINISTRATEUR' => 'Administrateur',
        ];
        $role = strtoupper((string) $role);
        return $map[$role] ?? 'Visiteur';
    }
}

if (!function_exists('ui_status_label')) {
    function ui_status_label(?string $status): string
    {
        static $map = [
            'LIBRE'      => 'Libre',
            'OCCUPEE'    => 'Occupée',
            'RESERVEE'   => 'Réservée',
            'EN_COURS'   => 'En cours',
            'SERVIE'     => 'Servie',
            'PAYEE'      => 'Payée',
            'ANNULEE'    => 'Annulée',
            'DISPONIBLE' => 'Disponible',
            'EPUISE'     => 'Épuisé',
        ];
        $status = strtoupper((string) $status);
        return $map[$status] ?? ucfirst(strtolower(str_replace('_', ' ', $status)));
    }
}

if (!function_exists('ui_tone')) {
    function ui_tone(string $status): string
    {
        $s = strtoupper($status);
        return match (true) {
            in_array($s, ['LIBRE', 'PAYEE', 'DISPONIBLE', 'ACTIF'], true) => 'success',
            in_array($s, ['OCCUPEE', 'RESERVEE', 'EN_COURS'], true) => 'warning',
            in_array($s, ['SERVIE'], true) => 'info',
            in_array($s, ['ANNULEE', 'EPUISE', 'INACTIF'], true) => 'danger',
            default => 'neutral',
        };
    }
}

if (!function_exists('ui_badge')) {
    function ui_badge(?string $status, ?string $label = null, ?string $tone = null): string
    {
        $status = (string) $status;
        $tone = $tone ?? ui_tone($status);
        return '<span class="badge badge-' . ui_h($tone) . '">' . ui_h($label ?? ui_status_label($status)) . '</span>';
    }
}

if (!function_exists('ui_date')) {
    function ui_date($value, bool $withTime = false): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '—';
        }
        $ts = strtotime($value);
        return $ts === false ? $value : date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $ts);
    }
}

if (!function_exists('ui_money')) {
    function ui_money($value): string
    {
        if ($value === null || $value === '') {
            return '0 Ar';
        }
        $n = (float) $value;
        $decimals = abs($n - round($n)) < 0.005 ? 0 : 2;
        return number_format($n, $decimals, ',', ' ') . ' Ar';
    }
}

if (!function_exists('ui_page_url')) {
    function ui_page_url(string $base, array $query, int $page): string
    {
        $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
        if ($page > 1) {
            $query['page'] = $page;
        } else {
            unset($query['page']);
        }
        return $base . ($query ? '?' . http_build_query($query) : '');
    }
}

if (!function_exists('ui_pagination')) {
    function ui_pagination(int $page, int $totalPages, int $total, string $base, array $query = [], string $noun = 'résultat(s)'): string
    {
        if ($totalPages <= 1) {
            return '';
        }
        $html = '<nav class="pagination" aria-label="Pagination">';
        $html .= '<span class="pagination-info">' . $total . ' ' . ui_h($noun) . ' — Page ' . $page . ' / ' . $totalPages . '</span>';
        $html .= '<div class="pagination-links">';
        if ($page > 1) {
            $html .= '<a class="btn btn-sm btn-secondary" href="' . ui_h(ui_page_url($base, $query, $page - 1)) . '">← Précédent</a>';
        }
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($p = $start; $p <= $end; $p++) {
            $html .= '<a class="pagination-page' . ($p === $page ? ' is-active' : '') . '"'
                . ($p === $page ? ' aria-current="page"' : '')
                . ' href="' . ui_h(ui_page_url($base, $query, $p)) . '">' . $p . '</a>';
        }
        if ($page < $totalPages) {
            $html .= '<a class="btn btn-sm btn-secondary" href="' . ui_h(ui_page_url($base, $query, $page + 1)) . '">Suivant →</a>';
        }
        return $html . '</div></nav>';
    }
}
