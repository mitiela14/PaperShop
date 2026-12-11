<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1100px; margin: 32px auto; padding: 0 20px; }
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
        .filters input, .filters select { min-width: 150px; padding: 8px; border: 1px solid #bbb; border-radius: 5px; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: #fff; }
        th, td { padding: 11px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
        th { background: #e9eef3; }
        th a { color: inherit; text-decoration: none; }
        th a:hover { text-decoration: underline; }
        .muted { color: #666; }
        form { margin: 0; }
        .pagination { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 18px 0 30px; }
        .table-wrap table { min-width: 850px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../../partials/nav.php'; ?>
<?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Utilisateurs']]; require __DIR__ . '/../../partials/breadcrumbs.php'; ?>
<main>
    <div class="top">
        <div>
            <h1>Gestion des utilisateurs</h1>
            <p class="muted">Créer, modifier et activer ou désactiver les comptes.</p>
        </div>
        <a class="btn" href="/admin/utilisateurs/nouveau">Créer un utilisateur</a>
    </div>

    <?php require __DIR__ . '/../../partials/flash.php'; ?>

    <?php
    $sortQuery = ['q' => $search, 'role_id' => $roleFilter, 'actif' => $activeFilter];
    $sortLink = static function (string $column) use ($sortQuery, $sort, $direction): string {
        $query = $sortQuery;
        $query['sort'] = $column;
        $query['dir'] = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
        return '/admin/utilisateurs?' . http_build_query($query);
    };
    $sortIndicator = static function (string $column) use ($sort, $direction): string {
        if ($sort !== $column) {
            return '↕';
        }
        return $direction === 'asc' ? '↑' : '↓';
    };
    ?>
    <div class="filters">
        <form method="get" action="/admin/utilisateurs">
            <div>
                <label for="q">Recherche</label>
                <input id="q" name="q" type="search" data-search-debounce placeholder="Nom, email, téléphone"
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="role_id">Rôle</label>
                <select id="role_id" name="role_id">
                    <option value="">Tous les rôles</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>" <?= $roleFilter === (string) $role['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($role['nom'], ENT_QUOTES, 'UTF-8') ?>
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
            <div>
                <button class="btn" type="submit">Rechercher</button>
                <a class="btn secondary" href="/admin/utilisateurs">Réinitialiser</a>
            </div>
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="dir" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
        </form>
    </div>

    <div class="table-wrap" role="region" aria-label="Tableau des utilisateurs" tabindex="0">
    <table>
        <thead>
        <tr>
            <th aria-sort="<?= $sort === 'nom' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('nom'), ENT_QUOTES, 'UTF-8') ?>">Nom <?= $sortIndicator('nom') ?></a></th>
            <th aria-sort="<?= $sort === 'email' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('email'), ENT_QUOTES, 'UTF-8') ?>">Email <?= $sortIndicator('email') ?></a></th>
            <th aria-sort="<?= $sort === 'role' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('role'), ENT_QUOTES, 'UTF-8') ?>">Rôle <?= $sortIndicator('role') ?></a></th>
            <th>Téléphone</th>
            <th aria-sort="<?= $sort === 'actif' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('actif'), ENT_QUOTES, 'UTF-8') ?>">État <?= $sortIndicator('actif') ?></a></th>
            <th aria-sort="<?= $sort === 'date_creation' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= htmlspecialchars($sortLink('date_creation'), ENT_QUOTES, 'UTF-8') ?>">Créé le <?= $sortIndicator('date_creation') ?></a></th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($users === []): ?>
            <tr><td colspan="7">
                <?= $search === '' && $roleFilter === '' && $activeFilter === ''
                    ? 'Aucun utilisateur enregistré pour le moment.'
                    : 'Aucun utilisateur ne correspond à ces critères. Modifiez la recherche ou réinitialisez les filtres.' ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . $user['nom']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($user['role_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($user['telephone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $user['actif'] === 1 ? 'Actif' : 'Désactivé' ?></td>
                    <td><?= htmlspecialchars($user['date_creation'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn" href="/admin/utilisateurs/<?= (int) $user['id'] ?>">Voir</a>
                            <a class="btn secondary" href="/admin/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier</a>
                            <form method="post" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/etat"
                                  onsubmit="return confirm('<?= (int) $user['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?> ce compte ?');">
                                <?= \App\Support\Csrf::field() ?>
                                <button class="btn <?= (int) $user['actif'] === 1 ? 'danger' : 'success' ?>" type="submit">
                                    <?= (int) $user['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?>
                                </button>
                            </form>
                            <form method="post" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/supprimer"
                                  onsubmit="return confirm('Supprimer ce compte (suppression logique) ?');">
                                <?= \App\Support\Csrf::field() ?>
                                <button class="btn danger" type="submit">Supprimer</button>
                            </form>
                        </div>
                    </td>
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
    <nav class="pagination" aria-label="Pagination des utilisateurs">
        <span class="muted">Page <?= (int) $page ?> / <?= (int) $totalPages ?> (<?= (int) $total ?> utilisateur(s))</span>
        <?php if ($page > 1): ?>
            <?php $pageQuery['page'] = $page - 1; ?>
            <a class="btn secondary" href="/admin/utilisateurs?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <?php $pageQuery['page'] = $page + 1; ?>
            <a class="btn secondary" href="/admin/utilisateurs?<?= htmlspecialchars(http_build_query($pageQuery), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
        <?php endif; ?>
    </nav>
    <p><a href="/">Retour à l’accueil</a></p>
</main>
<?php require __DIR__ . '/../../partials/loading.php'; ?>
<?php require __DIR__ . '/../../partials/debounced-search.php'; ?>
</body>
</html>
