<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $client === null ? 'Nouveau client' : 'Modifier le client' ?> - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 700px; margin: 32px auto; padding: 0 20px; }
        .card { background: #fff; border-radius: 8px; padding: 22px; box-shadow: 0 1px 4px #ddd; }
        .field { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        textarea { resize: vertical; min-height: 90px; }
        .error-box { margin-bottom: 16px; padding: 10px 12px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .field-error { margin-top: 4px; color: #c62828; font-size: 13px; }
        .actions { display: flex; gap: 10px; margin-top: 18px; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .btn-secondary { background: #607d8b; }
        .hint { color: #666; font-size: 13px; margin-top: 4px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [
  ['label' => 'Accueil', 'href' => '/'],
  ['label' => 'Clients', 'href' => '/clients'],
  ['label' => ($mode ?? '') === 'edit' ? 'Modifier un client' : 'Nouveau client'],
]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<main>
    <div class="card">
        <h1><?= $client === null ? 'Ajouter un client' : 'Modifier le client' ?></h1>
        <p>Remplissez les informations du client. Les champs marqués * sont obligatoires.</p>

        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" novalidate>
            <div class="field">
                <label for="nom">Nom *</label>
                <input id="nom" name="nom" type="text" maxlength="100" required value="<?= htmlspecialchars($client['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['nom'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="prenom">Prénom</label>
                <input id="prenom" name="prenom" type="text" maxlength="100" value="<?= htmlspecialchars($client['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['prenom'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['prenom'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" maxlength="150" required value="<?= htmlspecialchars($client['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['email'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="telephone">Téléphone</label>
                <input id="telephone" name="telephone" type="text" maxlength="30" value="<?= htmlspecialchars($client['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="hint">Exemple : 034 12 345 67</div>
                <?php if (!empty($errors['telephone'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="adresse">Adresse</label>
                <textarea id="adresse" name="adresse" maxlength="255"><?= htmlspecialchars($client['adresse'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php if (!empty($errors['adresse'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['adresse'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="actions">
                <button class="btn" type="submit">Enregistrer</button>
                <a class="btn btn-secondary" href="/clients">Annuler</a>
            </div>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
