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
    <div class="dashboard-grid">
        <section class="dashboard-card" aria-labelledby="daily-orders-heading">
            <h1 id="daily-orders-heading">Commandes du jour</h1>
            <p class="muted">Commandes créées le <?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?>, tous statuts confondus.</p>
            <p class="metric" aria-label="<?= (int) $ordersCount ?> commandes"><?= (int) $ordersCount ?></p>
            <p class="muted"><?= (int) $ordersCount === 1 ? 'commande enregistrée' : 'commandes enregistrées' ?></p>
        </section>
        <section class="dashboard-card" aria-labelledby="daily-revenue-heading">
            <h2 id="daily-revenue-heading">Chiffre d'affaires du jour</h2>
            <p class="muted">Montant net des commandes livrées créées le <?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
            <p class="metric"><?= number_format((float) $deliveredRevenue, 2, ',', ' ') ?> Ar</p>
        </section>
        <section class="dashboard-card" aria-labelledby="pending-orders-heading">
            <h2 id="pending-orders-heading">Commandes en attente</h2>
            <p class="muted">Commandes en brouillon ou validées, créées le <?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
            <p class="metric" aria-label="<?= (int) $pendingOrdersCount ?> commandes en attente"><?= (int) $pendingOrdersCount ?></p>
            <p class="muted"><?= (int) $pendingOrdersCount === 1 ? 'commande en attente' : 'commandes en attente' ?></p>
        </section>
    </div>
</main>
</body>
</html>
