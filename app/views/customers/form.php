<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$isEdit = !empty($customer['id']);
$action = $isEdit ? '/customers/' . (int) $customer['id'] . '/update' : '/customers';
$errors = $errors ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Relation client</p>
        <h1><?= $isEdit ? 'Modifier le client' : 'Nouveau client' ?></h1>
    </div>
    <a class="btn btn-secondary" href="/customers"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour</a>
</div>

<div class="card form-card">
    <form class="card-body" action="<?= e($action) ?>" method="post">
        <div class="form-grid">
            <div class="field">
                <label for="name">Nom / Raison sociale <span class="req">*</span></label>
                <input id="name" name="name" required maxlength="120" value="<?= e($customer['name'] ?? '') ?>" placeholder="Ex: Jean Rakoto">
                <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="nickname">Surnom (repère rapide en salle)</label>
                <input id="nickname" name="nickname" maxlength="80" value="<?= e($customer['nickname'] ?? '') ?>" placeholder="Ex: Jean Midi">
            </div>
            <div class="field span-2">
                <label for="phone">Téléphone</label>
                <input id="phone" name="phone" maxlength="30" value="<?= e($customer['phone'] ?? '') ?>" placeholder="034 00 000 00">
            </div>
            <div class="field span-2">
                <label for="notes">Préférences / Allergies / Notes</label>
                <textarea id="notes" name="notes" placeholder="Ex: Sans piment, aime le riz bien chaud…"><?= e($customer['notes'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-secondary" href="/customers">Annuler</a>
            <button type="submit" class="btn btn-primary" data-loading-label="Enregistrement…"><?= ui_icon('check', 'icon-sm') ?> Enregistrer</button>
        </div>
    </form>
</div>
