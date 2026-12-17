<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$isEdit = !empty($order['id']);
$action = $isEdit ? '/orders/' . (int) $order['id'] . '/update' : '/orders';
$lines = $order['lines'] ?? [['product_id' => 0, 'quantity' => 1, 'prep_note' => '']];
$errors = $errors ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Prise de commande</p>
        <h1><?= $isEdit ? 'Modifier ' . e($order['order_number']) : 'Nouvelle commande' ?></h1>
    </div>
    <a class="btn btn-secondary" href="/orders"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour</a>
</div>

<form action="<?= e($action) ?>" method="post" id="order-form">
    <?php if (!$isEdit): ?>
        <input type="hidden" name="submission_token" value="<?= e($order['submission_token'] ?? '') ?>">
    <?php endif; ?>
    <div class="grid grid-main">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2>Plats &amp; Quantités</h2>
                    <p>Sélectionnez les plats et ajoutez une note de préparation si besoin (ex : sans piment).</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" id="add-order-line"><?= ui_icon('plus', 'icon-sm') ?> Ajouter un plat</button>
            </div>
            <div class="card-body">
                <?php if (isset($errors['lines'])): ?><p class="field-error mb-2"><?= e($errors['lines']) ?></p><?php endif; ?>

                <template id="product-options-tpl">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" data-price="<?= (float) $p['unit_price'] ?>" data-stock="<?= (int) $p['stock_qty'] ?>">
                            <?= e($p['name']) ?> — <?= e(ui_money($p['unit_price'])) ?> (<?= (int) $p['stock_qty'] ?> disp.)
                        </option>
                    <?php endforeach; ?>
                </template>

                <div id="order-lines-list">
                    <?php foreach ($lines as $idx => $line): ?>
                        <div class="order-line-row">
                            <select name="lines[<?= (int) $idx ?>][product_id]" required aria-label="Plat">
                                <option value="">Choisir un plat</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>"
                                            data-price="<?= (float) $p['unit_price'] ?>"
                                            data-stock="<?= (int) $p['stock_qty'] ?>"
                                            <?= (int) ($line['product_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                        <?= e($p['name']) ?> — <?= e(ui_money($p['unit_price'])) ?> (<?= (int) $p['stock_qty'] ?> disp.)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="lines[<?= (int) $idx ?>][quantity]" min="1" max="99" value="<?= max(1, (int) ($line['quantity'] ?? 1)) ?>" required aria-label="Quantité">
                            <input type="text" name="lines[<?= (int) $idx ?>][prep_note]" maxlength="160" value="<?= e($line['prep_note'] ?? '') ?>" placeholder="Note (sans piment…)" aria-label="Note de préparation">
                            <button type="button" class="remove-line" title="Retirer" aria-label="Retirer cette ligne"><?= ui_icon('x', 'icon-sm') ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card-header"><h2>Table &amp; Client</h2></div>
                <div class="card-body">
                    <div class="field">
                        <label for="table_id">Table <span class="req">*</span></label>
                        <select id="table_id" name="table_id" required>
                            <option value="">Choisir une table</option>
                            <?php foreach ($tables as $t): ?>
                                <option value="<?= (int) $t['id'] ?>"<?= (int) ($order['table_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>>
                                    <?= e($t['code']) ?> — <?= e($t['name']) ?> (<?= ui_status_label($t['status']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['table_id'])): ?><p class="field-error"><?= e($errors['table_id']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="customer_id">Client (optionnel)</label>
                        <select id="customer_id" name="customer_id">
                            <option value="">Client de passage</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"<?= (int) ($order['customer_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>>
                                    <?= e($c['name']) ?><?= !empty($c['nickname']) ? ' (' . e($c['nickname']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="notes">Remarque générale</label>
                        <textarea id="notes" name="notes" maxlength="255" placeholder="Service rapide, table en terrasse…"><?= e($order['notes'] ?? '') ?></textarea>
                    </div>

                    <ul class="summary-list mb-2">
                        <li><span class="text-muted">Plats sélectionnés</span><strong id="order-recap-qty">0</strong></li>
                        <li><span class="text-muted">Total estimé</span><strong class="mono" id="order-recap-total">0 Ar</strong></li>
                    </ul>

                    <button type="submit" class="btn btn-primary btn-lg w-full" data-loading-label="Enregistrement…">
                        <?= ui_icon('check', 'icon-sm') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Valider la commande' ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
