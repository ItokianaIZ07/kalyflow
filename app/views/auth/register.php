<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php $oldInput = $oldInput ?? []; $errors = $errors ?? []; ?>
<section class="auth-card">
    <div class="auth-heading">
        <p class="eyebrow">Nouveau compte</p>
        <h1>Créer un compte</h1>
        <p>Rejoignez l'équipe KalyFlow pour saisir des commandes et suivre le service.</p>
    </div>

    <form action="/register" method="post" data-disable-on-submit>
        <?php if (isset($errors['form'])): ?><p class="field-error" role="alert"><?= e((string) $errors['form']) ?></p><?php endif; ?>
        <div class="form-grid">
            <div class="field">
                <label for="first_name">Prénom <span class="req">*</span></label>
                <input id="first_name" name="first_name" maxlength="100" value="<?= e((string) ($oldInput['first_name'] ?? '')) ?>" required autocomplete="given-name">
                <?php if (isset($errors['first_name'])): ?><p class="field-error"><?= e((string) $errors['first_name']) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="last_name">Nom <span class="req">*</span></label>
                <input id="last_name" name="last_name" maxlength="100" value="<?= e((string) ($oldInput['last_name'] ?? '')) ?>" required autocomplete="family-name">
                <?php if (isset($errors['last_name'])): ?><p class="field-error"><?= e((string) $errors['last_name']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="username">Nom d'utilisateur <span class="req">*</span></label>
            <input id="username" name="username" maxlength="50" value="<?= e((string) ($oldInput['username'] ?? '')) ?>" required autocomplete="username">
            <?php if (isset($errors['username'])): ?><p class="field-error"><?= e((string) $errors['username']) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="email">Adresse e-mail <span class="req">*</span></label>
            <input id="email" type="email" name="email" value="<?= e((string) ($oldInput['email'] ?? '')) ?>" maxlength="254" placeholder="nom@kalyflow.mg" required autocomplete="email">
            <?php if (isset($errors['email'])): ?><p class="field-error"><?= e((string) $errors['email']) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="phone">Téléphone</label>
            <input id="phone" name="phone" maxlength="30" value="<?= e((string) ($oldInput['phone'] ?? '')) ?>" placeholder="034 00 000 00">
        </div>

        <div class="field">
            <label for="password">Mot de passe <span class="req">*</span></label>
            <div class="input-icon has-toggle">
                <?= ui_icon('lock') ?>
                <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password" data-password-meter="#pw-meter">
                <button type="button" class="toggle-pw" data-toggle-password aria-label="Afficher le mot de passe"><?= ui_icon('eye') ?></button>
            </div>
            <div class="password-meter" aria-hidden="true"><span id="pw-meter"></span></div>
            <span class="field-hint">8 caractères minimum.</span>
            <?php if (isset($errors['password'])): ?><p class="field-error"><?= e((string) $errors['password']) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmer le mot de passe <span class="req">*</span></label>
            <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
            <?php if (isset($errors['password_confirmation'])): ?><p class="field-error"><?= e((string) $errors['password_confirmation']) ?></p><?php endif; ?>
        </div>

        <button class="btn btn-primary btn-lg btn-block" type="submit" data-loading-label="Création…">Créer mon compte <?= ui_icon('arrow-right') ?></button>
    </form>

    <p class="auth-switch">Vous avez déjà un compte ? <a href="/login">Se connecter</a></p>
</section>
