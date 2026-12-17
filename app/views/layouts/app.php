<?php
require_once __DIR__ . '/../partials/helpers.php';

$cspNonce = $cspNonce ?? (\Flight::app()->get('csp_nonce') ?? '');
$currentUser = ui_user($currentUser ?? null);
$locale = $_SESSION['preferences']['language'] ?? 'fr';
$locale = in_array($locale, ['fr', 'mg'], true) ? $locale : 'fr';
?>
<!doctype html>
<html lang="<?= $locale === 'mg' ? 'mg' : 'fr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'KalyFlow') ?> · KalyFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<?php require __DIR__ . '/../partials/icons.php'; ?>
<a class="skip-link" href="#main">Aller au contenu</a>
<div class="app-shell">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="main-area">
        <?php require __DIR__ . '/../partials/navbar.php'; ?>
        <main class="page-wrap" id="main">
            <?php require __DIR__ . '/../partials/flash.php'; ?>
                    <div id="connection-banner" class="connection-banner" role="status" aria-live="polite" hidden>
                        <span id="connection-message">Connexion interrompue. Vos données restent dans le formulaire.</span>
                        <button type="button" class="btn btn-secondary btn-sm" id="retry-connection">Réessayer</button>
                    </div>
            <?= $content ?? '' ?>
        </main>
        <?php require __DIR__ . '/../partials/footer.php'; ?>
    </div>
</div>

<dialog class="modal" id="confirm-dialog" aria-labelledby="confirm-title">
    <div class="modal-header">
        <span class="modal-icon"><?= ui_icon('help', 'icon-lg') ?></span>
        <div><h3 id="confirm-title" data-confirm-title>Confirmer l'action</h3><p data-confirm-text></p></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-close>Annuler</button>
        <button type="button" class="btn btn-primary" data-confirm-ok>Confirmer</button>
    </div>
</dialog>

<script src="/assets/js/app.js" nonce="<?= e($cspNonce) ?>" defer></script>
</body>
</html>
