<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?> - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 800px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 24px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .muted { color: #666; }
        .details { display: grid; grid-template-columns: minmax(150px, 1fr) 2fr; gap: 12px 20px; margin: 24px 0; }
        dt { font-weight: bold; color: #51465d; }
        dd { margin: 0; overflow-wrap: anywhere; }
        .status { display: inline-block; padding: 4px 9px; border-radius: 20px; background: #e8f5e9; color: #2e7d32; }
        .inactive { background: #ffebee; color: #b71c1c; }
        .low-stock { color: #b71c1c; font-weight: bold; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        .btn { display: inline-block; padding: 10px 14px; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; }
        .secondary { background: #607d8b; }
        @media (max-width: 520px) { .details { grid-template-columns: 1fr; gap: 5px; } dd { margin-bottom: 12px; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Produits', 'href' => '/produits'],
    ['label' => $product['nom']],
];
require __DIR__ . '/../partials/breadcrumbs.php';
?>
<main>
    <section class="card">
        <p class="muted">Référence : <?= htmlspecialchars($product['reference'], ENT_QUOTES, 'UTF-8') ?></p>
        <h1><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></h1>

        <dl class="details">
            <dt>Catégorie</dt>
            <dd><?= htmlspecialchars($product['categorie_nom'], ENT_QUOTES, 'UTF-8') ?></dd>

            <dt>Description</dt>
            <dd><?= nl2br(htmlspecialchars(($product['description'] ?? '') !== '' ? $product['description'] : 'Aucune description.', ENT_QUOTES, 'UTF-8')) ?></dd>

            <dt>Prix de vente</dt>
            <dd><?= number_format((int) $product['prix_vente'], 0, ',', ' ') ?> Ar</dd>

            <dt>Quantité en stock</dt>
            <dd>
                <?= (int) $product['quantite_stock'] ?>
                <?php if ((int) $product['quantite_stock'] <= (int) $product['seuil_alerte']): ?>
                    <span class="low-stock"> — Stock bas</span>
                <?php endif; ?>
            </dd>

            <dt>Seuil d’alerte</dt>
            <dd><?= (int) $product['seuil_alerte'] ?></dd>

            <dt>État</dt>
            <dd>
                <span class="status <?= (int) $product['actif'] === 1 ? '' : 'inactive' ?>">
                    <?= (int) $product['actif'] === 1 ? 'Actif' : 'Désactivé' ?>
                </span>
            </dd>

            <dt>Créé le</dt>
            <dd><?= htmlspecialchars($product['date_creation'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>

            <dt>Modifié le</dt>
            <dd><?= htmlspecialchars($product['date_modification'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>

        <div class="actions">
            <?php if ($canManage): ?>
                <a class="btn" href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier le produit</a>
            <?php endif; ?>
            <a class="btn secondary" href="/produits">Retour à la liste</a>
        </div>
    </section>
</main>
</body>
</html>
