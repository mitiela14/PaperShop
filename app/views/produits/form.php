<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $product === null ? 'Nouveau produit' : 'Modifier un produit' ?> - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 700px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 22px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .field { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea, select { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        textarea { min-height: 85px; resize: vertical; }
        .error-box { margin-bottom: 14px; padding: 10px 12px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .field-error { margin-top: 4px; color: #c62828; font-size: 13px; }
        .hint { margin-top: 4px; color: #666; font-size: 13px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .actions { display: flex; gap: 10px; margin-top: 18px; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        @media (max-width: 600px) { .grid { grid-template-columns: 1fr; gap: 0; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php $breadcrumbs = [
  ['label' => 'Accueil', 'href' => '/'],
  ['label' => 'Produits', 'href' => '/produits'],
  ['label' => ($product === null ? 'Nouveau produit' : 'Modifier le produit')],
]; require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<main>
    <div class="card">
        <h1><?= $product === null ? 'Ajouter un produit' : 'Modifier le produit' ?></h1>
        <p>Les champs marqués * sont obligatoires. Les montants sont exprimés en Ariary (Ar).</p>
        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" novalidate>
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="reference">Référence *</label>
                <input id="reference" name="reference" type="text" maxlength="100" required
                       value="<?= htmlspecialchars($data['reference'] ?? $product['reference'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['reference'])): ?><div class="field-error"><?= htmlspecialchars($errors['reference'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="nom">Nom du produit *</label>
                <input id="nom" name="nom" type="text" maxlength="150" required
                       value="<?= htmlspecialchars($data['nom'] ?? $product['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['nom'])): ?><div class="field-error"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="1000"><?= htmlspecialchars($data['description'] ?? $product['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php if (!empty($errors['description'])): ?><div class="field-error"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="categorie_id">Catégorie *</label>
                <?php $selectedCategory = (string) ($data['categorie_id'] ?? $product['categorie_id'] ?? ''); ?>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['categorie_id'])): ?><div class="field-error"><?= htmlspecialchars($errors['categorie_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="grid">
                <div class="field">
                    <label for="prix_vente">Prix de vente (Ar) *</label>
                    <input id="prix_vente" name="prix_vente" type="number" min="0" step="1" required
                           value="<?= htmlspecialchars($data['prix_vente'] ?? $product['prix_vente'] ?? '0', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (!empty($errors['prix_vente'])): ?><div class="field-error"><?= htmlspecialchars($errors['prix_vente'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
                <div class="field">
                    <label for="quantite_stock">Quantité en stock *</label>
                    <input id="quantite_stock" name="quantite_stock" type="number" min="0" step="1" required
                           value="<?= htmlspecialchars($data['quantite_stock'] ?? $product['quantite_stock'] ?? '0', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (!empty($errors['quantite_stock'])): ?><div class="field-error"><?= htmlspecialchars($errors['quantite_stock'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
            </div>

            <div class="field">
                <label for="seuil_alerte">Seuil d’alerte stock *</label>
                <input id="seuil_alerte" name="seuil_alerte" type="number" min="0" step="1" required
                       value="<?= htmlspecialchars($data['seuil_alerte'] ?? $product['seuil_alerte'] ?? '5', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['seuil_alerte'])): ?><div class="field-error"><?= htmlspecialchars($errors['seuil_alerte'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <?php if ($product !== null): ?>
                <div class="field">
                    <label for="actif">État</label>
                    <?php $selectedStatus = (string) ($data['actif'] ?? $product['actif']); ?>
                    <select id="actif" name="actif">
                        <option value="1" <?= $selectedStatus === '1' ? 'selected' : '' ?>>Actif</option>
                        <option value="0" <?= $selectedStatus === '0' ? 'selected' : '' ?>>Désactivé</option>
                    </select>
                    <?php if (!empty($errors['actif'])): ?><div class="field-error"><?= htmlspecialchars($errors['actif'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
                <div class="field">
                    <label for="motif">Motif de changement de prix</label>
                    <input id="motif" name="motif" type="text" maxlength="255"
                           value="<?= htmlspecialchars($data['motif'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (!empty($errors['motif'])): ?><div class="field-error"><?= htmlspecialchars($errors['motif'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="actions">
                <button class="btn" type="submit">Enregistrer</button>
                <a class="btn secondary" href="/produits">Annuler</a>
            </div>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
