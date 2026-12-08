<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau mouvement de stock - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 850px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 22px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .field { margin-bottom: 16px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        textarea { min-height: 75px; resize: vertical; }
        .line { display: grid; grid-template-columns: 2fr 1fr auto; align-items: end; gap: 12px; margin: 12px 0; }
        .line .field { margin: 0; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        .danger { background: #c62828; }
        .error-box { margin-bottom: 16px; padding: 11px 13px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .field-error { margin-top: 5px; color: #c62828; font-size: 13px; }
        .hint { margin-top: 5px; color: #666; font-size: 13px; }
        .empty { padding: 12px; border-radius: 5px; background: #fff3e0; color: #8a4b08; }
        @media (max-width: 620px) { .line { grid-template-columns: 1fr 1fr; } .line .product-field { grid-column: 1 / -1; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Mouvements de stock', 'href' => '/mouvements-stock'],
    ['label' => 'Nouveau mouvement'],
];
require __DIR__ . '/../partials/breadcrumbs.php';
$selectedProducts = is_array($data['produit_id'] ?? null) ? $data['produit_id'] : [''];
$selectedQuantities = is_array($data['quantite'] ?? null) ? $data['quantite'] : [''];
$lineCount = max(1, count($selectedProducts));
$productErrors = is_array($errors['produit_id'] ?? null) ? $errors['produit_id'] : [];
$quantityErrors = is_array($errors['quantite'] ?? null) ? $errors['quantite'] : [];
?>
<main>
    <section class="card">
        <h1>Nouveau mouvement de stock</h1>
        <p>Les entrées ajoutent au stock, les sorties le diminuent. Pour un ajustement, saisissez le stock cible de chaque produit.</p>

        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($pointsVente === []): ?>
            <p class="empty">Aucun point de vente actif n’est disponible. Créez ou activez un point de vente avant d’enregistrer un mouvement.</p>
        <?php endif; ?>
        <?php if ($products === []): ?>
            <p class="empty">Aucun produit actif n’est disponible pour ce mouvement.</p>
        <?php endif; ?>

        <form method="post" action="/mouvements-stock/nouveau">
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="point_vente_id">Point de vente *</label>
                <?php $selectedPoint = (string) ($data['point_vente_id'] ?? ''); ?>
                <select id="point_vente_id" name="point_vente_id" required>
                    <option value="">Choisir un point de vente</option>
                    <?php foreach ($pointsVente as $point): ?>
                        <option value="<?= (int) $point['id'] ?>" <?= $selectedPoint === (string) $point['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($point['nom'] . ' (' . $point['code'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['point_vente_id'])): ?><div class="field-error"><?= htmlspecialchars($errors['point_vente_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="type_mouvement">Type de mouvement *</label>
                <?php $selectedType = (string) ($data['type_mouvement'] ?? 'ENTREE'); ?>
                <select id="type_mouvement" name="type_mouvement" required>
                    <option value="ENTREE" <?= $selectedType === 'ENTREE' ? 'selected' : '' ?>>Entrée</option>
                    <option value="SORTIE" <?= $selectedType === 'SORTIE' ? 'selected' : '' ?>>Sortie</option>
                    <option value="AJUSTEMENT" <?= $selectedType === 'AJUSTEMENT' ? 'selected' : '' ?>>Ajustement du stock</option>
                </select>
                <p class="hint" id="quantity-hint">Saisissez la quantité à ajouter à chaque produit.</p>
                <?php if (!empty($errors['type_mouvement'])): ?><div class="field-error"><?= htmlspecialchars($errors['type_mouvement'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="motif">Motif</label>
                <textarea id="motif" name="motif" maxlength="500"><?= htmlspecialchars($data['motif'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php if (!empty($errors['motif'])): ?><div class="field-error"><?= htmlspecialchars($errors['motif'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <h2>Produits</h2>
            <div id="product-lines">
                <?php for ($index = 0; $index < $lineCount; $index++): ?>
                    <?php $selectedProduct = (string) ($selectedProducts[$index] ?? ''); ?>
                    <div class="line">
                        <div class="field product-field">
                            <label>Produit *</label>
                            <select name="produit_id[]" required>
                                <option value="">Choisir un produit</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>"
                                            data-stock="<?= (int) $product['quantite_stock'] ?>"
                                        <?= $selectedProduct === (string) $product['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($product['reference'] . ' — ' . $product['nom'] . ' (stock : ' . $product['quantite_stock'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($productErrors[$index])): ?><div class="field-error"><?= htmlspecialchars((string) $productErrors[$index], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>Quantité *</label>
                            <input name="quantite[]" type="number" min="<?= $selectedType === 'AJUSTEMENT' ? '0' : '1' ?>"
                                   step="1" required value="<?= htmlspecialchars((string) ($selectedQuantities[$index] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (!empty($quantityErrors[$index])): ?><div class="field-error"><?= htmlspecialchars((string) $quantityErrors[$index], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </div>
                        <button class="btn danger remove-line" type="button" aria-label="Retirer ce produit">Retirer</button>
                    </div>
                <?php endfor; ?>
            </div>

            <template id="product-line-template">
                <div class="line">
                    <div class="field product-field">
                        <label>Produit *</label>
                        <select name="produit_id[]" required>
                            <option value="">Choisir un produit</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['id'] ?>" data-stock="<?= (int) $product['quantite_stock'] ?>">
                                    <?= htmlspecialchars($product['reference'] . ' — ' . $product['nom'] . ' (stock : ' . $product['quantite_stock'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Quantité *</label>
                        <input name="quantite[]" type="number" min="1" step="1" required>
                    </div>
                    <button class="btn danger remove-line" type="button" aria-label="Retirer ce produit">Retirer</button>
                </div>
            </template>

            <div class="actions">
                <button class="btn secondary" id="add-line" type="button" <?= $products === [] ? 'disabled' : '' ?>>Ajouter un produit</button>
                <button class="btn" type="submit" <?= $products === [] || $pointsVente === [] ? 'disabled' : '' ?>>Enregistrer le mouvement</button>
                <a class="btn secondary" href="/mouvements-stock">Annuler</a>
            </div>
        </form>
    </section>
</main>
<script>
(() => {
    const typeSelect = document.getElementById('type_mouvement');
    const lines = document.getElementById('product-lines');
    const hint = document.getElementById('quantity-hint');
    const template = document.getElementById('product-line-template');

    const updateQuantityFields = () => {
        const adjustment = typeSelect.value === 'AJUSTEMENT';
        document.querySelectorAll('#product-lines input[name="quantite[]"]').forEach((input) => {
            input.min = adjustment ? '0' : '1';
        });
        hint.textContent = adjustment
            ? 'Saisissez le nouveau stock cible de chaque produit.'
            : typeSelect.value === 'ENTREE'
                ? 'Saisissez la quantité à ajouter à chaque produit.'
                : 'Saisissez la quantité à retirer; elle ne peut dépasser le stock actuel.';
    };

    document.getElementById('add-line').addEventListener('click', () => {
        lines.appendChild(template.content.cloneNode(true));
        updateQuantityFields();
    });

    lines.addEventListener('click', (event) => {
        if (event.target.classList.contains('remove-line') && lines.children.length > 1) {
            event.target.closest('.line').remove();
        }
    });

    typeSelect.addEventListener('change', updateQuantityFields);
    updateQuantityFields();
})();
</script>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
