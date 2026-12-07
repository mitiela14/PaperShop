<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1000px; margin: 32px auto; padding: 0 20px; }
        .top { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .btn { display: inline-block; padding: 9px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .btn-danger { background: #c62828; }
        .btn-secondary { background: #607d8b; }
        .message { margin-top: 16px; padding: 10px 12px; border-radius: 5px; background: #e8f5e9; color: #2e7d32; }
        .error { margin-top: 16px; padding: 10px 12px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .filters { margin-top: 18px; padding: 14px; background: #fff; border-radius: 8px; box-shadow: 0 1px 4px #ddd; }
        .filters form { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; }
        .filters label { display: block; margin-bottom: 4px; font-size: 14px; font-weight: bold; }
        .filters input, .filters select { padding: 8px; border: 1px solid #bbb; border-radius: 5px; min-width: 180px; }
        table { width: 100%; margin-top: 18px; border-collapse: collapse; background: #fff; }
        th, td { padding: 11px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: top; }
        th { background: #e9eef3; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .pagination { display: flex; gap: 8px; align-items: center; margin: 18px 0 30px; }
        .muted { color: #666; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Clients']]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<main>
    <div class="top">
        <div>
            <h1>Clients</h1>
            <p class="muted">Liste des clients de la papeterie.</p>
        </div>
        <a class="btn" href="/clients/nouveau">Ajouter un client</a>
    </div>

    <?php if (!empty($success)): ?>
        <p class="message"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <div class="filters">
        <form method="get" action="/clients">
            <div>
                <label for="q">Recherche</label>
                <input id="q" name="q" type="text" placeholder="Nom, prénom, email..." value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div>
                <label for="sort">Trier par</label>
                <select id="sort" name="sort">
                    <option value="nom" <?= ($sort ?? 'nom') === 'nom' ? 'selected' : '' ?>>Nom</option>
                    <option value="date_creation" <?= ($sort ?? '') === 'date_creation' ? 'selected' : '' ?>>Date de création</option>
                    <option value="email" <?= ($sort ?? '') === 'email' ? 'selected' : '' ?>>Email</option>
                </select>
            </div>
            <div>
                <label for="dir">Ordre</label>
                <select id="dir" name="dir">
                    <option value="asc" <?= ($dir ?? 'asc') === 'asc' ? 'selected' : '' ?>>Croissant</option>
                    <option value="desc" <?= ($dir ?? '') === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </div>
            <div>
                <button class="btn" type="submit">Filtrer</button>
                <a class="btn btn-secondary" href="/clients">Réinitialiser</a>
            </div>
        </form>
    </div>

    <table>
        <thead>
        <tr>
            <th>Nom</th>
            <th>Email</th>
            <th>Téléphone</th>
            <th>Adresse</th>
            <th>Créé le</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($clients)): ?>
            <tr>
                <td colspan="6">Aucun client trouvé.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars(trim(($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                    </td>
                    <td><?= htmlspecialchars($client['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['telephone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['adresse'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['date_creation'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn" href="/clients/<?= (int) $client['id'] ?>">Voir</a>
                            <a class="btn btn-secondary" href="/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
                            <form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer" onsubmit="return confirm('Supprimer ce client ?');">
                                <button class="btn btn-danger" type="submit">Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="pagination">
        <?php $currentPage = (int) ($page ?? 1); ?>
        <?php $lastPage = max(1, (int) ($totalPages ?? 1)); ?>
        <?php $baseQuery = ['q' => $search ?? '', 'sort' => $sort ?? 'nom', 'dir' => $dir ?? 'asc']; ?>

        <?php if ($currentPage > 1): ?>
            <?php $baseQuery['page'] = $currentPage - 1; ?>
            <a class="btn btn-secondary" href="/clients?<?= htmlspecialchars(http_build_query($baseQuery), ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
        <?php endif; ?>

        <span class="muted">Page <?= $currentPage ?> / <?= $lastPage ?> (<?= (int) ($total ?? 0) ?> client(s))</span>

        <?php if ($currentPage < $lastPage): ?>
            <?php $baseQuery['page'] = $currentPage + 1; ?>
            <a class="btn btn-secondary" href="/clients?<?= htmlspecialchars(http_build_query($baseQuery), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
