<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$currentUser = ui_user($currentUser ?? null);
$isManager = ui_is_manager($currentUser);
$status = $status ?? '';
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Salle &amp; Terrasse</p>
        <h1>Plan des tables</h1>
        <p class="subtitle">Consultez l'état des tables en temps réel et ouvrez une commande directement sur une table.</p>
    </div>
    <?php if ($isManager): ?>
        <div class="page-actions">
            <a class="btn btn-primary" href="/tables/create"><?= ui_icon('plus', 'icon-sm') ?> Nouvelle table</a>
        </div>
    <?php endif; ?>
</div>

<div class="tabs">
    <a class="tab<?= $status === '' ? ' active' : '' ?>" href="/tables">Toutes</a>
    <a class="tab<?= $status === 'LIBRE' ? ' active' : '' ?>" href="/tables?status=LIBRE">Libres</a>
    <a class="tab<?= $status === 'OCCUPEE' ? ' active' : '' ?>" href="/tables?status=OCCUPEE">Occupées</a>
    <a class="tab<?= $status === 'RESERVEE' ? ' active' : '' ?>" href="/tables?status=RESERVEE">Réservées</a>
</div>

<div class="equipment-grid">
    <?php foreach ($tables as $t): ?>
        <article class="equipment-card">
            <div class="card-body">
                <div class="flex justify-between items-center mb-1">
                    <span class="category-tag"><?= e($t['code']) ?></span>
                    <?= ui_badge($t['status']) ?>
                </div>
                <h2 style="margin: 8px 0 4px; font-size: 18px;"><?= e($t['name']) ?></h2>
                <p class="text-muted text-sm mb-2"><?= (int) $t['capacity'] ?> place(s) · <?= (int) $t['active_orders_count'] ?> commande(s) active(s)</p>

                <?php if ((float) $t['active_total'] > 0): ?>
                    <p class="fw-700 mono mb-2">En cours : <?= e(ui_money($t['active_total'])) ?></p>
                <?php endif; ?>

                <div class="equipment-card-footer">
                    <a class="btn btn-primary btn-sm" href="/intent/order?table_id=<?= (int) $t['id'] ?>">
                        <?= ui_icon('plus', 'icon-sm') ?> Commander ici
                    </a>
                    <?php if ($isManager): ?>
                        <div class="inline-actions">
                            <a class="btn btn-secondary btn-sm" href="/tables/<?= (int) $t['id'] ?>/edit">Modifier</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
