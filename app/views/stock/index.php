<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mouvements de stock - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1150px; margin: 32px auto; padding: 0 20px; }
        .top { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .btn { display: inline-block; padding: 9px 13px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        .message, .error { margin: 16px 0; padding: 11px 13px; border-radius: 5px; }
        .message { background: #e8f5e9; color: #2e7d32; }
        .error { background: #ffebee; color: #b71c1c; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: #fff; }
        th, td { padding: 11px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: top; }
        th { background: #e9eef3; }
        .muted { color: #666; }
        .tag { display: inline-block; padding: 4px 8px; border-radius: 14px; background: #e8eaf6; }
        @media (max-width: 700px) { .table-wrap { overflow-x: auto; } table { min-width: 760px; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Mouvements de stock'],
];
require __DIR__ . '/../partials/breadcrumbs.php';
$sortLink = static function (string $column) use ($sort, $direction): string {
    $query = [
        'sort' => $column,
        'dir' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc',
    ];

    return '/mouvements-stock?' . http_build_query($query);
};
$sortIndicator = static function (string $column) use ($sort, $direction): string {
    return $sort !== $column ? '↕' : ($direction === 'asc' ? '↑' : '↓');
};
?>
<main>
    <div class="top">
        <div>
            <h1>Mouvements de stock</h1>
            <p class="muted">Historique des entrées, sorties et ajustements par produit.</p>
        </div>
        <a class="btn" href="/mouvements-stock/nouveau">Nouveau mouvement</a>
    </div>

    <?php if (!empty($success)): ?>
        <p class="message"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if (!empty($filterError)): ?>
        <p class="error"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th aria-sort="<?= $sort === 'numero_mouvement' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('numero_mouvement'), ENT_QUOTES, 'UTF-8') ?>">N° mouvement <?= $sortIndicator('numero_mouvement') ?></a></th>
                <th aria-sort="<?= $sort === 'type_mouvement' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('type_mouvement'), ENT_QUOTES, 'UTF-8') ?>">Type <?= $sortIndicator('type_mouvement') ?></a></th>
                <th aria-sort="<?= $sort === 'produit' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('produit'), ENT_QUOTES, 'UTF-8') ?>">Produits concernés <?= $sortIndicator('produit') ?></a></th>
                <th aria-sort="<?= $sort === 'point_vente' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('point_vente'), ENT_QUOTES, 'UTF-8') ?>">Point de vente <?= $sortIndicator('point_vente') ?></a></th>
                <th aria-sort="<?= $sort === 'utilisateur' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('utilisateur'), ENT_QUOTES, 'UTF-8') ?>">Utilisateur <?= $sortIndicator('utilisateur') ?></a></th>
                <th aria-sort="<?= $sort === 'date_mouvement' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('date_mouvement'), ENT_QUOTES, 'UTF-8') ?>">Date <?= $sortIndicator('date_mouvement') ?></a></th>
                <th aria-sort="<?= $sort === 'statut' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('statut'), ENT_QUOTES, 'UTF-8') ?>">Statut <?= $sortIndicator('statut') ?></a></th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if ($mouvements === []): ?>
                <tr><td colspan="8">Aucun mouvement de stock enregistré pour le moment.</td></tr>
            <?php else: ?>
                <?php foreach ($mouvements as $movement): ?>
                    <tr>
                        <td><?= htmlspecialchars($movement['numero_mouvement'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="tag"><?= htmlspecialchars($movement['type_mouvement'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <?php foreach ($movement['produits'] as $index => $product): ?>
                                <?php if ($index > 0): ?><br><?php endif; ?>
                                <?= htmlspecialchars($product['reference'] . ' — ' . $product['nom'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="muted">(<?= (int) $product['quantite'] ?>)</span>
                            <?php endforeach; ?>
                        </td>
                        <td><?= htmlspecialchars($movement['point_vente_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($movement['utilisateur_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($movement['date_mouvement'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($movement['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a class="btn secondary" href="/mouvements-stock/<?= (int) $movement['id'] ?>">Détail</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
