<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<section class="auth-card error-page">
    <div class="empty-icon"><?= ui_icon('shield') ?></div>
    <div class="error-code">403</div>
    <h1>Accès refusé</h1>
    <p>Vous n'avez pas les permissions requises pour accéder à cette ressource.</p>
    <a class="btn btn-primary" href="/dashboard"><?= ui_icon('arrow-left') ?> Retour</a>
</section>
