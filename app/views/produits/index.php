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
        .filters { margin-top: 18px; padding: 14px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .filters form { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; }
        .filters label { display: block; margin-bottom: 5px; font-weight: bold; }
        .filters input[type="search"], .filters select { min-width: 150px; padding: 8px; border: 1px solid #bbb; border-radius: 5px; }
        .filters .check { display: flex; gap: 7px; align-items: center; padding-bottom: 9px; }
        .filters .check label { margin: 0; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
        th { background: #e9eef3; }
        th a { color: inherit; text-decoration: none; }
        th a:hover { text-decoration: underline; }
        .muted { color: #666; }
        form { margin: 0; }
        .pagination { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 18px 0 30px; }
        .table-wrap table { min-width: 760px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Produits']]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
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

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <?php
    $sortQuery = [
        'q' => $search,
        'categorie' => $categoryFilter,
        'actif' => $activeFilter,
        'stock_bas' => $lowStockFilter,
    ];
    $sortLink = static function (string $column) use ($sortQuery, $sort, $direction): string {
        $query = $sortQuery;
        $query['sort'] = $column;
        $query['dir'] = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        return '/produits?' . http_build_query($query);
    };
    $sortIndicator = static function (string $column) use ($sort, $direction): string {
        if ($sort !== $column) {
            return '↕';
        }
        return $direction === 'asc' ? '↑' : '↓';
    };
    ?>
    <div class="filters">
        <form method="get" action="/produits">
            <div>
                <label for="q">Recherche</label>
                <input id="q" name="q" type="search" data-search-debounce placeholder="Nom, référence, catégorie"
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="categorie">Catégorie</label>
                <select id="categorie" name="categorie">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryFilter === (string) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="actif">État</label>
                <select id="actif" name="actif">
                    <option value="">Tous</option>
                    <option value="1" <?= $activeFilter === '1' ? 'selected' : '' ?>>Actif</option>
                    <option value="0" <?= $activeFilter === '0' ? 'selected' : '' ?>>Désactivé</option>
                </select>
            </div>
            <div class="check">
                <input id="stock_bas" name="stock_bas" type="checkbox" value="1" <?= $lowStockFilter === '1' ? 'checked' : '' ?>>
                <label for="stock_bas">Stock bas</label>
            </div>
            <div>
                <button class="btn" type="submit">Rechercher</button>
                <a class="btn secondary" href="/produits">Réinitialiser</a>
            </div>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="dir" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
        </form>
    </div>

    <div class="table-wrap" role="region" aria-label="Tableau des produits" tabindex="0">
    <table>
        <thead>
        <tr>
            <th aria-sort="<?= $sort === 'reference' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('reference'), ENT_QUOTES, 'UTF-8') ?>">Référence <?= $sortIndicator('reference') ?></a></th>
            <th aria-sort="<?= $sort === 'nom' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('nom'), ENT_QUOTES, 'UTF-8') ?>">Produit <?= $sortIndicator('nom') ?></a></th>
            <th aria-sort="<?= $sort === 'categorie' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('categorie'), ENT_QUOTES, 'UTF-8') ?>">Catégorie <?= $sortIndicator('categorie') ?></a></th>
            <th aria-sort="<?= $sort === 'prix_vente' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('prix_vente'), ENT_QUOTES, 'UTF-8') ?>">Prix de vente <?= $sortIndicator('prix_vente') ?></a></th>
            <th aria-sort="<?= $sort === 'quantite_stock' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('quantite_stock'), ENT_QUOTES, 'UTF-8') ?>">Stock <?= $sortIndicator('quantite_stock') ?></a></th>
            <th aria-sort="<?= $sort === 'actif' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('actif'), ENT_QUOTES, 'UTF-8') ?>">État <?= $sortIndicator('actif') ?></a></th>
            <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php if ($produits === []): ?>
            <tr><td colspan="<?= $canManage ? 7 : 6 ?>">
                <?= $search === '' && $categoryFilter === '' && $activeFilter === '' && $lowStockFilter === ''
                    ? 'Aucun produit enregistré pour le moment.'
                    : 'Aucun produit ne correspond à ces critères. Modifiez la recherche ou réinitialisez les filtres.' ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($produits as $product): ?>
                <tr>
                    <td><?= htmlspecialchars($product['reference'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <strong><a href="/produits/<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></a></strong>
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
                                    <?= \App\Support\Csrf::field() ?>
                                    <button class="btn <?= (int) $product['actif'] === 1 ? 'danger' : 'success' ?>" type="submit">
                                        <?= (int) $product['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?>
                                    </button>
                                </form>
                                <form method="post" action="/produits/<?= (int) $product['id'] ?>/supprimer"
                                      onsubmit="return confirm('Supprimer ce produit (suppression logique) ?');">
                                    <?= \App\Support\Csrf::field() ?>
                                    <button class="btn danger" type="submit">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <?php
    $pageQuery = $sortQuery;
    $pageQuery['sort'] = $sort;
    $pageQuery['dir'] = $direction;
    ?>
    <nav class="pagination" aria-label="Pagination des produits">
        <span class="muted">Page <?= (int) $page ?> / <?= (int) $totalPages ?> (<?= (int) $total ?> produit(s))</span>
        <?php if ($page > 1): ?>
            <?php $pageQuery['page'] = $page - 1; ?>
            <a class="btn secondary" href="/produits?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <?php $pageQuery['page'] = $page + 1; ?>
            <a class="btn secondary" href="/produits?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
        <?php endif; ?>
    </nav>
    <p><a href="/">Retour à l’accueil</a></p>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
<?php require __DIR__ . '/../partials/debounced-search.php'; ?>
</body>
</html>
