<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$currentUser = ui_user($currentUser ?? null);
$isManager = ui_is_manager($currentUser);
$items = $result['items'] ?? [];
$filters = $filters ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Catalogue KalyFlow</p>
        <h1>Carte des plats</h1>
        <p class="subtitle">Filtrez par catégorie, disponibilité ou mot-clé et lancez une commande sur une table.</p>
    </div>
    <?php if ($isManager): ?>
        <div class="page-actions">
            <a class="btn btn-secondary" href="/categories"><?= ui_icon('tool', 'icon-sm') ?> Catégories</a>
            <a class="btn btn-primary" href="/catalog/create"><?= ui_icon('plus', 'icon-sm') ?> Nouveau plat</a>
        </div>
    <?php endif; ?>
</div>

<form class="catalog-toolbar" method="get" action="/menu" data-live-filter="#catalog-results">
    <div class="search-box">
        <?= ui_icon('search', 'icon-sm') ?>
        <input type="search" name="q" placeholder="Rechercher un plat (ravitoto, kitoza…)" value="<?= e($filters['q'] ?? '') ?>" aria-label="Rechercher un plat">
    </div>
    <select class="catalog-select" name="category" aria-label="Catégorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>"<?= (int) ($filters['category'] ?? 0) === (int) $cat['id'] ? ' selected' : '' ?>>
                <?= e($cat['name']) ?> (<?= (int) $cat['product_count'] ?>)
            </option>
        <?php endforeach; ?>
    </select>
    <select class="catalog-select" name="availability" aria-label="Disponibilité">
        <option value="">Tous les statuts</option>
        <option value="available"<?= ($filters['availability'] ?? '') === 'available' ? ' selected' : '' ?>>Disponibles</option>
        <option value="unavailable"<?= ($filters['availability'] ?? '') === 'unavailable' ? ' selected' : '' ?>>Épuisés / Indisponibles</option>
    </select>
    <select class="catalog-select" name="sort" aria-label="Tri">
        <option value="category"<?= ($filters['sort'] ?? '') === 'category' ? ' selected' : '' ?>>Par catégorie</option>
        <option value="price_asc"<?= ($filters['sort'] ?? '') === 'price_asc' ? ' selected' : '' ?>>Prix croissant</option>
        <option value="price_desc"<?= ($filters['sort'] ?? '') === 'price_desc' ? ' selected' : '' ?>>Prix décroissant</option>
        <option value="name_asc"<?= ($filters['sort'] ?? '') === 'name_asc' ? ' selected' : '' ?>>Nom (A-Z)</option>
    </select>
    <a class="catalog-reset" href="/menu" data-reset>Réinitialiser</a>
</form>

<div id="catalog-results">
    <?php if ($items === []): ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-icon"><?= ui_icon('search') ?></div>
                <h3>Aucun plat trouvé</h3>
                <p>Essayez de modifier vos filtres ou votre recherche.</p>
                <a class="btn btn-secondary" href="/menu">Afficher toute la carte</a>
            </div>
        </div>
    <?php else: ?>
        <div class="equipment-grid">
            <?php foreach ($items as $p): ?>
                <?php
                $stock = (int) $p['stock_qty'];
                $avail = ((int) $p['is_available'] === 1) && $stock > 0;
                $pillClass = !$avail ? 'is-empty' : ($stock <= 5 ? 'is-low' : 'is-ok');
                ?>
                <article class="equipment-card<?= !$avail ? ' is-archived' : '' ?>">
                    <div class="equipment-visual">
                        <span class="stock-pill <?= $pillClass ?>"><?= $avail ? $stock . ' portions' : 'Épuisé' ?></span>
                        <span class="equipment-icon"><?= ui_icon('box', 'icon-lg') ?></span>
                    </div>
                    <div class="equipment-card-body">
                        <div class="equipment-meta">
                            <span class="category-tag"><?= e($p['category_name']) ?></span>
                            <span class="equipment-price mono"><?= e(ui_money($p['unit_price'])) ?></span>
                        </div>
                        <h2><?= e($p['name']) ?></h2>
                        <p class="text-muted text-sm mb-2"><?= e($p['description'] ?? 'Préparation maison du jour') ?></p>

                        <div class="equipment-card-footer">
                            <?php if ($avail): ?>
                                <form action="/intent/order" method="post" class="inline-form" style="flex:1">
                                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <select name="table_id" aria-label="Choisir une table">
                                        <option value="">Table…</option>
                                        <?php foreach ($tables as $t): ?>
                                            <option value="<?= (int) $t['id'] ?>"><?= e($t['code']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Commander</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted text-sm">Momentanément épuisé</span>
                            <?php endif; ?>

                            <?php if ($isManager): ?>
                                <div class="inline-actions">
                                    <a class="btn btn-secondary btn-sm" href="/catalog/<?= (int) $p['id'] ?>/edit" title="Modifier"><?= ui_icon('edit', 'icon-sm') ?></a>
                                    <form action="/catalog/<?= (int) $p['id'] ?>/delete" method="post"
                                          data-confirm="Déplacer « <?= e($p['name']) ?> » vers la corbeille ?"
                                          data-confirm-title="Supprimer ce plat"
                                          data-confirm-button="Supprimer"
                                          data-confirm-tone="danger">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Supprimer"><?= ui_icon('x', 'icon-sm') ?></button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?= ui_pagination((int) $result['page'], (int) $result['total_pages'], (int) $result['total'], '/menu', $filters, 'plat(s)') ?>
    <?php endif; ?>
</div>
