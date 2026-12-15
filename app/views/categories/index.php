<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 960px; margin: 40px auto; padding: 0 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; }
        .button, button { display: inline-block; border: 0; border-radius: 5px; padding: 9px 14px;
            background: #1769aa; color: white; text-decoration: none; cursor: pointer; }
        .danger { background: #c62828; }
        .secondary { background: #607d8b; }
        .message, .error { margin: 16px 0; padding: 11px 13px; border-radius: 5px; }
        .message { background: #e8f5e9; color: #2e7d32; }
        .error { background: #ffebee; color: #b71c1c; }
        .filters { margin-top: 18px; padding: 14px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .filters form { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; }
        .filters label { display: block; margin-bottom: 5px; font-weight: bold; }
        .filters input, .filters select { min-width: 160px; padding: 8px; border: 1px solid #bbb; border-radius: 5px; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: white; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #e9eef3; }
        th a { color: inherit; text-decoration: none; }
        th a:hover { text-decoration: underline; }
        .actions { display: flex; gap: 8px; }
        .inactive { color: #777; }
        .pagination { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 18px 0 30px; }
        .muted { color: #666; }
        .table-wrap table { min-width: 650px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Catégories']]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<main>
    <div class="header">
        <h1>Gestion des categories</h1>
        <?php if ($canManage): ?><a class="button" href="/categories/nouvelle">Ajouter une catégorie</a><?php endif; ?>
    </div>

    <?php require __DIR__ . '/../partials/flash.php'; ?>

    <?php
    $sortQuery = ['q' => $search, 'actif' => $activeFilter];
    $sortLink = static function (string $column) use ($sortQuery, $sort, $direction): string {
        $query = $sortQuery;
        $query['sort'] = $column;
        $query['dir'] = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        return '/categories?' . http_build_query($query);
    };
    $sortIndicator = static function (string $column) use ($sort, $direction): string {
        if ($sort !== $column) {
            return '↕';
        }
        return $direction === 'asc' ? '↑' : '↓';
    };
    ?>
    <div class="filters">
        <form method="get" action="/categories">
            <div>
                <label for="q">Recherche</label>
                <input id="q" name="q" type="search" data-search-debounce placeholder="Nom ou description"
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="actif">État</label>
                <select id="actif" name="actif">
                    <option value="">Tous</option>
                    <option value="1" <?= $activeFilter === '1' ? 'selected' : '' ?>>Actif</option>
                    <option value="0" <?= $activeFilter === '0' ? 'selected' : '' ?>>Inactif</option>
                </select>
            </div>
            <div>
                <button class="button" type="submit">Rechercher</button>
                <a class="button secondary" href="/categories">Réinitialiser</a>
            </div>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="dir" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
        </form>
    </div>

    <div class="table-wrap" role="region" aria-label="Tableau des catégories" tabindex="0">
    <table>
        <thead>
        <tr>
            <th aria-sort="<?= $sort === 'id' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('id'), ENT_QUOTES, 'UTF-8') ?>">ID <?= $sortIndicator('id') ?></a></th>
            <th aria-sort="<?= $sort === 'nom' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('nom'), ENT_QUOTES, 'UTF-8') ?>">Nom <?= $sortIndicator('nom') ?></a></th>
            <th>Description</th>
            <th aria-sort="<?= $sort === 'actif' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('actif'), ENT_QUOTES, 'UTF-8') ?>">État <?= $sortIndicator('actif') ?></a></th>
            <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php if ($categories === []): ?>
            <tr><td colspan="<?= $canManage ? 5 : 4 ?>">
                <?= $search === '' && $activeFilter === ''
                    ? 'Aucune catégorie enregistrée pour le moment.'
                    : 'Aucune catégorie ne correspond à ces critères. Modifiez la recherche ou réinitialisez les filtres.' ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($categories as $categorie): ?>
                <tr>
                    <td><?= (int) $categorie['id'] ?></td>
                    <td><?= htmlspecialchars($categorie['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($categorie['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $categorie['actif'] === 1 ? 'Actif' : 'Inactif' ?></td>
                    <?php if ($canManage): ?>
                    <td>
                        <div class="actions">
                            <a class="button" href="/categories/<?= (int) $categorie['id'] ?>/modifier">Modifier</a>
                            <form method="post" action="/categories/<?= (int) $categorie['id'] ?>/etat"
                                  onsubmit="return confirm('<?= (int) $categorie['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?> cette catégorie ?');">
                                <?= \App\Support\Csrf::field() ?>
                                <button class="secondary" type="submit"><?= (int) $categorie['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?></button>
                            </form>
                            <?php if (!empty($categorie['deleted_at'])): ?>
                                <span class="muted">Supprimée le <?= htmlspecialchars((string) $categorie['deleted_at'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php else: ?>
                                <form method="post" action="/categories/<?= (int) $categorie['id'] ?>/supprimer"
                                      onsubmit="return confirm('Supprimer cette catégorie (suppression logique) ?');">
                                    <?= \App\Support\Csrf::field() ?>
                                    <button class="danger" type="submit">Supprimer</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!empty($categorie['deleted_at']) && \App\Support\Auth::hasRole('ADMINISTRATEUR')): ?>
                                <form method="post" action="/categories/<?= (int) $categorie['id'] ?>/supprimer-definitif"
                                      onsubmit="return confirm('Supprimer DÉFINITIVEMENT cette catégorie ? Irréversible.');">
                                    <?= \App\Support\Csrf::field() ?>
                                    <button class="danger" type="submit">Suppr. définitive</button>
                                </form>
                            <?php endif; ?>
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
    <nav class="pagination" aria-label="Pagination des catégories">
        <span class="muted">Page <?= (int) $page ?> / <?= (int) $totalPages ?> (<?= (int) $total ?> catégorie(s))</span>
        <?php if ($page > 1): ?>
            <?php $pageQuery['page'] = $page - 1; ?>
            <a class="button secondary" href="/categories?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <?php $pageQuery['page'] = $page + 1; ?>
            <a class="button secondary" href="/categories?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
        <?php endif; ?>
    </nav>
    <p><a href="/">Retour à l’accueil</a></p>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
<?php require __DIR__ . '/../partials/debounced-search.php'; ?>
</body>
</html>
