<?php
declare(strict_types=1);

/**
 * Rend une vue dans un layout Flight.
 */
function render_page(string $view, array $data = [], string $layout = 'layouts/app.php'): void
{
    Flight::render($view, $data, 'content');
    Flight::render($layout, $data);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    return is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : null;
}

function money_ar(mixed $amount): string
{
    $n = (float) ($amount ?? 0);
    $decimals = abs($n - round($n)) < 0.005 ? 0 : 2;
    return number_format($n, $decimals, ',', ' ') . ' Ar';
}
