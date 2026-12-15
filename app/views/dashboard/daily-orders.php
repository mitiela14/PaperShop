<!DOCTYPE html>
<html lang="<?= $language === 'en' ? 'en' : 'fr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $language === 'en' ? 'Dashboard' : 'Tableau de bord' ?> - PaperShop</title>
    <style>
        main { max-width: 960px; margin: 32px auto; padding: 0 20px; }
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
        .dashboard-card { min-width: 0; padding: 24px; border: 1px solid #EADFF0; border-radius: 12px; background: #fff; box-shadow: 0 8px 24px rgba(124, 87, 167, .08); }
        .dashboard-card h1, .dashboard-card h2 { margin-top: 0; font-size: 1.25rem; }
        .metric { margin: 12px 0 4px; color: #7C57A7; font-size: clamp(2.5rem, 12vw, 4rem); font-weight: 700; line-height: 1; }
        .muted { color: #6F6578; }
        .period-selector { margin-bottom: 20px; padding: 20px; border: 1px solid #EADFF0; border-radius: 12px; background: #fff; }
        .period-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; align-items: end; }
        .period-fields label { display: grid; gap: 6px; font-weight: 600; }
        .period-fields button { justify-self: start; }
        .period-errors { margin-bottom: 16px; padding: 12px; border: 1px solid #F0C3CA; border-radius: 8px; background: #FFF1F2; color: #8F2634; }
        .chart-section { margin-top: 24px; padding: 24px; border: 1px solid #EADFF0; border-radius: 12px; background: #fff; box-shadow: 0 8px 24px rgba(124, 87, 167, .08); }
        .chart-section h2 { margin-top: 0; font-size: 1.25rem; }
        .chart-scroll { max-width: 100%; overflow-x: auto; }
        .chart-bars { display: flex; align-items: stretch; gap: 12px; width: max-content; min-width: 100%; height: 240px; padding: 8px 0; border-bottom: 1px solid #CBBBD6; }
        .chart-column { display: grid; flex: 0 0 76px; grid-template-rows: 28px minmax(0, 1fr) 32px; height: 100%; text-align: center; }
        .chart-value { overflow: hidden; color: #4A3F56; font-size: .68rem; text-overflow: ellipsis; white-space: nowrap; }
        .chart-track { display: flex; align-items: flex-end; justify-content: center; min-height: 0; border-radius: 7px 7px 0 0; background: #F7F3F8; }
        .chart-bar { width: 34px; border-radius: 7px 7px 0 0; background: #7C57A7; }
        .chart-label { color: #6F6578; font-size: .75rem; }
        .chart-table-wrap { max-width: 100%; margin-top: 20px; overflow-x: auto; }
        .visually-hidden { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$isEnglish = $language === 'en';
$labels = $isEnglish ? [
    'period_heading' => 'Choose a period',
    'period' => 'Period',
    'today' => 'Today',
    'last_7_days' => 'Last 7 days',
    'last_30_days' => 'Last 30 days',
    'current_month' => 'Current month',
    'custom_period' => 'Custom period',
    'from' => 'From (custom period)',
    'to' => 'To (custom period)',
    'apply' => 'Apply',
    'period_note' => 'The “Orders today” counter always shows today. Revenue and pending orders follow the selected period.',
    'low_stock' => 'Low stock',
    'low_stock_description' => 'Products at or below their individual stock threshold.',
    'view_low_stock' => 'View low-stock products',
    'overdue_orders' => 'Overdue orders',
    'overdue_description' => 'Draft or validated orders at least 7 days old.',
    'view_overdue' => 'View overdue orders',
    'orders_today' => 'Orders today',
    'created_on' => 'Orders created on',
    'all_statuses' => ', all statuses.',
    'order_recorded' => 'order recorded',
    'orders_recorded' => 'orders recorded',
    'revenue' => 'Revenue',
    'delivered_orders' => 'Net amount of orders delivered',
    'pending_orders' => 'Pending orders',
    'draft_or_validated' => 'Draft or validated orders',
    'pending_singular' => 'pending order',
    'pending_plural' => 'pending orders',
    'revenue_chart' => 'Revenue over time',
    'delivered_revenue' => 'Delivered revenue',
    'per_day' => 'per day',
    'chart_empty' => 'No delivered revenue for this period.',
    'chart_accessible' => 'Revenue chart for',
    'detailed_values' => 'Detailed values are in the following table.',
    'revenue_table' => 'Revenue chart data',
    'date_column' => 'Period',
    'revenue_column' => 'Delivered revenue (MGA)',
    'orders_column' => 'Orders',
] : [
    'period_heading' => 'Choix de la période',
    'period' => 'Période',
    'today' => 'Aujourd’hui',
    'last_7_days' => '7 derniers jours',
    'last_30_days' => '30 derniers jours',
    'current_month' => 'Mois en cours',
    'custom_period' => 'Période personnalisée',
    'from' => 'Du (période personnalisée)',
    'to' => 'Au (période personnalisée)',
    'apply' => 'Appliquer',
    'period_note' => 'Le compteur « Commandes du jour » reste fixé à aujourd’hui. Le chiffre d’affaires et les commandes en attente suivent la période choisie.',
    'low_stock' => 'Stock bas',
    'low_stock_description' => 'Produits dont le stock est inférieur ou égal à leur seuil d’alerte individuel.',
    'view_low_stock' => 'Voir les produits en stock bas',
    'overdue_orders' => 'Commandes en retard',
    'overdue_description' => 'Commandes brouillon ou validées depuis au moins 7 jours.',
    'view_overdue' => 'Voir les commandes en retard',
    'orders_today' => 'Commandes du jour',
    'created_on' => 'Commandes créées le',
    'all_statuses' => ', tous statuts confondus.',
    'order_recorded' => 'commande enregistrée',
    'orders_recorded' => 'commandes enregistrées',
    'revenue' => 'Chiffre d’affaires',
    'delivered_orders' => 'Montant net des commandes livrées',
    'pending_orders' => 'Commandes en attente',
    'draft_or_validated' => 'Commandes en brouillon ou validées',
    'pending_singular' => 'commande en attente',
    'pending_plural' => 'commandes en attente',
    'revenue_chart' => 'Évolution du chiffre d’affaires',
    'delivered_revenue' => 'Chiffre d’affaires livré',
    'per_day' => 'par jour',
    'chart_empty' => 'Aucun chiffre d’affaires livré sur cette période.',
    'chart_accessible' => 'Graphique du chiffre d’affaires livré pour',
    'detailed_values' => 'Les valeurs détaillées sont dans le tableau suivant.',
    'revenue_table' => 'Données du graphique du chiffre d’affaires',
    'date_column' => 'Période',
    'revenue_column' => 'Chiffre d’affaires livré (Ar)',
    'orders_column' => 'Commandes',
];
$granularityLabel = $chart['granularityLabel'];
$breadcrumbs = [
    ['label' => $isEnglish ? 'Home' : 'Accueil', 'href' => '/'],
    ['label' => $isEnglish ? 'Dashboard' : 'Tableau de bord'],
];
require __DIR__ . '/../partials/breadcrumbs.php';
?>
<main>
    <section class="period-selector" aria-labelledby="period-heading">
        <h2 id="period-heading"><?= htmlspecialchars($labels['period_heading'], ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($errors !== []): ?>
            <div class="period-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="get" action="/tableau-de-bord">
            <div class="period-fields">
                <label for="periode">
                    <?= htmlspecialchars($labels['period'], ENT_QUOTES, 'UTF-8') ?>
                    <select id="periode" name="periode">
                        <option value="aujourdhui" <?= $periodCode === 'aujourdhui' ? 'selected' : '' ?>><?= htmlspecialchars($labels['today'], ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="7j" <?= $periodCode === '7j' ? 'selected' : '' ?>><?= htmlspecialchars($labels['last_7_days'], ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="30j" <?= $periodCode === '30j' ? 'selected' : '' ?>><?= htmlspecialchars($labels['last_30_days'], ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="mois" <?= $periodCode === 'mois' ? 'selected' : '' ?>><?= htmlspecialchars($labels['current_month'], ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="personnalise" <?= $periodCode === 'personnalise' ? 'selected' : '' ?>><?= htmlspecialchars($labels['custom_period'], ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </label>
                <label for="du">
                    <?= htmlspecialchars($labels['from'], ENT_QUOTES, 'UTF-8') ?>
                    <input id="du" name="du" type="date" value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label for="au">
                    <?= htmlspecialchars($labels['to'], ENT_QUOTES, 'UTF-8') ?>
                    <input id="au" name="au" type="date" value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <button class="btn" type="submit"><?= htmlspecialchars($labels['apply'], ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </form>
        <p class="muted"><?= htmlspecialchars($labels['period_note'], ENT_QUOTES, 'UTF-8') ?></p>
    </section>
    <div class="dashboard-grid">
        <section class="dashboard-card" aria-labelledby="low-stock-heading">
            <h2 id="low-stock-heading"><span aria-hidden="true">⚠</span> <?= htmlspecialchars($labels['low_stock'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="muted"><?= htmlspecialchars($labels['low_stock_description'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="metric" aria-label="<?= (int) $lowStockCount ?> <?= htmlspecialchars($labels['low_stock'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) $lowStockCount ?></p>
            <p>
                <a href="/produits?stock_bas=1"><?= htmlspecialchars($labels['view_low_stock'], ENT_QUOTES, 'UTF-8') ?></a>
            </p>
        </section>
        <section class="dashboard-card" aria-labelledby="overdue-orders-heading">
            <h2 id="overdue-orders-heading"><span aria-hidden="true">⚠</span> <?= htmlspecialchars($labels['overdue_orders'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="muted"><?= htmlspecialchars($labels['overdue_description'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="metric" aria-label="<?= (int) $overdueOrdersCount ?> <?= htmlspecialchars($labels['overdue_orders'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) $overdueOrdersCount ?></p>
            <p>
                <a href="/commandes?retard=1"><?= htmlspecialchars($labels['view_overdue'], ENT_QUOTES, 'UTF-8') ?></a>
            </p>
        </section>
        <section class="dashboard-card" aria-labelledby="daily-orders-heading">
            <h1 id="daily-orders-heading"><?= htmlspecialchars($labels['orders_today'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="muted"><?= htmlspecialchars($labels['created_on'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?><?= htmlspecialchars($labels['all_statuses'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="metric" aria-label="<?= (int) $ordersCount ?> commandes"><?= (int) $ordersCount ?></p>
            <p class="muted"><?= (int) $ordersCount === 1 ? htmlspecialchars($labels['order_recorded'], ENT_QUOTES, 'UTF-8') : htmlspecialchars($labels['orders_recorded'], ENT_QUOTES, 'UTF-8') ?></p>
        </section>
        <section class="dashboard-card" aria-labelledby="daily-revenue-heading">
            <h2 id="daily-revenue-heading"><?= htmlspecialchars($labels['revenue'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="muted"><?= htmlspecialchars($labels['delivered_orders'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
            <p class="metric"><?= number_format((float) $deliveredRevenue, 2, ',', ' ') ?> Ar</p>
        </section>
        <section class="dashboard-card" aria-labelledby="pending-orders-heading">
            <h2 id="pending-orders-heading"><?= htmlspecialchars($labels['pending_orders'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="muted"><?= htmlspecialchars($labels['draft_or_validated'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
            <p class="metric" aria-label="<?= (int) $pendingOrdersCount ?> commandes en attente"><?= (int) $pendingOrdersCount ?></p>
            <p class="muted"><?= (int) $pendingOrdersCount === 1 ? htmlspecialchars($labels['pending_singular'], ENT_QUOTES, 'UTF-8') : htmlspecialchars($labels['pending_plural'], ENT_QUOTES, 'UTF-8') ?></p>
        </section>
    </div>
    <section class="chart-section" aria-labelledby="revenue-chart-heading">
        <h2 id="revenue-chart-heading"><?= htmlspecialchars($labels['revenue_chart'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="muted"><?= htmlspecialchars($labels['delivered_revenue'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($granularityLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
        <?php if ($chartMaxRevenue <= 0): ?>
            <p class="muted"><?= htmlspecialchars($labels['chart_empty'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <div class="chart-scroll">
            <div class="chart-bars" role="img" aria-label="<?= htmlspecialchars($labels['chart_accessible'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($granularityLabel, ENT_QUOTES, 'UTF-8') ?>. <?= htmlspecialchars($labels['detailed_values'], ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($chart['buckets'] as $bucket): ?>
                    <?php
                    $revenue = (float) $bucket['revenue'];
                    $barHeight = $revenue > 0 && $chartMaxRevenue > 0
                        ? max(1, ($revenue / $chartMaxRevenue) * 100)
                        : 0;
                    $formattedRevenue = number_format($revenue, 2, ',', ' ');
                    ?>
                    <div class="chart-column">
                        <span class="chart-value"><?= $formattedRevenue ?> Ar</span>
                        <div class="chart-track">
                            <div class="chart-bar" style="height: <?= $barHeight ?>%" title="<?= htmlspecialchars($bucket['tooltip'] . ' : ' . $formattedRevenue . ' Ar', ENT_QUOTES, 'UTF-8') ?>"></div>
                        </div>
                        <span class="chart-label"><?= htmlspecialchars($bucket['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="chart-table-wrap">
            <table>
                <caption class="visually-hidden"><?= htmlspecialchars($labels['revenue_table'], ENT_QUOTES, 'UTF-8') ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= htmlspecialchars($labels['date_column'], ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars($labels['revenue_column'], ENT_QUOTES, 'UTF-8') ?></th>
                        <th scope="col"><?= htmlspecialchars($labels['orders_column'], ENT_QUOTES, 'UTF-8') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chart['buckets'] as $bucket): ?>
                        <tr>
                            <th scope="row"><?= htmlspecialchars($bucket['label'], ENT_QUOTES, 'UTF-8') ?></th>
                            <td><?= number_format((float) $bucket['revenue'], 2, ',', ' ') ?></td>
                            <td><?= (int) $bucket['orders'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
