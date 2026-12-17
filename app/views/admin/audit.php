<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$items = $result['items'] ?? [];
$filters = $filters ?? [];
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Administration · Niveau 3</p>
        <h1>Journal d'audit</h1>
        <p class="subtitle">Historique des actions critiques effectuées sur la plateforme.</p>
    </div>
</div>

<form class="catalog-toolbar" method="get" action="/admin/audit" data-live-filter="#audit-results">
    <div class="search-box">
        <?= ui_icon('search', 'icon-sm') ?>
        <input type="search" name="q" placeholder="Action, détail, utilisateur…" value="<?= e($filters['q'] ?? '') ?>">
    </div>
    <select class="catalog-select" name="entity" aria-label="Entité">
        <option value="">Toutes les entités</option>
        <?php foreach (['order' => 'Commandes', 'product' => 'Plats', 'customer' => 'Clients', 'table' => 'Tables', 'user' => 'Utilisateurs'] as $k => $lbl): ?>
            <option value="<?= $k ?>"<?= ($filters['entity'] ?? '') === $k ? ' selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
    </select>
    <input class="catalog-select" type="date" name="date" aria-label="Date" value="<?= e($filters['date'] ?? '') ?>">
    <a class="catalog-reset" href="/admin/audit" data-reset>Réinitialiser</a>
</form>

<div id="audit-results">
    <div class="card">
        <div class="card-body flush table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Entité</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $a): ?>
                        <tr>
                            <td class="text-muted text-sm nowrap"><?= e(ui_date($a['created_at'], true)) ?></td>
                            <td><?= e($a['username'] ?? 'Système') ?></td>
                            <td><span class="category-tag mono"><?= e($a['action']) ?></span></td>
                            <td class="mono"><?= e($a['entity_type']) ?><?= $a['entity_id'] ? ' #' . (int) $a['entity_id'] : '' ?></td>
                            <td><?= e($a['details'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= ui_pagination((int) $result['page'], (int) $result['total_pages'], (int) $result['total'], '/admin/audit', $filters, 'entrée(s)') ?>
    </div>
</div>
