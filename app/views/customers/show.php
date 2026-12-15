<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<div class="page-header">
    <div>
        <p class="eyebrow">Fiche client</p>
        <h1><?= e($customer['name']) ?></h1>
        <p class="subtitle"><?= !empty($customer['nickname']) ? 'Surnom : ' . e($customer['nickname']) . ' · ' : '' ?>Inscrit le <?= e(ui_date($customer['created_at'])) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/customers"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour</a>
        <a class="btn btn-secondary" href="/customers/<?= (int) $customer['id'] ?>/edit"><?= ui_icon('edit', 'icon-sm') ?> Modifier</a>
        <a class="btn btn-primary" href="/orders/create?customer_id=<?= (int) $customer['id'] ?>"><?= ui_icon('plus', 'icon-sm') ?> Nouvelle commande</a>
    </div>
</div>

<div class="grid grid-main">
    <div class="card">
        <div class="card-header"><h2>Historique des commandes</h2></div>
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('clipboard') ?></div>
                <h3>Aucune commande enregistrée</h3>
                <p>Ce client n'a pas encore de commande associée.</p>
            </div>
        <?php else: ?>
            <div class="card-body flush table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Table</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><a class="row-link mono" href="/orders/<?= (int) $o['id'] ?>"><?= e($o['order_number']) ?></a></td>
                                <td><span class="category-tag"><?= e($o['table_code']) ?></span></td>
                                <td class="mono fw-700"><?= e(ui_money($o['total_amount'])) ?></td>
                                <td><?= ui_badge($o['status']) ?></td>
                                <td class="text-muted text-sm"><?= e(ui_date($o['created_at'], true)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header"><h2>Coordonnées &amp; Préférences</h2></div>
        <div class="card-body">
            <dl class="kv">
                <div class="kv-row"><dt>Nom complet</dt><dd><?= e($customer['name']) ?></dd></div>
                <div class="kv-row"><dt>Surnom</dt><dd><?= e($customer['nickname'] ?: '—') ?></dd></div>
                <div class="kv-row"><dt>Téléphone</dt><dd class="mono"><?= e($customer['phone'] ?: '—') ?></dd></div>
                <div class="kv-row"><dt>Notes</dt><dd><?= e($customer['notes'] ?: 'Aucune note') ?></dd></div>
            </dl>
        </div>
    </div>
</div>
