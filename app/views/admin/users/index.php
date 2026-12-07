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
        table { width: 100%; margin-top: 20px; border-collapse: collapse; background: #fff; }
        th, td { padding: 11px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: middle; }
        th { background: #e9eef3; }
        .muted { color: #666; }
        form { margin: 0; }
    </style>
</head>
<body>
<main>
    <div class="top">
        <div>
            <h1>Gestion des utilisateurs</h1>
            <p class="muted">Créer, modifier et activer ou désactiver les comptes.</p>
        </div>
        <a class="btn" href="/admin/utilisateurs/nouveau">Créer un utilisateur</a>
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
            <th>Nom</th>
            <th>Email</th>
            <th>Rôle</th>
            <th>Téléphone</th>
            <th>État</th>
            <th>Créé le</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($users === []): ?>
            <tr><td colspan="7">Aucun utilisateur trouvé.</td></tr>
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
                            <a class="btn secondary" href="/admin/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier</a>
                            <form method="post" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/etat"
                                  onsubmit="return confirm('<?= (int) $user['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?> ce compte ?');">
                                <button class="btn <?= (int) $user['actif'] === 1 ? 'danger' : 'success' ?>" type="submit">
                                    <?= (int) $user['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    <p><a href="/">Retour à l’accueil</a></p>
</main>
</body>
</html>
