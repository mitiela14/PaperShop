<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - PaperShop</title>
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
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Tableau de bord'],
];
require __DIR__ . '/../partials/breadcrumbs.php';
?>
<main>
    <section class="period-selector" aria-labelledby="period-heading">
        <h2 id="period-heading">Choix de la période</h2>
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
                    Période
                    <select id="periode" name="periode">
                        <option value="aujourdhui" <?= $periodCode === 'aujourdhui' ? 'selected' : '' ?>>Aujourd'hui</option>
                        <option value="7j" <?= $periodCode === '7j' ? 'selected' : '' ?>>7 derniers jours</option>
                        <option value="30j" <?= $periodCode === '30j' ? 'selected' : '' ?>>30 derniers jours</option>
                        <option value="mois" <?= $periodCode === 'mois' ? 'selected' : '' ?>>Mois en cours</option>
                        <option value="personnalise" <?= $periodCode === 'personnalise' ? 'selected' : '' ?>>Période personnalisée</option>
                    </select>
                </label>
                <label for="du">
                    Du (période personnalisée)
                    <input id="du" name="du" type="date" value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <label for="au">
                    Au (période personnalisée)
                    <input id="au" name="au" type="date" value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>">
                </label>
                <button class="btn" type="submit">Appliquer</button>
            </div>
        </form>
        <p class="muted">Le compteur « Commandes du jour » reste fixé à aujourd'hui. Le chiffre d'affaires et les commandes en attente suivent la période choisie.</p>
    </section>
    <div class="dashboard-grid">
        <section class="dashboard-card" aria-labelledby="low-stock-heading">
            <h2 id="low-stock-heading"><span aria-hidden="true">⚠</span> Stock bas</h2>
            <p class="muted">Produits dont le stock est inférieur ou égal à leur seuil d’alerte individuel.</p>
            <p class="metric" aria-label="<?= (int) $lowStockCount ?> produits en stock bas"><?= (int) $lowStockCount ?></p>
            <p>
                <a href="/produits?stock_bas=1">Voir les produits en stock bas</a>
            </p>
        </section>
        <section class="dashboard-card" aria-labelledby="overdue-orders-heading">
            <h2 id="overdue-orders-heading"><span aria-hidden="true">⚠</span> Commandes en retard</h2>
            <p class="muted">Commandes brouillon ou validées depuis plus de 7 jours.</p>
            <p class="metric" aria-label="<?= (int) $overdueOrdersCount ?> commandes en retard"><?= (int) $overdueOrdersCount ?></p>
            <p>
                <a href="/commandes?retard=1">Voir les commandes en retard</a>
            </p>
        </section>
        <section class="dashboard-card" aria-labelledby="daily-orders-heading">
            <h1 id="daily-orders-heading">Commandes du jour</h1>
            <p class="muted">Commandes créées le <?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?>, tous statuts confondus.</p>
            <p class="metric" aria-label="<?= (int) $ordersCount ?> commandes"><?= (int) $ordersCount ?></p>
            <p class="muted"><?= (int) $ordersCount === 1 ? 'commande enregistrée' : 'commandes enregistrées' ?></p>
        </section>
        <section class="dashboard-card" aria-labelledby="daily-revenue-heading">
            <h2 id="daily-revenue-heading">Chiffre d'affaires</h2>
            <p class="muted">Montant net des commandes livrées <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
            <p class="metric"><?= number_format((float) $deliveredRevenue, 2, ',', ' ') ?> Ar</p>
        </section>
        <section class="dashboard-card" aria-labelledby="pending-orders-heading">
            <h2 id="pending-orders-heading">Commandes en attente</h2>
            <p class="muted">Commandes en brouillon ou validées <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
            <p class="metric" aria-label="<?= (int) $pendingOrdersCount ?> commandes en attente"><?= (int) $pendingOrdersCount ?></p>
            <p class="muted"><?= (int) $pendingOrdersCount === 1 ? 'commande en attente' : 'commandes en attente' ?></p>
        </section>
    </div>
    <section class="chart-section" aria-labelledby="revenue-chart-heading">
        <h2 id="revenue-chart-heading">Évolution du chiffre d'affaires</h2>
        <p class="muted">Chiffre d'affaires livré <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($chart['granularityLabel'], ENT_QUOTES, 'UTF-8') ?>.</p>
        <?php if ($chartMaxRevenue <= 0): ?>
            <p class="muted">Aucun chiffre d'affaires livré sur cette période.</p>
        <?php endif; ?>
        <div class="chart-scroll">
            <div class="chart-bars" role="img" aria-label="Graphique en barres du chiffre d'affaires livré <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($chart['granularityLabel'], ENT_QUOTES, 'UTF-8') ?>. Les valeurs détaillées sont dans le tableau suivant.">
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
                <caption class="visually-hidden">Données du graphique du chiffre d'affaires</caption>
                <thead>
                    <tr>
                        <th scope="col">Période</th>
                        <th scope="col">Chiffre d'affaires livré (Ar)</th>
                        <th scope="col">Commandes</th>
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
