<?php

use App\Support\Auth;

$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 760px; margin: 40px auto; padding: 0 20px; }
        .card { background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 1px 4px #ddd; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .btn-secondary { background: #607d8b; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; align-items: center; }
        .muted { color: #666; }
        .message, .error { margin: 0 0 14px; padding: 10px 12px; border-radius: 5px; }
        .message { background: #e8f5e9; color: #2e7d32; }
        .error { background: #ffebee; color: #b71c1c; }
        form { display: inline; }
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/nav.php'; ?>
<main>
    <div class="card">
        <?php $success = $success ?? (class_exists('App\\Support\\Auth') ? \App\Support\Auth::flash('success') : null); $error = $error ?? (class_exists('App\\Support\\Auth') ? \App\Support\Auth::flash('error') : null); require __DIR__ . '/partials/flash.php'; ?>
        <h1><?= htmlspecialchars($message ?? 'PaperShop', ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Application de gestion pour papeterie.</p>

        <?php if ($user !== null): ?>
            <p class="muted">
                Connecté en tant que <strong><?= htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                (<?= htmlspecialchars($user['role_nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>)
            </p>

            <div class="actions">
                <?php if (in_array(($user['role_nom'] ?? ''), ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR'], true)): ?>
                    <a class="btn" href="/categories">Voir les catégories</a>
                <?php endif; ?>
                <?php if (in_array(($user['role_nom'] ?? ''), ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT'], true)): ?>
                    <a class="btn" href="/produits">Voir les produits</a>
                <?php endif; ?>
                <?php if (($user['role_nom'] ?? '') === 'ADMINISTRATEUR'): ?>
                    <a class="btn btn-secondary" href="/admin/utilisateurs">Gérer les utilisateurs</a>
                <?php endif; ?>
                <form method="post" action="/logout">
                    <?= \App\Support\Csrf::field() ?>
                    <button class="btn btn-secondary" type="submit">Se déconnecter</button>
                </form>
            </div>
        <?php else: ?>
            <p class="muted">Vous n'êtes pas connecté.</p>
            <div class="actions">
                <a class="btn" href="/login">Se connecter</a>
                <a class="btn btn-secondary" href="/register">S'inscrire</a>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/partials/loading.php'; ?>
</body>
</html>
