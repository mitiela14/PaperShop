<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $commande === null ? 'Nouvelle commande' : 'Modifier les lignes' ?> - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 900px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 22px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .field { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        .line { display: grid; grid-template-columns: 2fr 1fr auto; align-items: end; gap: 12px; margin: 12px 0; }
        .line .field { margin: 0; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        .danger { background: #c62828; }
        .error-box { margin-bottom: 16px; padding: 11px 13px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .notice { margin: 14px 0; padding: 11px; border-radius: 5px; background: #fff3e0; color: #8a4b08; }
        .muted { color: #666; }
        @media (max-width: 650px) { .line { grid-template-columns: 1fr 1fr; } .line .product-field { grid-column: 1 / -1; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Commandes', 'href' => '/commandes'],
    ['label' => $commande === null ? 'Nouvelle commande' : 'Modifier les lignes'],
];
require __DIR__ . '/../partials/breadcrumbs.php';
$lines = is_array($data['lignes'] ?? null) ? array_values($data['lignes']) : [];
if ($lines === []) {
    $lines = [['produit_id' => '', 'quantite' => '']];
}
?>
<main>
    <section class="card">
        <h1><?= $commande === null ? 'Créer une commande' : 'Modifier les lignes de commande' ?></h1>
        <?php if ($commande !== null): ?>
            <p class="muted"><?= htmlspecialchars($commande['numero_commande'], ENT_QUOTES, 'UTF-8') ?> — les prix des produits déjà présents restent ceux enregistrés lors de la commande.</p>
        <?php else: ?>
            <p class="muted">Ajoutez une ou plusieurs lignes. Les prix sont enregistrés automatiquement au moment de la création.</p>
        <?php endif; ?>

        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($commande === null && $clients === []): ?>
            <div class="notice">Aucun client actif n’est disponible. Ajoutez ou réactivez un client avant de créer une commande.</div>
        <?php endif; ?>
        <?php if ($commande === null && $pointsVente === []): ?>
            <div class="notice">Aucun point de vente actif n’est disponible.</div>
        <?php endif; ?>
        <?php if ($products === []): ?>
            <div class="notice">Aucun produit actif n’est disponible.</div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">
            <?= \App\Support\Csrf::field() ?>
            <?php if ($commande === null): ?>
                <div class="field">
                    <label for="client_id">Client *</label>
                    <?php $selectedClient = (string) ($data['client_id'] ?? ''); ?>
                    <select id="client_id" name="client_id" required>
                        <option value="">Choisir un client</option>
                        <?php foreach ($clients as $client): ?>
                            <option value="<?= (int) $client['id'] ?>" <?= $selectedClient === (string) $client['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars(trim(($client['prenom'] ?? '') . ' ' . $client['nom']) . ' — ' . $client['email'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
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
                </div>
            <?php else: ?>
                <p><strong>Client :</strong> <?= htmlspecialchars(trim(($commande['client']['prenom'] ?? '') . ' ' . $commande['client']['nom']), ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Point de vente :</strong> <?= htmlspecialchars($commande['point_vente']['nom'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <h2>Produits commandés</h2>
            <div id="order-lines">
                <?php foreach ($lines as $index => $line): ?>
                    <?php $selectedProduct = (string) ($line['produit_id'] ?? ''); ?>
                    <div class="line">
                        <div class="field product-field">
                            <label for="line-product-<?= (int) $index ?>">Produit *</label>
                            <select id="line-product-<?= (int) $index ?>" name="lignes[<?= (int) $index ?>][produit_id]" required>
                                <option value="">Choisir un produit</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>"
                                        <?= $selectedProduct === (string) $product['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($product['reference'] . ' — ' . $product['nom'] . ' (' . number_format((float) $product['prix_vente'], 0, ',', ' ') . ' Ar)', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="line-quantity-<?= (int) $index ?>">Quantité *</label>
                            <input id="line-quantity-<?= (int) $index ?>" name="lignes[<?= (int) $index ?>][quantite]"
                                   type="number" min="1" step="1" required
                                   value="<?= htmlspecialchars((string) ($line['quantite'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <button class="btn danger remove-line" type="button" aria-label="Retirer ce produit">Retirer</button>
                    </div>
                <?php endforeach; ?>
            </div>

            <template id="order-line-template">
                <div class="line">
                    <div class="field product-field">
                        <label>Produit *</label>
                        <select required>
                            <option value="">Choisir un produit</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['id'] ?>">
                                    <?= htmlspecialchars($product['reference'] . ' — ' . $product['nom'] . ' (' . number_format((float) $product['prix_vente'], 0, ',', ' ') . ' Ar)', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Quantité *</label>
                        <input type="number" min="1" step="1" required>
                    </div>
                    <button class="btn danger remove-line" type="button" aria-label="Retirer ce produit">Retirer</button>
                </div>
            </template>

            <div class="actions">
                <button class="btn secondary" id="add-line" type="button" <?= $products === [] ? 'disabled' : '' ?>>Ajouter une ligne</button>
                <button class="btn" type="submit" <?= $products === [] || ($commande === null && ($clients === [] || $pointsVente === [])) ? 'disabled' : '' ?>>Enregistrer la commande</button>
                <a class="btn secondary" href="<?= $commande === null ? '/commandes' : '/commandes/' . (int) $commande['id'] ?>">Annuler</a>
            </div>
        </form>
    </section>
</main>
<script>
(() => {
    const container = document.getElementById('order-lines');
    const template = document.getElementById('order-line-template');
    let nextIndex = container.querySelectorAll('.line').length;

    document.getElementById('add-line').addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        const line = fragment.querySelector('.line');
        const select = line.querySelector('select');
        const quantity = line.querySelector('input');
        select.name = `lignes[${nextIndex}][produit_id]`;
        select.id = `line-product-${nextIndex}`;
        select.labels[0].htmlFor = select.id;
        quantity.name = `lignes[${nextIndex}][quantite]`;
        quantity.id = `line-quantity-${nextIndex}`;
        quantity.labels[0].htmlFor = quantity.id;
        nextIndex += 1;
        container.appendChild(fragment);
    });

    container.addEventListener('click', (event) => {
        if (event.target.classList.contains('remove-line') && container.children.length > 1) {
            event.target.closest('.line').remove();
        }
    });
})();
</script>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
