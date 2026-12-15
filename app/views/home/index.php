<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$currentUser = ui_user($currentUser ?? null);
$isAuth = ui_is_authenticated($currentUser);
$freeCount = count(array_filter($tables ?? [], static fn($t) => ($t['status'] ?? '') === 'LIBRE'));
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Gargote &amp; Service</p>
        <h1>Bienvenue sur KalyFlow</h1>
        <p class="subtitle">Consultez les plats du jour disponibles par catégorie et l'occupation des tables en temps réel.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/tables"><?= ui_icon('layers', 'icon-sm') ?> Plan des tables</a>
        <a class="btn btn-primary" href="/menu"><?= ui_icon('box', 'icon-sm') ?> Voir toute la carte</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top"><span>Tables libres</span><span class="stat-icon green"><?= ui_icon('check-circle') ?></span></div>
        <div class="stat-value"><?= $freeCount ?> / <?= count($tables ?? []) ?></div>
        <div class="stat-foot">Disponibles immédiatement en salle</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Catégories</span><span class="stat-icon orange"><?= ui_icon('layers') ?></span></div>
        <div class="stat-value"><?= count($categories ?? []) ?></div>
        <div class="stat-foot">Plats, accompagnements, boissons &amp; desserts</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Accès rapide</span><span class="stat-icon blue"><?= ui_icon('clipboard') ?></span></div>
        <div class="stat-value"><?= $isAuth ? 'Connecté' : 'Visiteur' ?></div>
        <div class="stat-foot"><?= $isAuth ? 'Prêt pour la prise de commande' : 'Connectez-vous pour commander' ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Plats disponibles aujourd'hui</h2>
            <p>Cliquez sur « Commander » pour ouvrir une commande sur une table.</p>
        </div>
        <a class="row-link" href="/menu">Toute la carte <?= ui_icon('arrow-right', 'icon-sm') ?></a>
    </div>
    <div class="card-body">
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('box') ?></div>
                <h3>Aucun plat disponible</h3>
                <p>La carte est en cours de mise à jour.</p>
            </div>
        <?php else: ?>
            <div class="equipment-grid">
                <?php foreach ($products as $p): ?>
                    <article class="equipment-card">
                        <div class="equipment-visual">
                            <span class="stock-pill is-ok"><?= (int) $p['stock_qty'] ?> portions</span>
                            <span class="equipment-icon"><?= ui_icon('box', 'icon-lg') ?></span>
                        </div>
                        <div class="equipment-card-body">
                            <div class="equipment-meta">
                                <span class="category-tag"><?= e($p['category_name']) ?></span>
                                <span class="equipment-price mono"><?= e(ui_money($p['unit_price'])) ?></span>
                            </div>
                            <h2><?= e($p['name']) ?></h2>
                            <p class="text-muted text-sm mb-2"><?= e($p['description'] ?? 'Plat préparé du jour') ?></p>
                            <div class="equipment-card-footer">
                                <a class="btn btn-primary btn-sm w-full" href="/intent/order?product_id=<?= (int) $p['id'] ?>&amp;qty=1">
                                    <?= ui_icon('plus', 'icon-sm') ?> Commander ce plat
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
