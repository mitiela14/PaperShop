<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail du mouvement - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 900px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 24px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .details { display: grid; grid-template-columns: minmax(150px, 1fr) 2fr; gap: 12px 20px; margin: 20px 0 28px; }
        dt { font-weight: bold; color: #51465d; }
        dd { margin: 0; overflow-wrap: anywhere; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #e9eef3; }
        .btn { display: inline-block; margin-top: 20px; padding: 10px 14px; border-radius: 5px; background: #607d8b; color: #fff; text-decoration: none; }
        @media (max-width: 520px) { .details { grid-template-columns: 1fr; gap: 5px; } dd { margin-bottom: 12px; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Mouvements de stock', 'href' => '/mouvements-stock'],
    ['label' => $movement['numero_mouvement']],
];
require __DIR__ . '/../partials/breadcrumbs.php';
?>
<main>
    <section class="card">
        <h1>Mouvement <?= htmlspecialchars($movement['numero_mouvement'], ENT_QUOTES, 'UTF-8') ?></h1>
        <dl class="details">
            <dt>Type</dt>
            <dd><?= htmlspecialchars($movement['type_mouvement'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Point de vente</dt>
            <dd><?= htmlspecialchars($movement['point_vente_nom'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Motif</dt>
            <dd><?= nl2br(htmlspecialchars(($movement['motif'] ?? '') !== '' ? $movement['motif'] : '-', ENT_QUOTES, 'UTF-8')) ?></dd>
            <dt>Enregistré par</dt>
            <dd><?= htmlspecialchars($movement['utilisateur_nom'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Date</dt>
            <dd><?= htmlspecialchars($movement['date_mouvement'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Statut</dt>
            <dd><?= htmlspecialchars($movement['statut'], ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>

        <h2>Produits concernés</h2>
        <table>
            <thead><tr><th>Référence</th><th>Produit</th><th>Quantité du mouvement</th></tr></thead>
            <tbody>
            <?php foreach ($movement['produits'] as $product): ?>
                <tr>
                    <td><?= htmlspecialchars($product['reference'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $product['quantite'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <a class="btn" href="/mouvements-stock">Retour à la liste</a>
    </section>
</main>
</body>
</html>
