<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail client - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 760px; margin: 32px auto; padding: 0 20px; }
        .card { background: #fff; border-radius: 8px; padding: 22px; box-shadow: 0 1px 4px #ddd; }
        .row { display: flex; padding: 10px 0; border-bottom: 1px solid #eee; gap: 12px; }
        .row:last-child { border-bottom: 0; }
        .label { width: 180px; color: #555; font-weight: bold; }
        .actions { display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 9px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .btn-secondary { background: #607d8b; }
        .btn-danger { background: #c62828; }
        .muted { color: #666; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [
  ['label' => 'Accueil', 'href' => '/'],
  ['label' => 'Clients', 'href' => '/clients'],
  ['label' => 'Détail client'],
]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<main>
    <p><a class="btn btn-secondary" href="/clients">← Retour à la liste</a></p>

    <div class="card">
        <h1>Détail du client</h1>
        <p class="muted">Informations du client enregistré.</p>

        <div class="row">
            <div class="label">Nom complet</div>
            <div><?= htmlspecialchars(trim(($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="row">
            <div class="label">Email</div>
            <div><?= htmlspecialchars($client['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="row">
            <div class="label">Téléphone</div>
            <div><?= htmlspecialchars(($client['telephone'] ?? '') !== '' ? $client['telephone'] : '-', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="row">
            <div class="label">Adresse</div>
            <div><?= nl2br(htmlspecialchars(($client['adresse'] ?? '') !== '' ? $client['adresse'] : '-', ENT_QUOTES, 'UTF-8')) ?></div>
        </div>
        <div class="row">
            <div class="label">Statut</div>
            <div><?= (int) ($client['actif'] ?? 1) === 1 ? 'Actif' : 'Inactif' ?></div>
        </div>
        <div class="row">
            <div class="label">Date de création</div>
            <div><?= htmlspecialchars($client['date_creation'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="row">
            <div class="label">Dernière modification</div>
            <div><?= htmlspecialchars($client['date_modification'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
        </div>

        <div class="actions">
            <a class="btn" href="/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
            <form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer" onsubmit="return confirm('Confirmer la suppression de ce client ?');">
                <button class="btn btn-danger" type="submit">Supprimer</button>
            </form>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
