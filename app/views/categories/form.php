<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $categorie === null ? 'Nouvelle categorie' : 'Modifier une categorie' ?> - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 640px; margin: 40px auto; padding: 0 20px; }
        form { padding: 24px; border-radius: 8px; background: white; box-shadow: 0 2px 8px #ddd; }
        label { display: block; margin-bottom: 6px; font-weight: bold; }
        input, textarea { width: 100%; box-sizing: border-box; margin-bottom: 16px; padding: 10px;
            border: 1px solid #bbb; border-radius: 5px; }
        .error { padding: 10px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .field-error { margin: -10px 0 14px; color: #c62828; font-size: 13px; }
        .actions { display: flex; gap: 10px; }
        .button { display: inline-block; border: 0; border-radius: 5px; padding: 10px 14px;
            background: #1769aa; color: white; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [
  ['label' => 'Accueil', 'href' => '/'],
  ['label' => 'Catégories', 'href' => '/categories'],
  ['label' => ($categorie === null ? 'Nouvelle catégorie' : 'Modifier la catégorie')],
]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<main>
    <h1><?= $categorie === null ? 'Ajouter une categorie' : 'Modifier la categorie' ?></h1>

    <?php if (!empty($errors['global'])): ?>
        <p class="error"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">
        <?= \App\Support\Csrf::field() ?>
        <label for="nom">Nom *</label>
        <input id="nom" name="nom" type="text" maxlength="255" required
               value="<?= htmlspecialchars($categorie['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php if (!empty($errors['nom'])): ?>
            <p class="field-error"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="1000"><?= htmlspecialchars($categorie['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        <?php if (!empty($errors['description'])): ?>
            <p class="field-error"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($categorie !== null): ?>
            <label for="actif">Etat</label>
            <select id="actif" name="actif">
                <option value="1" <?= (int) ($categorie['actif'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= (int) ($categorie['actif'] ?? 1) === 0 ? 'selected' : '' ?>>Inactive</option>
            </select>
            <?php if (!empty($errors['actif'])): ?>
                <p class="field-error"><?= htmlspecialchars($errors['actif'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <div class="actions">
            <button class="button" type="submit">Enregistrer</button>
            <a class="button secondary" href="/categories">Annuler</a>
        </div>
    </form>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
