<?php
require_once __DIR__ . '/../partials/helpers.php';

$cspNonce = $cspNonce ?? (\Flight::app()->get('csp_nonce') ?? '');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'KalyFlow') ?> · KalyFlow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="auth-body">
<?php require __DIR__ . '/../partials/icons.php'; ?>
<div class="auth-split">
    <aside class="auth-aside">
        <a class="brand" href="/"><span class="brand-mark">K</span><span><strong>KalyFlow</strong><small>GESTION DE GARGOTE</small></span></a>
        <div class="auth-hero">
            <h2>Fluidifiez le service en salle et en cuisine.</h2>
            <p>De la prise de commande par table jusqu'à l'encaissement et le suivi des ventes du jour.</p>
            <ul class="auth-points">
                <li><span class="pt-icon"><?= ui_icon('layers') ?></span><div><strong>Tables &amp; commandes liées</strong><span>Visualisez les tables libres, occupées ou réservées en un coup d'œil.</span></div></li>
                <li><span class="pt-icon"><?= ui_icon('box') ?></span><div><strong>Carte du jour &amp; stocks</strong><span>Consultez la disponibilité des plats par catégorie en temps réel.</span></div></li>
                <li><span class="pt-icon"><?= ui_icon('dashboard') ?></span><div><strong>Pilotage clair</strong><span>Chiffre d'affaires, plats populaires et journal d'audit.</span></div></li>
            </ul>
        </div>
        <small>© <?= date('Y') ?> KalyFlow · Gestion de gargote</small>
    </aside>

    <main class="auth-main" id="main">
        <div class="auth-wrap">
            <div class="auth-mobile-brand"><a class="brand" href="/"><span class="brand-mark">K</span><span><strong>KalyFlow</strong><small>GESTION DE GARGOTE</small></span></a></div>
            <?php require __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?? '' ?>
            <p class="auth-legal"><a class="link" href="/menu">← Retour à la carte publique</a></p>
        </div>
    </main>
</div>
<script src="/assets/js/app.js" nonce="<?= e($cspNonce) ?>" defer></script>
</body>
</html>
