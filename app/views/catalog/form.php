<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$isEdit = !empty($product['id']);
$action = $isEdit ? '/catalog/' . (int) $product['id'] . '/update' : '/catalog';
$errors = $errors ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Carte &amp; Cuisine</p>
        <h1><?= $isEdit ? 'Modifier le plat' : 'Nouveau plat' ?></h1>
    </div>
    <a class="btn btn-secondary" href="/menu"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour à la carte</a>
</div>

<div class="card form-card">
    <form class="card-body" action="<?= e($action) ?>" method="post">
        <div class="form-grid">
            <div class="field span-2">
                <label for="name">Nom du plat <span class="req">*</span></label>
                <input id="name" name="name" required maxlength="140" value="<?= e($product['name'] ?? '') ?>" placeholder="Ex: Vary amin'anana &amp; Kitoza">
                <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="category_id">Catégorie <span class="req">*</span></label>
                <select id="category_id" name="category_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= (int) ($product['category_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><p class="field-error"><?= e($errors['category_id']) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="unit_price">Prix unitaire (Ar) <span class="req">*</span></label>
                <input id="unit_price" type="number" step="100" min="100" name="unit_price" required value="<?= e($product['unit_price'] ?? '5000') ?>">
                <?php if (isset($errors['unit_price'])): ?><p class="field-error"><?= e($errors['unit_price']) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label for="stock_qty">Portions disponibles du jour <span class="req">*</span></label>
                <input id="stock_qty" type="number" min="0" name="stock_qty" required value="<?= e($product['stock_qty'] ?? '20') ?>">
                <?php if (isset($errors['stock_qty'])): ?><p class="field-error"><?= e($errors['stock_qty']) ?></p><?php endif; ?>
            </div>

            <div class="field flex items-center" style="padding-top:24px">
                <label class="check">
                    <input type="checkbox" name="is_available" value="1"<?= !isset($product['is_available']) || !empty($product['is_available']) ? ' checked' : '' ?>>
                    <span>Afficher comme disponible sur la carte</span>
                </label>
            </div>

            <div class="field span-2">
                <label for="description">Description / Accompagnement</label>
                <textarea id="description" name="description" maxlength="255" placeholder="Ingrédients principaux, note de préparation…"><?= e($product['description'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-secondary" href="/menu">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= ui_icon('check', 'icon-sm') ?> <?= $isEdit ? 'Enregistrer' : 'Ajouter le plat' ?></button>
        </div>
    </form>
</div>
