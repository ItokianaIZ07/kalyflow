<?php
require_once __DIR__ . '/helpers.php';

$currentUser = ui_user($currentUser ?? null);
$isAuth = ui_is_authenticated($currentUser);
$isAdmin = ui_is_admin($currentUser);
$isManager = ui_is_manager($currentUser);
$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';

if (!$isAuth) {
    $sections = [
        'Découvrir la gargote' => [
            ['/', 'dashboard', 'Accueil'],
            ['/menu', 'box', 'Carte des plats'],
            ['/tables', 'layers', 'Vue des tables'],
        ],
        'Compte' => [
            ['/login', 'lock', 'Se connecter'],
            ['/register', 'user', 'Créer un compte'],
        ],
    ];
} else {
    $sections = [
        'Activité' => [
            ['/dashboard', 'dashboard', 'Tableau de bord'],
            ['/orders', 'clipboard', 'Commandes'],
            ['/orders/create', 'plus', 'Nouvelle commande'],
            ['/tables', 'layers', 'Plan des tables'],
            ['/customers', 'users', 'Clients'],
        ],
        'Carte & Cuisine' => [
            ['/menu', 'box', 'Carte des plats'],
        ],
    ];

    if ($isManager) {
        $sections['Carte & Cuisine'][] = ['/catalog/create', 'plus', 'Ajouter un plat'];
        $sections['Carte & Cuisine'][] = ['/categories', 'tool', 'Catégories'];
        $sections['Carte & Cuisine'][] = ['/tables/create', 'plus', 'Ajouter une table'];
    }

    if ($isAdmin) {
        $sections['Administration'] = [
            ['/admin/users', 'users', 'Utilisateurs & Rôles'],
            ['/admin/trash', 'archive', 'Corbeille'],
            ['/admin/audit', 'shield', "Journal d'audit"],
        ];
    }
}

$activeUrl = null;
foreach ($sections as $items) {
    foreach ($items as [$url]) {
        if ($url === '/' && $path === '/') {
            $activeUrl = '/';
        } elseif ($url !== '/' && ($path === $url || str_starts_with($path, $url . '/')) && strlen($url) > strlen((string) $activeUrl)) {
            $activeUrl = $url;
        }
    }
}
?>
<aside class="sidebar" id="sidebar" aria-label="Navigation principale">
    <a class="brand" href="<?= $isAuth ? '/dashboard' : '/' ?>">
        <span class="brand-mark">K</span>
        <span><strong>KalyFlow</strong><small><?= $isAdmin ? 'ADMINISTRATION' : ($isManager ? 'GESTION GARGOTE' : ($isAuth ? 'SERVICE SALLE' : 'CARTE & TABLES')) ?></small></span>
    </a>

    <nav>
        <?php foreach ($sections as $title => $items): ?>
            <div class="nav-section"><?= e($title) ?></div>
            <div class="nav-menu">
                <?php foreach ($items as [$url, $icon, $label]): ?>
                    <?php $active = $url === $activeUrl; ?>
                    <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e($url) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                        <?= ui_icon($icon) ?><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <?php if (!$isAuth): ?>
            <div class="help-card">
                <strong><?= ui_icon('info', 'icon-sm') ?> Mode Visiteur</strong>
                <p>Consultez la carte et les tables. Connectez-vous pour passer ou gérer une commande.</p>
                <a href="/login">Connexion rapide →</a>
            </div>
        <?php else: ?>
            <div class="sidebar-user">
                <span class="avatar"><?= e(ui_initials($currentUser)) ?></span>
                <span class="sidebar-user-copy">
                    <strong><?= e(ui_full_name($currentUser) ?: 'Utilisateur') ?></strong>
                    <small><?= e(ui_role_label($currentUser['role_label'] ?? null)) ?></small>
                </span>
                <form action="/logout" method="post">
                    <button class="icon-button" type="submit" title="Déconnexion" aria-label="Déconnexion"><?= ui_icon('logout') ?></button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</aside>
<div class="sidebar-overlay" data-sidebar-close></div>
