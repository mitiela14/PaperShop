<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produits - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1150px; margin: 32px auto; padding: 0 20px; }
        .top, .actions { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .actions { justify-content: flex-start; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 9px 13px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        .danger { background: #c62828; }
        .success { background: #2e7d32; }
        .message, .error { margin: 16px 0; padding: 11px 13px; border-radius: 5px; }
        .message { background: #e8f5e9; color: #2e7d32; }
        .error { background: #ffebee; color: #b71c1c; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
        th { background: #e9eef3; }
        .muted { color: #666; }
        form { margin: 0; }
    </style>
</head>
<body>
<main>
    <div class="top">
        <div>
            <h1>Produits</h1>
            <p class="muted">Catalogue et niveaux de stock.</p>
        </div>
        <?php if ($canManage): ?>
            <a class="btn" href="/produits/nouveau">Ajouter un produit</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($success)): ?>
        <p class="message"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <table>
        <thead>
        <tr>
            <th>Référence</th>
            <th>Produit</th>
            <th>Catégorie</th>
            <th>Prix de vente</th>
            <th>Stock</th>
            <th>État</th>
            <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php if ($produits === []): ?>
            <tr><td colspan="<?= $canManage ? 7 : 6 ?>">Aucun produit trouvé.</td></tr>
        <?php else: ?>
            <?php foreach ($produits as $product): ?>
                <tr>
                    <td><?= htmlspecialchars($product['reference'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <strong><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if (!empty($product['description'])): ?>
                            <br><span class="muted"><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($product['categorie_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= number_format((int) $product['prix_vente'], 0, ',', ' ') ?> Ar</td>
                    <td>
                        <?= (int) $product['quantite_stock'] ?>
                        <?php if ((int) $product['quantite_stock'] <= (int) $product['seuil_alerte']): ?>
                            <strong class="error"> (stock bas)</strong>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $product['actif'] === 1 ? 'Actif' : 'Désactivé' ?></td>
                    <?php if ($canManage): ?>
                        <td>
                            <div class="actions">
                                <a class="btn secondary" href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier</a>
                                <form method="post" action="/produits/<?= (int) $product['id'] ?>/etat"
                                      onsubmit="return confirm('<?= (int) $product['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?> ce produit ?');">
                                    <button class="btn <?= (int) $product['actif'] === 1 ? 'danger' : 'success' ?>" type="submit">
                                        <?= (int) $product['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    <p><a href="/">Retour à l’accueil</a></p>
</main>
</body>
</html>
