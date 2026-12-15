<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$items = $result['items'] ?? [];
$filters = $filters ?? [];
$isManager = ui_is_manager(ui_user($currentUser ?? null));
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Relation client</p>
        <h1>Clients</h1>
        <p class="subtitle">Consultez vos clients réguliers, leur historique de commandes et créez de nouvelles fiches.</p>
    </div>
    <a class="btn btn-primary" href="/customers/create"><?= ui_icon('plus', 'icon-sm') ?> Nouveau client</a>
</div>

<form class="catalog-toolbar" method="get" action="/customers" data-live-filter="#customers-results">
    <div class="search-box">
        <?= ui_icon('search', 'icon-sm') ?>
        <input type="search" name="q" placeholder="Nom, surnom ou téléphone…" value="<?= e($filters['q'] ?? '') ?>">
    </div>
    <select class="catalog-select" name="sort" aria-label="Tri">
        <option value="recent"<?= ($filters['sort'] ?? '') === 'recent' ? ' selected' : '' ?>>Plus récents</option>
        <option value="name_asc"<?= ($filters['sort'] ?? '') === 'name_asc' ? ' selected' : '' ?>>Nom (A-Z)</option>
        <option value="name_desc"<?= ($filters['sort'] ?? '') === 'name_desc' ? ' selected' : '' ?>>Nom (Z-A)</option>
        <option value="orders"<?= ($filters['sort'] ?? '') === 'orders' ? ' selected' : '' ?>>Plus fidèles</option>
    </select>
    <a class="catalog-reset" href="/customers" data-reset>Réinitialiser</a>
</form>

<div id="customers-results">
    <div class="card">
        <?php if ($items === []): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('users') ?></div>
                <h3>Aucun client trouvé</h3>
                <p>Ajoutez votre premier client ou modifiez votre recherche.</p>
                <a class="btn btn-primary" href="/customers/create">Ajouter un client</a>
            </div>
        <?php else: ?>
            <div class="card-body flush table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Téléphone</th>
                            <th>Commandes</th>
                            <th>Total payé</th>
                            <th class="actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $c): ?>
                            <tr>
                                <td>
                                    <a class="row-link" href="/customers/<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a>
                                    <?php if (!empty($c['nickname'])): ?><span class="cell-sub"><?= e($c['nickname']) ?></span><?php endif; ?>
                                </td>
                                <td class="mono"><?= e($c['phone'] ?: '—') ?></td>
                                <td class="mono"><?= (int) $c['order_count'] ?></td>
                                <td class="mono fw-700"><?= e(ui_money($c['total_spent'])) ?></td>
                                <td class="actions">
                                    <div class="inline-actions" style="justify-content:flex-end">
                                        <a class="btn btn-secondary btn-sm" href="/customers/<?= (int) $c['id'] ?>">Fiche</a>
                                        <a class="btn btn-secondary btn-sm" href="/customers/<?= (int) $c['id'] ?>/edit">Modifier</a>
                                        <?php if ($isManager): ?>
                                            <form action="/customers/<?= (int) $c['id'] ?>/delete" method="post"
                                                  data-confirm="Déplacer « <?= e($c['name']) ?> » vers la corbeille ?"
                                                  data-confirm-title="Supprimer ce client"
                                                  data-confirm-button="Supprimer"
                                                  data-confirm-tone="danger">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= ui_pagination((int) $result['page'], (int) $result['total_pages'], (int) $result['total'], '/customers', $filters, 'client(s)') ?>
        <?php endif; ?>
    </div>
</div>
