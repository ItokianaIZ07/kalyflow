<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<div class="page-header">
    <div>
        <p class="eyebrow">Organisation de la carte</p>
        <h1>Catégories de plats</h1>
    </div>
    <a class="btn btn-secondary" href="/menu"><?= ui_icon('arrow-left', 'icon-sm') ?> Retour à la carte</a>
</div>

<div class="grid grid-main">
    <div class="card">
        <div class="card-header"><h2>Catégories existantes</h2></div>
        <div class="card-body flush table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ordre</th>
                        <th>Nom</th>
                        <th>Description</th>
                        <th>Plats</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td class="mono"><?= (int) $c['sort_order'] ?></td>
                            <td><strong><?= e($c['name']) ?></strong></td>
                            <td class="text-muted"><?= e($c['description'] ?? '—') ?></td>
                            <td><span class="badge badge-neutral"><?= (int) $c['product_count'] ?></span></td>
                            <td class="actions">
                                <form action="/categories/<?= (int) $c['id'] ?>/delete" method="post" class="inline-form"
                                      data-confirm="Supprimer la catégorie « <?= e($c['name']) ?> » ?"
                                      data-confirm-title="Supprimer la catégorie"
                                      data-confirm-button="Supprimer"
                                      data-confirm-tone="danger">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Nouvelle catégorie</h2></div>
        <form class="card-body" action="/categories" method="post">
            <div class="field">
                <label for="cat-name">Nom <span class="req">*</span></label>
                <input id="cat-name" name="name" required maxlength="100" placeholder="Ex: Grillades">
            </div>
            <div class="field">
                <label for="cat-desc">Description</label>
                <textarea id="cat-desc" name="description" maxlength="255"></textarea>
            </div>
            <div class="field">
                <label for="cat-order">Ordre d'affichage</label>
                <input id="cat-order" type="number" name="sort_order" value="5" min="0">
            </div>
            <button type="submit" class="btn btn-primary w-full"><?= ui_icon('plus', 'icon-sm') ?> Ajouter</button>
        </form>
    </div>
</div>
