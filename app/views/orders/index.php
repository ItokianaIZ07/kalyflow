<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$items = $result['items'] ?? [];
$filters = $filters ?? [];
$isManager = ui_is_manager(ui_user($currentUser ?? null));
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Service en salle</p>
        <h1>Commandes</h1>
        <p class="subtitle">Suivi des commandes par table, statut et date.</p>
    </div>
    <a class="btn btn-primary" href="/orders/create"><?= ui_icon('plus', 'icon-sm') ?> Nouvelle commande</a>
</div>

<form class="catalog-toolbar" method="get" action="/orders" data-live-filter="#orders-results">
    <div class="search-box">
        <?= ui_icon('search', 'icon-sm') ?>
        <input type="search" name="q" placeholder="N° commande, client, table…" value="<?= e($filters['q'] ?? '') ?>">
    </div>
    <select class="catalog-select" name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['EN_COURS' => 'En cours', 'SERVIE' => 'Servie', 'PAYEE' => 'Payée', 'ANNULEE' => 'Annulée'] as $k => $lbl): ?>
            <option value="<?= $k ?>"<?= ($filters['status'] ?? '') === $k ? ' selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
    </select>
    <select class="catalog-select" name="table_id" aria-label="Table">
        <option value="">Toutes les tables</option>
        <?php foreach ($tables as $t): ?>
            <option value="<?= (int) $t['id'] ?>"<?= (int) ($filters['table_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['code']) ?> — <?= e($t['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <input class="input" type="date" name="date" value="<?= e($filters['date'] ?? '') ?>" style="width:auto" aria-label="Date">
    <select class="catalog-select" name="sort" aria-label="Tri">
        <option value="recent"<?= ($filters['sort'] ?? '') === 'recent' ? ' selected' : '' ?>>Plus récentes</option>
        <option value="oldest"<?= ($filters['sort'] ?? '') === 'oldest' ? ' selected' : '' ?>>Plus anciennes</option>
        <option value="amount_desc"<?= ($filters['sort'] ?? '') === 'amount_desc' ? ' selected' : '' ?>>Montant décroissant</option>
        <option value="amount_asc"<?= ($filters['sort'] ?? '') === 'amount_asc' ? ' selected' : '' ?>>Montant croissant</option>
    </select>
    <a class="catalog-reset" href="/orders" data-reset>Réinitialiser</a>
</form>

<div id="orders-results">
    <div class="card">
        <?php if ($items === []): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('clipboard') ?></div>
                <h3>Aucune commande trouvée</h3>
                <p>Aucune commande ne correspond aux filtres sélectionnés.</p>
                <a class="btn btn-primary" href="/orders/create">Créer une commande</a>
            </div>
        <?php else: ?>
            <div class="card-body flush table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Commande</th>
                            <th>Table</th>
                            <th>Client</th>
                            <th>Lignes</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th class="actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $o): ?>
                            <tr>
                                <td><a class="row-link mono" href="/orders/<?= (int) $o['id'] ?>"><?= e($o['order_number']) ?></a></td>
                                <td><span class="category-tag"><?= e($o['table_code']) ?></span></td>
                                <td><?= e($o['customer_name'] ?? 'Passage') ?></td>
                                <td class="mono"><?= (int) $o['line_count'] ?></td>
                                <td class="mono fw-700"><?= e(ui_money($o['total_amount'])) ?></td>
                                <td><?= ui_badge($o['status']) ?></td>
                                <td class="text-muted text-sm"><?= e(ui_date($o['created_at'], true)) ?></td>
                                <td class="actions">
                                    <div class="inline-actions" style="justify-content:flex-end">
                                        <a class="btn btn-secondary btn-sm" href="/orders/<?= (int) $o['id'] ?>">Détail</a>
                                        <?php if ($isManager): ?>
                                            <form action="/orders/<?= (int) $o['id'] ?>/delete" method="post"
                                                  data-confirm="Déplacer la commande <?= e($o['order_number']) ?> vers la corbeille ?"
                                                  data-confirm-title="Supprimer la commande"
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
            <?= ui_pagination((int) $result['page'], (int) $result['total_pages'], (int) $result['total'], '/orders', $filters, 'commande(s)') ?>
        <?php endif; ?>
    </div>
</div>
