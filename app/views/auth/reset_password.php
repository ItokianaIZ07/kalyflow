<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card">
    <div class="auth-heading">
        <p class="eyebrow">Sécurité</p>
        <h1>Nouveau mot de passe</h1>
        <p>Compte concerné : <strong><?= e($email ?? '') ?></strong></p>
    </div>

    <form action="/reset-password" method="post">
        <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
        <div class="field">
            <label for="password">Nouveau mot de passe <span class="req">*</span></label>
            <input id="password" type="password" name="password" minlength="8" required data-password-meter="#pw-reset-meter">
            <div class="password-meter" aria-hidden="true"><span id="pw-reset-meter"></span></div>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmer le mot de passe <span class="req">*</span></label>
            <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required>
        </div>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Mettre à jour <?= ui_icon('check') ?></button>
    </form>
</section>
