<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$items = $result['items'] ?? [];
$filters = $filters ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Utilisateurs &amp; Rôles</h1>
        <p class="subtitle">Gérez les comptes employés, leurs rôles et leur statut actif.</p>
    </div>
    <a class="btn btn-primary" href="/admin/users/create"><?= ui_icon('plus', 'icon-sm') ?> Nouvel utilisateur</a>
</div>

<form class="catalog-toolbar" method="get" action="/admin/users" data-live-filter="#users-results">
    <div class="search-box">
        <?= ui_icon('search', 'icon-sm') ?>
        <input type="search" name="q" placeholder="Nom, identifiant, e-mail…" value="<?= e($filters['q'] ?? '') ?>">
    </div>
    <select class="catalog-select" name="role_id" aria-label="Rôle">
        <option value="">Tous les rôles</option>
        <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>"<?= (int) ($filters['role_id'] ?? 0) === (int) $r['id'] ? ' selected' : '' ?>><?= e(ui_role_label($r['label'])) ?></option>
        <?php endforeach; ?>
    </select>
    <a class="catalog-reset" href="/admin/users" data-reset>Réinitialiser</a>
</form>

<div id="users-results">
    <div class="card">
        <div class="card-body flush table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>E-mail</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $u): ?>
                        <tr>
                            <td>
                                <div class="cell-user">
                                    <span class="avatar avatar-sm"><?= e(ui_initials($u)) ?></span>
                                    <div>
                                        <strong><?= e(ui_full_name($u)) ?></strong>
                                        <span class="cell-sub">@<?= e($u['username']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($u['email']) ?></td>
                            <td><span class="category-tag"><?= e(ui_role_label($u['role_label'])) ?></span></td>
                            <td><?= ui_badge((int) $u['is_active'] === 1 ? 'ACTIF' : 'INACTIF') ?></td>
                            <td class="actions">
                                <div class="inline-actions" style="justify-content:flex-end">
                                    <a class="btn btn-secondary btn-sm" href="/admin/users/<?= (int) $u['id'] ?>/edit">Modifier</a>
                                    <form action="/admin/users/<?= (int) $u['id'] ?>/toggle" method="post">
                                        <button type="submit" class="btn btn-secondary btn-sm"><?= (int) $u['is_active'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= ui_pagination((int) $result['page'], (int) $result['total_pages'], (int) $result['total'], '/admin/users', $filters, 'utilisateur(s)') ?>
    </div>
</div>
