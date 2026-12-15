<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$isEdit = !empty($table['id']);
$action = $isEdit ? '/tables/' . (int) $table['id'] . '/update' : '/tables';
$errors = $errors ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Salle &amp; Terrasse</p>
        <h1><?= $isEdit ? 'Modifier la table' : 'Nouvelle table' ?></h1>
    </div>
    <a class="btn btn-secondary" href="/tables"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour aux tables</a>
</div>

<div class="card form-card">
    <form class="card-body" action="<?= e($action) ?>" method="post">
        <div class="form-grid">
            <div class="field">
                <label for="code">Code table <span class="req">*</span></label>
                <input id="code" name="code" required maxlength="20" value="<?= e($table['code'] ?? '') ?>" placeholder="Ex: T7">
                <?php if (isset($errors['code'])): ?><p class="field-error"><?= e($errors['code']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="name">Nom / Emplacement <span class="req">*</span></label>
                <input id="name" name="name" required maxlength="80" value="<?= e($table['name'] ?? '') ?>" placeholder="Ex: Terrasse 3">
                <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="capacity">Capacité (places)</label>
                <input id="capacity" type="number" min="1" max="30" name="capacity" value="<?= e($table['capacity'] ?? 4) ?>">
            </div>
            <div class="field">
                <label for="status">Statut</label>
                <select id="status" name="status">
                    <?php foreach (['LIBRE' => 'Libre', 'OCCUPEE' => 'Occupée', 'RESERVEE' => 'Réservée'] as $val => $lbl): ?>
                        <option value="<?= $val ?>"<?= ($table['status'] ?? 'LIBRE') === $val ? ' selected' : '' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-secondary" href="/tables">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= ui_icon('check', 'icon-sm') ?> Enregistrer</button>
        </div>
    </form>
</div>
