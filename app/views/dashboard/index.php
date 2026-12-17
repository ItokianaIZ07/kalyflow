<?php require_once __DIR__ . '/../partials/helpers.php'; ?>
<?php
$days = $days ?? 7;
$series = $stats['daily_series'] ?? [];
$maxRev = 1.0;
foreach ($series as $row) {
    $maxRev = max($maxRev, (float) $row['revenue']);
}
$topProducts = $stats['top_products'] ?? [];
$byCategory = $stats['by_category'] ?? [];
$catTotal = 0.0;
foreach ($byCategory as $c) {
    $catTotal += (float) $c['revenue'];
}
$catTotal = max($catTotal, 1.0);
?>
<div class="page-header">
    <div>
        <p class="eyebrow">Pilotage de la gargote</p>
        <h1>Tableau de bord</h1>
        <p class="subtitle">Indicateurs du jour, suivi des tables et évolution du chiffre d'affaires.</p>
    </div>

    <div class="dashboard-alerts" aria-label="Alertes opérationnelles">
        <?php if ((int) ($stats['low_stock_count'] ?? 0) > 0): ?>
            <a class="alert-card alert-warning" href="/menu?availability=low">
                <?= ui_icon('box', 'icon-lg') ?>
                <div>
                    <strong><?= (int) $stats['low_stock_count'] ?> produit(s) en stock bas</strong>
                    <span>Seuil fixé à 5 portions ou moins.</span>
                </div>
                <span aria-hidden="true">Voir la liste →</span>
            </a>
        <?php endif; ?>
        <?php if ((int) ($stats['overdue_orders'] ?? 0) > 0): ?>
            <a class="alert-card alert-danger" href="/orders?late=1">
                <?= ui_icon('clock', 'icon-lg') ?>
                <div>
                    <strong><?= (int) $stats['overdue_orders'] ?> commande(s) en retard</strong>
                    <span>Commande active depuis plus de 45 minutes.</span>
                </div>
                <span aria-hidden="true">Voir la liste →</span>
            </a>
        <?php endif; ?>
    </div>
    <form method="get" action="/dashboard" class="dashboard-period-filter">
        <label for="days">Période</label>
        <select id="days" name="days" class="select" data-autosubmit>
            <option value="7"<?= $days === 7 ? ' selected' : '' ?>>7 derniers jours</option>
            <option value="14"<?= $days === 14 ? ' selected' : '' ?>>14 derniers jours</option>
            <option value="30"<?= $days === 30 ? ' selected' : '' ?>>30 derniers jours</option>
        </select>
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top"><span>Commandes du jour</span><span class="stat-icon blue"><?= ui_icon('clipboard') ?></span></div>
        <div class="stat-value mono"><?= (int) ($stats['today_orders'] ?? 0) ?></div>
        <div class="stat-foot">Saisies aujourd'hui</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>CA du jour</span><span class="stat-icon green"><?= ui_icon('check-circle') ?></span></div>
        <div class="stat-value mono"><?= e(ui_money($stats['today_revenue'] ?? 0)) ?></div>
        <div class="stat-foot">Commandes servies &amp; payées</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Commandes actives</span><span class="stat-icon orange"><?= ui_icon('clock') ?></span></div>
        <div class="stat-value mono"><?= (int) ($stats['active_orders'] ?? 0) ?></div>
        <div class="stat-foot">En cours ou à encaisser</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Tables occupées</span><span class="stat-icon purple"><?= ui_icon('layers') ?></span></div>
        <div class="stat-value mono"><?= (int) ($stats['occupied_tables'] ?? 0) ?> / <?= (int) ($stats['total_tables'] ?? 0) ?></div>
        <div class="stat-foot"><a class="link" href="/tables">Voir le plan des tables →</a></div>
    </div>
</div>

