<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Corbeille - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1150px; margin: 32px auto; padding: 0 20px; }
        h2 { margin-top: 28px; }
        .top { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 8px 12px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; font: inherit; font-size: 14px; }
        .secondary { background: #607d8b; }
        .danger { background: #c62828; }
        .message, .error { margin: 16px 0; padding: 11px 13px; border-radius: 5px; }
        .message { background: #e8f5e9; color: #2e7d32; }
        .error { background: #ffebee; color: #b71c1c; }
        table { width: 100%; margin-top: 12px; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
        th { background: #e9eef3; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .muted { color: #666; }
        .empty { padding: 14px; background: #fff; border-radius: 6px; color: #666; margin-top: 10px; }
        form { margin: 0; }
        .note { margin-top: 18px; padding: 12px 14px; background: #fff8e1; border: 1px solid #f0e0a0; border-radius: 6px; color: #5d4a00; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Corbeille']]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<main>
    <div class="top">
        <div>
            <h1>Corbeille</h1>
            <p class="muted">Éléments supprimés logiquement. La restauration et la suppression définitive sont enregistrées dans le journal.</p>
        </div>
    </div>

    <?php if (!empty($flashSuccess)): ?><div class="message"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if (!empty($flashError)): ?><div class="error"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <div class="note">
        <strong>Règle sur les données liées :</strong> un produit ne peut être restauré que si sa catégorie n'est pas supprimée (restaurez d'abord la catégorie). Les produits d'une catégorie supprimée restent dans la corbeille jusqu'à restauration manuelle. Les commandes liées aux utilisateurs restent inchangées.
    </div>

    <h2>Produits supprimés</h2>
    <?php if ($produits === []): ?>
        <p class="empty">Aucun produit dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Référence</th><th>Nom</th><th>Catégorie</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($produits as $item): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $item['reference'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $item['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $item['categorie_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $item['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><div class="actions">
                        <form method="post" action="/corbeille/produits/<?= (int) $item['id'] ?>/restaurer">
                            <?= \App\Support\Csrf::field() ?>
                            <button class="btn secondary" type="submit">Restaurer</button>
                        </form>
                        <?php if ($canPurge): ?>
                        <form method="post" action="/corbeille/produits/<?= (int) $item['id'] ?>/supprimer-definitif"
                              onsubmit="return confirm('Supprimer définitivement ce produit ? Cette action est irréversible.');">
                            <?= \App\Support\Csrf::field() ?>
                            <button class="btn danger" type="submit">Supprimer définitivement</button>
                        </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

    <h2>Catégories supprimées</h2>
    <?php if ($categories === []): ?>
        <p class="empty">Aucune catégorie dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Nom</th><th>Description</th><th>Supprimée le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $item): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $item['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($item['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $item['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><div class="actions">
                        <form method="post" action="/corbeille/categories/<?= (int) $item['id'] ?>/restaurer">
                            <?= \App\Support\Csrf::field() ?>
                            <button class="btn secondary" type="submit">Restaurer</button>
                        </form>
                        <?php if ($canPurge): ?>
                        <form method="post" action="/corbeille/categories/<?= (int) $item['id'] ?>/supprimer-definitif"
                              onsubmit="return confirm('Supprimer définitivement cette catégorie ? Cette action est irréversible.');">
                            <?= \App\Support\Csrf::field() ?>
                            <button class="btn danger" type="submit">Supprimer définitivement</button>
                        </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

    <h2>Utilisateurs supprimés</h2>
    <?php if ($utilisateurs === []): ?>
        <p class="empty">Aucun utilisateur dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($utilisateurs as $item): ?>
                <tr>
                    <td><?= htmlspecialchars(trim((string) ($item['prenom'] ?? '') . ' ' . (string) $item['nom']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $item['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $item['role_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $item['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><div class="actions">
                        <form method="post" action="/corbeille/utilisateurs/<?= (int) $item['id'] ?>/restaurer">
                            <?= \App\Support\Csrf::field() ?>
                            <button class="btn secondary" type="submit">Restaurer</button>
                        </form>
                        <?php if ($canPurge): ?>
                        <form method="post" action="/corbeille/utilisateurs/<?= (int) $item['id'] ?>/supprimer-definitif"
                              onsubmit="return confirm('Supprimer définitivement cet utilisateur ? Cette action est irréversible.');">
                            <?= \App\Support\Csrf::field() ?>
                            <button class="btn danger" type="submit">Supprimer définitivement</button>
                        </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>

    <p style="margin-top:24px;"><a href="/">Retour à l’accueil</a></p>
</main>
</body>
</html>
