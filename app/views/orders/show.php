<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$isManager = ui_is_manager(ui_user($currentUser ?? null));
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Fiche commande</p>
        <h1 class="mono"><?= e($order['order_number']) ?></h1>
        <p class="subtitle">Table <?= e($order['table_code']) ?> (<?= e($order['table_name']) ?>) · Saisie par <?= e($order['user_first_name'] . ' ' . $order['user_last_name']) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/orders"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour</a>
        <?php if (in_array($order['status'], ['EN_COURS', 'SERVIE'], true)): ?>
            <a class="btn btn-secondary" href="/orders/<?= (int) $order['id'] ?>/edit"><?= ui_icon('edit', 'icon-sm') ?> Modifier</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-main">
    <div class="card">
        <div class="card-header">
            <h2>Détail des plats commandés</h2>
            <?= ui_badge($order['status']) ?>
        </div>
        <div class="card-body flush table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Plat</th>
                        <th>Note cuisine</th>
                        <th>Prix unit.</th>
                        <th>Qté</th>
                        <th class="actions">Sous-total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order['lines'] as $l): ?>
                        <tr>
                            <td><strong><?= e($l['product_name']) ?></strong><span class="cell-sub"><?= e($l['category_name']) ?></span></td>
                            <td class="text-muted"><?= e($l['prep_note'] ?: '—') ?></td>
                            <td class="mono"><?= e(ui_money($l['unit_price'])) ?></td>
                            <td class="mono"><?= (int) $l['quantity'] ?></td>
                            <td class="actions mono fw-700"><?= e(ui_money($l['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer flex justify-between items-center">
            <span class="text-muted">Total commande</span>
            <strong class="mono" style="font-size:20px"><?= e(ui_money($order['total_amount'])) ?></strong>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-header"><h2>Informations &amp; Statut</h2></div>
            <div class="card-body">
                <dl class="kv">
                    <div class="kv-row"><dt>Table</dt><dd><?= e($order['table_code']) ?> — <?= e($order['table_name']) ?></dd></div>
                    <div class="kv-row"><dt>Client</dt><dd><?= e($order['customer_name'] ?? 'Client de passage') ?></dd></div>
                    <div class="kv-row"><dt>Date</dt><dd><?= e(ui_date($order['created_at'], true)) ?></dd></div>
                    <div class="kv-row"><dt>Notes</dt><dd><?= e($order['notes'] ?: '—') ?></dd></div>
                </dl>

                <form class="mt-2" action="/orders/<?= (int) $order['id'] ?>/status" method="post">
                    <div class="field">
                        <label for="status">Changer le statut</label>
                        <select id="status" name="status">
                            <?php foreach (['EN_COURS' => 'En cours', 'SERVIE' => 'Servie', 'PAYEE' => 'Payée (libère la table)', 'ANNULEE' => 'Annulée'] as $k => $lbl): ?>
                                <option value="<?= $k ?>"<?= $order['status'] === $k ? ' selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-full"><?= ui_icon('check', 'icon-sm') ?> Mettre à jour le statut</button>
                </form>

                <?php if ($isManager): ?>
                    <form class="mt-2" action="/orders/<?= (int) $order['id'] ?>/delete" method="post"
                          data-confirm="Déplacer cette commande vers la corbeille ?"
                          data-confirm-title="Supprimer la commande"
                          data-confirm-button="Supprimer"
                          data-confirm-tone="danger">
                        <button type="submit" class="btn btn-outline-danger w-full">Mettre en corbeille</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
