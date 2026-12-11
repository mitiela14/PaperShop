<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiche utilisateur - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 760px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 24px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .details { display: grid; grid-template-columns: minmax(140px, 1fr) 2fr; gap: 12px 20px; margin-top: 20px; }
        dt { font-weight: bold; color: #51465d; }
        dd { margin: 0; overflow-wrap: anywhere; }
        .status { display: inline-block; padding: 4px 9px; border-radius: 20px; background: #e8f5e9; color: #2e7d32; }
        .inactive { background: #ffebee; color: #b71c1c; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        .btn { display: inline-block; padding: 10px 14px; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; }
        .secondary { background: #607d8b; }
        @media (max-width: 520px) { .details { grid-template-columns: 1fr; gap: 5px; } dd { margin-bottom: 12px; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Utilisateurs', 'href' => '/admin/utilisateurs'],
    ['label' => 'Fiche utilisateur'],
];
require __DIR__ . '/../../partials/breadcrumbs.php';
?>
<main>
    <section class="card">
        <h1><?= htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></h1>
        <dl class="details">
            <dt>Nom</dt>
            <dd><?= htmlspecialchars($user['nom'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>

            <?php if (!empty($user['prenom'])): ?>
                <dt>Prénom</dt>
                <dd><?= htmlspecialchars($user['prenom'], ENT_QUOTES, 'UTF-8') ?></dd>
            <?php endif; ?>

            <dt>Email</dt>
            <dd><?= htmlspecialchars($user['email'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>

            <?php if (!empty($pendingEmailChange)): ?>
                <dt>Nouvel email en attente</dt>
                <dd><?= htmlspecialchars($pendingEmailChange['nouvel_email'], ENT_QUOTES, 'UTF-8') ?> — l’adresse actuelle reste active jusqu’à confirmation.</dd>
            <?php endif; ?>

            <dt>Téléphone</dt>
            <dd><?= htmlspecialchars($user['telephone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>

            <dt>Adresse</dt>
            <dd><?= nl2br(htmlspecialchars($user['adresse'] ?? '-', ENT_QUOTES, 'UTF-8')) ?></dd>

            <dt>Rôle</dt>
            <dd><?= htmlspecialchars($user['role_nom'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>

            <dt>État du compte</dt>
            <dd>
                <span class="status <?= (int) ($user['actif'] ?? 0) === 1 ? '' : 'inactive' ?>">
                    <?= (int) ($user['actif'] ?? 0) === 1 ? 'Actif' : 'Désactivé' ?>
                </span>
            </dd>

            <dt>Créé le</dt>
            <dd><?= htmlspecialchars($user['date_creation'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>

            <dt>Modifié le</dt>
            <dd><?= htmlspecialchars($user['date_modification'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>

        <div class="actions">
            <a class="btn" href="/admin/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier</a>
            <a class="btn secondary" href="/admin/utilisateurs">Retour à la liste</a>
        </div>
    </section>
</main>
</body>
</html>
