<?php
declare(strict_types=1);

namespace app\services;

/**
 * Mémorise l'intention d'un visiteur non connecté (URL cible + paramètres d'action)
 * avant redirection vers /login ou /register, puis la restitue après authentification.
 */
class IntendedActionService
{
    private const SESSION_KEY = 'intended_action';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Enregistre une URL interne sécurisée et ses paramètres éventuels.
     */
    public static function capture(string $targetUrl, array $params = [], string $method = 'GET'): void
    {
        self::startSession();
        $safeUrl = self::sanitizeInternalUrl($targetUrl);
        if ($safeUrl === null) {
            return;
        }

        $_SESSION[self::SESSION_KEY] = [
            'url'        => $safeUrl,
            'method'     => strtoupper($method),
            'params'     => $params,
            'created_at' => time(),
        ];
    }

    /**
     * Capture automatiquement la requête HTTP courante lorsqu'un visiteur tente d'accéder à une route protégée.
     */
    public static function captureFromRequest(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/dashboard');
        $params = $method === 'POST' ? $_POST : $_GET;
        unset($params['password'], $params['password_confirmation']);

        // Si c'est un POST vers une création/modification, on redirige vers le GET équivalent ou la page avec query
        $path = parse_url($uri, PHP_URL_PATH) ?: '/dashboard';
        if ($method === 'POST' && $path === '/intent/order') {
            $query = http_build_query(array_filter([
                'table_id'   => $params['table_id'] ?? null,
                'product_id' => $params['product_id'] ?? null,
                'qty'        => $params['qty'] ?? null,
            ], static fn($v) => $v !== null && $v !== ''));
            $uri = '/orders/create' . ($query !== '' ? '?' . $query : '');
            $method = 'GET';
        }

        self::capture($uri, is_array($params) ? $params : [], $method);
    }

    public static function hasPending(): bool
    {
        self::startSession();
        return isset($_SESSION[self::SESSION_KEY]['url']);
    }

    /**
     * Consomme l'intention enregistrée et retourne l'URL interne de redirection finale.
     */
    public static function consumeRedirectUrl(string $default = '/dashboard'): string
    {
        self::startSession();
        $pending = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);

        if (!is_array($pending) || empty($pending['url'])) {
            return $default;
        }

        // Expiration de sécurité (15 minutes)
        if (isset($pending['created_at']) && (time() - (int) $pending['created_at']) > 900) {
            return $default;
        }

        $safeUrl = self::sanitizeInternalUrl((string) $pending['url']);
        if ($safeUrl === null) {
            return $default;
        }

        // Si l'intention portait sur une pré-sélection de commande (table/plat), on l'injecte en query string sur /orders/create
        if (str_starts_with($safeUrl, '/orders/create') && !empty($pending['params'])) {
            $basePath = parse_url($safeUrl, PHP_URL_PATH) ?: '/orders/create';
            $existingQuery = [];
            parse_str((string) (parse_url($safeUrl, PHP_URL_QUERY) ?? ''), $existingQuery);
            $merged = array_merge($existingQuery, array_intersect_key($pending['params'], array_flip(['table_id', 'product_id', 'qty', 'customer_id'])));
            $merged = array_filter($merged, static fn($v) => $v !== null && $v !== '');
            return $basePath . ($merged ? '?' . http_build_query($merged) : '');
        }

        return $safeUrl;
    }

    /**
     * Empêche les redirections ouvertes (open redirect) en n'acceptant que des chemins internes relatifs.
     */
    public static function sanitizeInternalUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//') || str_contains($url, "\n") || str_contains($url, "\r")) {
            return null;
        }
        $parsed = parse_url($url);
        if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host'])) {
            return null;
        }
        $path = $parsed['path'] ?? '/';
        if (!str_starts_with($path, '/') || in_array($path, ['/login', '/register', '/logout'], true)) {
            return null;
        }
        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
        return $path . $query;
    }
}
