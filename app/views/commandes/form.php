<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $commande === null ? 'Nouvelle commande' : 'Modifier les lignes' ?> - PaperShop</title>
    <style>
        :root { color-scheme: light; --ink: #172b4d; --muted: #5b6b82; --line: #d9e2ef; --blue: #1769aa; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f2f6fb; color: var(--ink); }
        main { max-width: 960px; margin: 40px auto; padding: 0 20px; }
        .card { padding: clamp(20px, 4vw, 36px); border: 1px solid #e4eaf2; border-radius: 16px; background: #fff; box-shadow: 0 12px 36px rgba(27, 55, 90, .08); }
        h1 { margin: 0 0 10px; font-size: clamp(1.7rem, 3vw, 2.2rem); letter-spacing: -.03em; }
        h2 { margin: 28px 0 7px; font-size: 1.2rem; }
        .muted { color: var(--muted); line-height: 1.6; }
        .field { margin-bottom: 17px; }
        label { display: block; margin-bottom: 7px; color: #263d5a; font-size: .94rem; font-weight: 700; }
        input, select { width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1px solid #cbd6e4; border-radius: 8px; background: #fff; color: var(--ink); font: inherit; }
        input:focus, select:focus { border-color: var(--blue); outline: 3px solid rgba(23, 105, 170, .15); }
        .line { display: grid; grid-template-columns: minmax(0, 2fr) minmax(145px, .8fr) auto; align-items: end; gap: 14px; margin: 14px 0; padding: 16px; border: 1px solid var(--line); border-radius: 12px; background: #f8fafd; }
        .line .field { margin: 0; }
        .line .remove-line { min-height: 43px; }
        .section-hint { margin: 0 0 14px; font-size: .92rem; }
        .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 11px; margin-top: 24px; padding-top: 20px; border-top: 1px solid #e8edf4; }
        .btn { display: inline-flex; min-height: 42px; box-sizing: border-box; align-items: center; justify-content: center; padding: 10px 16px; border: 0; border-radius: 8px; background: var(--blue); color: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; transition: background .15s ease, transform .15s ease; }
        .btn:hover { background: #105788; transform: translateY(-1px); }
        .btn:focus-visible { outline: 3px solid rgba(23, 105, 170, .3); outline-offset: 2px; }
        .btn:disabled { background: #9aa8b8; cursor: not-allowed; transform: none; }
        .secondary { background: #52657c; }
        .secondary:hover { background: #3e5066; }
        .danger { background: #b42332; }
        .danger:hover { background: #8e1c28; }
        .error-box, .notice { margin: 16px 0; padding: 13px 15px; border-radius: 9px; line-height: 1.5; }
        .error-box { border: 1px solid #f4c7cc; background: #fff1f2; color: #9f1d2c; }
        .notice { border: 1px solid #f4d8a8; background: #fff8e9; color: #75490a; }
        @media (max-width: 680px) {
            main { margin: 22px auto; padding: 0 14px; }
            .line { grid-template-columns: minmax(0, 1fr) minmax(110px, .7fr); gap: 12px; padding: 13px; }
            .line .product-field { grid-column: 1 / -1; }
            .line .remove-line { grid-column: 1 / -1; justify-self: start; }
        }
        @media (max-width: 420px) {
            .line { grid-template-columns: 1fr; }
            .line .product-field, .line .remove-line { grid-column: auto; }
            .line .remove-line { width: 100%; }
            .actions .btn { width: 100%; }
        }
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
            <p class="muted section-hint">Ajoutez une ligne pour chaque produit et indiquez la quantité souhaitée.</p>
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
        const productLabel = select.closest('.field').querySelector('label');
        const quantityLabel = quantity.closest('.field').querySelector('label');
        select.name = `lignes[${nextIndex}][produit_id]`;
        select.id = `line-product-${nextIndex}`;
        productLabel.htmlFor = select.id;
        quantity.name = `lignes[${nextIndex}][quantite]`;
        quantity.id = `line-quantity-${nextIndex}`;
        quantityLabel.htmlFor = quantity.id;
        nextIndex += 1;
        container.appendChild(fragment);
        select.focus();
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
