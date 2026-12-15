<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1150px; margin: 32px auto; padding: 0 20px; }
        .top, .actions { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .actions { justify-content: flex-start; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 9px 13px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        .message, .error { margin: 16px 0; padding: 11px 13px; border-radius: 5px; }
        .message { background: #e8f5e9; color: #2e7d32; }
        .error { background: #ffebee; color: #b71c1c; }
        .filters { margin-top: 18px; padding: 14px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .filters form { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; }
        .filters label { display: block; margin-bottom: 5px; font-weight: bold; }
        .filters input, .filters select { min-width: 140px; padding: 8px; border: 1px solid #bbb; border-radius: 5px; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: #fff; }
        th, td { padding: 11px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: top; }
        th { background: #e9eef3; }
        th a { color: inherit; text-decoration: none; }
        th a:hover { text-decoration: underline; }
        .muted { color: #666; }
        .tag { display: inline-block; padding: 4px 8px; border-radius: 14px; background: #e8eaf6; }
        .pagination { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin: 18px 0 30px; }
        @media (max-width: 700px) { .table-wrap { overflow-x: auto; } table { min-width: 800px; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Commandes'],
];
require __DIR__ . '/../partials/breadcrumbs.php';
$statusLabels = [
    'draft' => 'Brouillon',
    'validated' => 'Validée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée',
];
?>
<main>
    <div class="top">
        <div>
            <h1>Commandes</h1>
            <p class="muted">Consultation et suivi des commandes et de leurs lignes.</p>
        </div>
        <?php if ($canCreate): ?><a class="btn" href="/commandes/nouvelle">Créer une commande</a><?php endif; ?>
    </div>

    <?php if (!empty($success)): ?><p class="message"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if (!empty($filterError)): ?><p class="error"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <?php
    $filters = ['q' => $search, 'statut' => $statusFilter, 'du' => $dateFrom, 'au' => $dateTo, 'retard' => $overdueFilter ? '1' : ''];
    $sortLink = static function (string $column) use ($filters, $sort, $direction): string {
        $query = $filters;
        $query['sort'] = $column;
        $query['dir'] = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        return '/commandes?' . http_build_query($query);
    };
    $sortIndicator = static function (string $column) use ($sort, $direction): string {
        return $sort !== $column ? '↕' : ($direction === 'asc' ? '↑' : '↓');
    };
    ?>
    <section class="filters">
        <form method="get" action="/commandes">
            <div>
                <label for="q">Recherche</label>
                <input id="q" name="q" type="search" data-search-debounce placeholder="N° commande, client, produit"
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="">Tous</option>
                    <?php foreach ($statusLabels as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $statusFilter === $value ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="du">Du</label>
                <input id="du" name="du" type="date" value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="au">Au</label>
                <input id="au" name="au" type="date" value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="retard">
                    <input id="retard" name="retard" type="checkbox" value="1" <?= $overdueFilter ? 'checked' : '' ?>>
                    Commandes en retard
                </label>
            </div>
            <div>
                <button class="btn" type="submit">Filtrer</button>
                <a class="btn secondary" href="/commandes">Réinitialiser</a>
            </div>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="dir" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
        </form>
    </section>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th aria-sort="<?= $sort === 'numero_commande' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('numero_commande'), ENT_QUOTES, 'UTF-8') ?>">N° commande <?= $sortIndicator('numero_commande') ?></a></th>
                <th aria-sort="<?= $sort === 'date_commande' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('date_commande'), ENT_QUOTES, 'UTF-8') ?>">Date <?= $sortIndicator('date_commande') ?></a></th>
                <th aria-sort="<?= $sort === 'client' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('client'), ENT_QUOTES, 'UTF-8') ?>">Client <?= $sortIndicator('client') ?></a></th>
                <th>Point de vente</th>
                <th>Lignes</th>
                <th aria-sort="<?= $sort === 'montant_net' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('montant_net'), ENT_QUOTES, 'UTF-8') ?>">Total net <?= $sortIndicator('montant_net') ?></a></th>
                <th aria-sort="<?= $sort === 'statut' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('statut'), ENT_QUOTES, 'UTF-8') ?>">Statut <?= $sortIndicator('statut') ?></a></th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if ($commandes === []): ?>
                <tr><td colspan="8">
                    <?= $search === '' && $statusFilter === '' && $dateFrom === '' && $dateTo === '' && !$overdueFilter
                        ? 'Aucune commande enregistrée pour le moment.'
                        : 'Aucune commande ne correspond à ces critères. Modifiez la recherche ou réinitialisez les filtres.' ?>
                </td></tr>
            <?php else: ?>
                <?php foreach ($commandes as $commande): ?>
                    <tr>
                        <td><?= htmlspecialchars($commande['numero_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(trim(($commande['client']['prenom'] ?? '') . ' ' . ($commande['client']['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($commande['point_vente']['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= count($commande['lignes']) ?></td>
                        <td><?= number_format((float) $commande['montant_net'], 2, ',', ' ') ?> Ar</td>
                        <td><span class="tag"><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><a class="btn secondary" href="/commandes/<?= (int) $commande['id'] ?>">Détail</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php
    $pageQuery = $filters;
    $pageQuery['sort'] = $sort;
    $pageQuery['dir'] = $direction;
    ?>
    <nav class="pagination" aria-label="Pagination des commandes">
        <span class="muted">Page <?= (int) $page ?> / <?= (int) $totalPages ?> (<?= (int) $total ?> commande(s))</span>
        <?php if ($page > 1): ?>
            <?php $pageQuery['page'] = $page - 1; ?>
            <a class="btn secondary" href="/commandes?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <?php $pageQuery['page'] = $page + 1; ?>
            <a class="btn secondary" href="/commandes?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
        <?php endif; ?>
    </nav>
</main>
<?php require __DIR__ . '/../partials/debounced-search.php'; ?>
</body>
</html>
