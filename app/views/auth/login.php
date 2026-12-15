<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php $oldInput = $oldInput ?? []; $errors = $errors ?? []; $hasPendingIntent = $hasPendingIntent ?? false; ?>
<section class="auth-card">
    <div class="auth-heading">
        <p class="eyebrow">Espace personnel</p>
        <h1>Connexion à KalyFlow</h1>
        <p><?= $hasPendingIntent ? 'Connectez-vous pour poursuivre votre commande.' : 'Accédez à la gestion des tables, des commandes et du service.' ?></p>
    </div>

    <form action="/login" method="post" data-disable-on-submit>
        <?php if (isset($errors['form'])): ?><p class="field-error" role="alert"><?= e((string) $errors['form']) ?></p><?php endif; ?>
        <div class="field">
            <label for="email">Adresse e-mail ou nom d'utilisateur</label>
            <div class="input-icon">
                <?= ui_icon('mail') ?>
                <input id="email" type="text" name="email" placeholder="serveur@kalyflow.mg" required autofocus autocomplete="username" value="<?= e((string) ($oldInput['email'] ?? '')) ?>">
            </div>
            <?php if (isset($errors['email'])): ?><p class="field-error"><?= e((string) $errors['email']) ?></p><?php endif; ?>
        </div>

        <div class="field">
            <div class="flex justify-between items-center">
                <label for="password">Mot de passe</label>
                <a class="link text-sm" href="/forgot-password">Mot de passe oublié ?</a>
            </div>
            <div class="input-icon has-toggle">
                <?= ui_icon('lock') ?>
                <input id="password" type="password" name="password" placeholder="Votre mot de passe" required autocomplete="current-password">
                <button type="button" class="toggle-pw" data-toggle-password aria-label="Afficher le mot de passe"><?= ui_icon('eye') ?></button>
            </div>
            <?php if (isset($errors['password'])): ?><p class="field-error"><?= e((string) $errors['password']) ?></p><?php endif; ?>
        </div>

        <button class="btn btn-primary btn-lg btn-block" type="submit" data-loading-label="Connexion…">Se connecter <?= ui_icon('arrow-right') ?></button>
    </form>

    <div class="callout mt-2">
        <?= ui_icon('info', 'icon-sm') ?>
        <div class="text-sm">
            <strong>Comptes démo</strong> (mot de passe : <code>password123</code>)<br>
            <code>admin@kalyflow.mg</code> · <code>gestion@kalyflow.mg</code> · <code>serveur@kalyflow.mg</code>
        </div>
    </div>

    <p class="auth-switch">Pas encore de compte ? <a href="/register">Créer un compte</a></p>
</section>
