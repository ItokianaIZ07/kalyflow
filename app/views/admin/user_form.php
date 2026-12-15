<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$isEdit = !empty($user['id']);
$action = $isEdit ? '/admin/users/' . (int) $user['id'] . '/update' : '/admin/users';
$errors = $errors ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Administration</p>
        <h1><?= $isEdit ? 'Modifier ' . e($user['username']) : 'Nouvel utilisateur' ?></h1>
    </div>
    <a class="btn btn-secondary" href="/admin/users"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour</a>
</div>

<div class="card form-card">
    <form class="card-body" action="<?= e($action) ?>" method="post">
        <div class="form-grid">
            <div class="field">
                <label for="first_name">Prénom <span class="req">*</span></label>
                <input id="first_name" name="first_name" required value="<?= e($user['first_name'] ?? '') ?>">
                <?php if (isset($errors['first_name'])): ?><p class="field-error"><?= e($errors['first_name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="last_name">Nom <span class="req">*</span></label>
                <input id="last_name" name="last_name" required value="<?= e($user['last_name'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="username">Identifiant <span class="req">*</span></label>
                <input id="username" name="username" required value="<?= e($user['username'] ?? '') ?>">
                <?php if (isset($errors['username'])): ?><p class="field-error"><?= e($errors['username']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="email">Adresse e-mail <span class="req">*</span></label>
                <input id="email" type="email" name="email" required value="<?= e($user['email'] ?? '') ?>">
                <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="phone">Téléphone</label>
                <input id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="id_role">Rôle <span class="req">*</span></label>
                <select id="id_role" name="id_role" required>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id'] ?>"<?= (int) ($user['id_role'] ?? 2) === (int) $r['id'] ? ' selected' : '' ?>>
                            <?= e(ui_role_label($r['label'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!$isEdit): ?>
                <div class="field span-2">
                    <label for="password">Mot de passe initial <span class="req">*</span></label>
                    <input id="password" type="password" name="password" minlength="8" required>
                    <?php if (isset($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="field span-2">
                <label class="check">
                    <input type="checkbox" name="is_active" value="1"<?= !isset($user['is_active']) || !empty($user['is_active']) ? ' checked' : '' ?>>
                    <span>Compte actif</span>
                </label>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="/admin/users">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= ui_icon('check', 'icon-sm') ?> Enregistrer</button>
        </div>
    </form>
</div>