<div class="card request-trend-card">
    <div class="card-header">
        <div>
            <h2>Évolution des ventes (<?= $days ?> derniers jours)</h2>
            <p>Chiffre d'affaires journalier hors commandes annulées.</p>
        </div>
    </div>
    <div class="card-body">
        <?php if ($series === []): ?>
            <p class="text-muted">Pas encore de données sur cette période.</p>
        <?php else: ?>
            <div class="request-trend-scroll">
                <svg class="request-trend-chart" viewBox="0 0 720 210" role="img" aria-label="Graphique des ventes journalières">
                    <line class="request-chart-gridline" x1="40" y1="20" x2="700" y2="20" />
                    <line class="request-chart-gridline" x1="40" y1="90" x2="700" y2="90" />
                    <line class="request-chart-gridline" x1="40" y1="160" x2="700" y2="160" />
                    <?php
                    $count = count($series);
                    $slotW = 640 / max($count, 1);
                    $barW = min(46, max(18, $slotW * 0.58));
                    foreach ($series as $i => $row):
                        $rev = (float) $row['revenue'];
                        $h = max(4, ($rev / $maxRev) * 130);
                        $x = 50 + $i * $slotW + ($slotW - $barW) / 2;
                        $y = 160 - $h;
                    ?>
                        <rect class="request-chart-bar" x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= round($barW, 1) ?>" height="<?= round($h, 1) ?>" rx="5">
                            <title><?= e($row['day']) ?> : <?= e(ui_money($rev)) ?> (<?= (int) $row['orders_count'] ?> cmd)</title>
                        </rect>
                        <text class="request-chart-axis" x="<?= round($x + $barW / 2, 1) ?>" y="182" text-anchor="middle"><?= e(date('d/m', strtotime($row['day']))) ?></text>
                    <?php endforeach; ?>
                </svg>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h2>Top plats commandés</h2></div>
        <div class="card-body">
            <?php if ($topProducts === []): ?>
                <p class="text-muted">Aucune vente enregistrée.</p>
            <?php else: ?>
                <div class="dist">
                    <?php $maxQty = max(1, (int) ($topProducts[0]['total_qty'] ?? 1)); ?>
                    <?php foreach ($topProducts as $tp): ?>
                        <?php $pct = min(100, round(((int) $tp['total_qty'] / $maxQty) * 100)); ?>
                        <div class="dist-row">
                            <div class="dist-head">
                                <strong><?= e($tp['name']) ?></strong>
                                <span class="mono text-muted"><?= (int) $tp['total_qty'] ?> portions · <?= e(ui_money($tp['total_sales'])) ?></span>
                            </div>
                            <div class="progress ok"><span style="width:<?= $pct ?>%"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Répartition par catégorie</h2></div>
        <div class="card-body">
            <div class="dist">
                <?php foreach ($byCategory as $bc): ?>
                    <?php $pct = round(((float) $bc['revenue'] / $catTotal) * 100); ?>
                    <div class="dist-row">
                        <div class="dist-head">
                            <strong><?= e($bc['name']) ?></strong>
                            <span class="mono text-muted"><?= e(ui_money($bc['revenue'])) ?> (<?= $pct ?>%)</span>
                        </div>
                        <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Dernières commandes</h2>
        <a class="row-link" href="/orders">Toutes les commandes <?= ui_icon('arrow-right', 'icon-sm') ?></a>
    </div>
    <div class="card-body flush table-wrap">
        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Table</th>
                    <th>Client</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats['recent_orders'] ?? [] as $ro): ?>
                    <tr>
                        <td><a class="row-link mono" href="/orders/<?= (int) $ro['id'] ?>"><?= e($ro['order_number']) ?></a></td>
                        <td><span class="category-tag"><?= e($ro['table_code']) ?></span></td>
                        <td><?= e($ro['customer_name'] ?? 'Passage') ?></td>
                        <td class="mono fw-700"><?= e(ui_money($ro['total_amount'])) ?></td>
                        <td><?= ui_badge($ro['status']) ?></td>
                        <td class="text-muted text-sm"><?= e(ui_date($ro['created_at'], true)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
