<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$user = ui_user($currentUser ?? null);
$errors = $errors ?? [];
$demoEmailLink = $demoEmailLink ?? null;
$preferences = $preferences ?? ['language' => 'fr', 'notifications' => 1];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Compte personnel</p>
        <h1>Mon profil</h1>
        <p class="subtitle">Mettez à jour vos coordonnées ou modifiez votre mot de passe.</p>
    </div>

    <div class="card mt-2">
        <div class="card-header"><h2>Préférences</h2></div>
        <form class="card-body" action="/profile/preferences" method="post">
            <div class="form-grid">
                <div class="field">
                    <label for="language">Langue</label>
                    <select id="language" name="language" required>
                        <option value="fr"<?= ((string) ($preferences['language'] ?? 'fr')) === 'fr' ? ' selected' : '' ?>>Français</option>
                        <option value="mg"<?= ((string) ($preferences['language'] ?? 'fr')) === 'mg' ? ' selected' : '' ?>>Malagasy</option>
                    </select>
                </div>
                <label class="check-row" for="notifications">
                    <input id="notifications" type="checkbox" name="notifications"<?= !empty($preferences['notifications']) ? ' checked' : '' ?>>
                    <span>Activer les notifications</span>
                </label>
            </div>
            <button type="submit" class="btn btn-primary mt-2">Enregistrer les préférences</button>
        </form>
    </div>
</div>

<?php if (empty($user['email_verified_at'])): ?>
    <div class="callout mb-2">
        <?= ui_icon('mail', 'icon-sm') ?>
        <div class="text-sm">
            <strong>Adresse e-mail non vérifiée.</strong>
            <form action="/resend-email-verification" method="post" class="mt-1">
                <button type="submit" class="btn btn-outline-primary btn-sm">Renvoyer le lien de vérification</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($demoEmailLink): ?>
    <div class="callout mb-2">
        <?= ui_icon('check-circle', 'icon-sm') ?>
        <div class="text-sm">
            <strong>Lien de vérification (mode démo) :</strong><br>
            <a class="link" href="<?= e($demoEmailLink) ?>">Confirmer l’adresse e-mail →</a>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($user['pending_email'])): ?>
    <div class="callout mb-2">
        <?= ui_icon('mail', 'icon-sm') ?>
        <div class="text-sm">
            Nouvelle adresse en attente de confirmation : <strong><?= e($user['pending_email']) ?></strong>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h2>Informations personnelles</h2></div>
        <form class="card-body" action="/profile" method="post">
            <?php if (isset($errors['profile'])): ?><p class="field-error mb-2"><?= e($errors['profile']) ?></p><?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="first_name">Prénom <span class="req">*</span></label>
                    <input id="first_name" name="first_name" required value="<?= e($user['first_name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="last_name">Nom <span class="req">*</span></label>
                    <input id="last_name" name="last_name" required value="<?= e($user['last_name'] ?? '') ?>">
                </div>
            </div>
            <div class="field">
                <label for="email">Adresse e-mail <span class="req">*</span></label>
                <input id="email" type="email" name="email" required value="<?= e($user['email'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="phone">Téléphone</label>
                <input id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="current_password_profile">Mot de passe actuel (vérification requise) <span class="req">*</span></label>
                <input id="current_password_profile" type="password" name="current_password_profile" required>
            </div>
            <button type="submit" class="btn btn-primary"><?= ui_icon('check', 'icon-sm') ?> Enregistrer le profil</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header"><h2>Changer le mot de passe</h2></div>
        <form class="card-body" action="/profile/password" method="post">
            <div class="field">
                <label for="current_password">Mot de passe actuel <span class="req">*</span></label>
                <input id="current_password" type="password" name="current_password" required>
            </div>
            <div class="field">
                <label for="new_password">Nouveau mot de passe <span class="req">*</span></label>
                <input id="new_password" type="password" name="new_password" minlength="8" required data-password-meter="#pw-profile-meter">
                <div class="password-meter" aria-hidden="true"><span id="pw-profile-meter"></span></div>
            </div>
            <div class="field">
                <label for="new_password_confirmation">Confirmer le nouveau mot de passe <span class="req">*</span></label>
                <input id="new_password_confirmation" type="password" name="new_password_confirmation" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-secondary"><?= ui_icon('lock', 'icon-sm') ?> Modifier le mot de passe</button>
        </form>
    </div>
</div>
