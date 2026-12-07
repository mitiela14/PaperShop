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
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: white; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #e9eef3; }
        .actions { display: flex; gap: 8px; }
        .inactive { color: #777; }
    </style>
</head>
<body>
<main>
    <div class="header">
        <h1>Gestion des categories</h1>
        <a class="button" href="/categories/nouvelle">Ajouter une categorie</a>
    </div>

    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>Description</th>
            <th>Etat</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($categories === []): ?>
            <tr><td colspan="5">Aucune categorie trouvee.</td></tr>
        <?php else: ?>
            <?php foreach ($categories as $categorie): ?>
                <tr>
                    <td><?= (int) $categorie['id'] ?></td>
                    <td><?= htmlspecialchars($categorie['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($categorie['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $categorie['actif'] === 1 ? 'Actif' : 'Inactif' ?></td>
                    <td>
                        <div class="actions">
                            <a class="button" href="/categories/<?= (int) $categorie['id'] ?>/modifier">Modifier</a>
                            <form method="post" action="/categories/<?= (int) $categorie['id'] ?>/supprimer"
                                  onsubmit="return confirm('Supprimer cette categorie ?');">
                                <button class="danger" type="submit">Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>
