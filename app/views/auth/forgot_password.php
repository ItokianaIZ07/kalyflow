<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card">
    <div class="auth-heading">
        <p class="eyebrow">Récupération</p>
        <h1>Mot de passe oublié</h1>
        <p>Saisissez votre adresse e-mail pour générer un lien de réinitialisation.</p>
    </div>

    <?php if (!empty($resetLink)): ?>
        <div class="callout mb-2">
            <?= ui_icon('check-circle', 'icon-sm') ?>
            <div class="text-sm">
                <strong>Lien de réinitialisation (mode démo) :</strong><br>
                <a class="link" href="<?= e($resetLink) ?>">Cliquez ici pour réinitialiser votre mot de passe →</a>
            </div>
        </div>
    <?php endif; ?>

    <form action="/forgot-password" method="post">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <div class="input-icon">
                <?= ui_icon('mail') ?>
                <input id="email" type="email" name="email" required placeholder="nom@kalyflow.mg">
            </div>
        </div>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Envoyer le lien <?= ui_icon('arrow-right') ?></button>
    </form>

    <p class="auth-switch"><a href="/login">← Retour à la connexion</a></p>
</section>
