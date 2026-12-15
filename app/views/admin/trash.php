<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<div class="page-header">
    <div>
        <p class="eyebrow">Administration · Niveau 3</p>
        <h1>Corbeille &amp; Restauration</h1>
        <p class="subtitle">Restaurez des éléments supprimés logiquement ou supprimez-les définitivement.</p>
    </div>
</div>

<div class="grid grid-3">
    <div class="card">
        <div class="card-header"><h2>Plats (<?= count($products ?? []) ?>)</h2></div>
        <div class="card-body">
            <?php if (empty($products)): ?>
                <p class="text-muted text-sm">Aucun plat en corbeille.</p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($products as $p): ?>
                        <li class="list-item" style="padding:10px 0">
                            <div class="grow">
                                <div class="title"><?= e($p['name']) ?></div>
                                <div class="sub"><?= e(ui_date($p['deleted_at'], true)) ?></div>
                            </div>
                            <div class="inline-actions">
                                <form action="/admin/trash/product/<?= (int) $p['id'] ?>/restore" method="post">
                                    <button type="submit" class="btn btn-secondary btn-sm">Restaurer</button>
                                </form>
                                <form action="/admin/trash/product/<?= (int) $p['id'] ?>/delete" method="post"
                                      data-confirm="Supprimer définitivement ce plat ?"
                                      data-confirm-title="Suppression définitive"
                                      data-confirm-button="Supprimer"
                                      data-confirm-tone="danger">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Purger</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Clients (<?= count($customers ?? []) ?>)</h2></div>
        <div class="card-body">
            <?php if (empty($customers)): ?>
                <p class="text-muted text-sm">Aucun client en corbeille.</p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($customers as $c): ?>
                        <li class="list-item" style="padding:10px 0">
                            <div class="grow">
                                <div class="title"><?= e($c['name']) ?></div>
                                <div class="sub"><?= e(ui_date($c['deleted_at'], true)) ?></div>
                            </div>
                            <div class="inline-actions">
                                <form action="/admin/trash/customer/<?= (int) $c['id'] ?>/restore" method="post">
                                    <button type="submit" class="btn btn-secondary btn-sm">Restaurer</button>
                                </form>
                                <form action="/admin/trash/customer/<?= (int) $c['id'] ?>/delete" method="post"
                                      data-confirm="Supprimer définitivement ce client ?"
                                      data-confirm-title="Suppression définitive"
                                      data-confirm-button="Supprimer"
                                      data-confirm-tone="danger">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Purger</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Commandes (<?= count($orders ?? []) ?>)</h2></div>
        <div class="card-body">
            <?php if (empty($orders)): ?>
                <p class="text-muted text-sm">Aucune commande en corbeille.</p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($orders as $o): ?>
                        <li class="list-item" style="padding:10px 0">
                            <div class="grow">
                                <div class="title mono"><?= e($o['order_number']) ?></div>
                                <div class="sub"><?= e($o['table_code']) ?> · <?= e(ui_date($o['deleted_at'], true)) ?></div>
                            </div>
                            <div class="inline-actions">
                                <form action="/admin/trash/order/<?= (int) $o['id'] ?>/restore" method="post">
                                    <button type="submit" class="btn btn-secondary btn-sm">Restaurer</button>
                                </form>
                                <form action="/admin/trash/order/<?= (int) $o['id'] ?>/delete" method="post"
                                      data-confirm="Supprimer définitivement cette commande ?"
                                      data-confirm-title="Suppression définitive"
                                      data-confirm-button="Supprimer"
                                      data-confirm-tone="danger">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Purger</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
