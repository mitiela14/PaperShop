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
        .network-status { margin: 16px 0; padding: 13px 15px; border: 1px solid #b8d7f0; border-radius: 9px; background: #edf7ff; color: #17466b; line-height: 1.5; }
        .network-status[hidden] { display: none; }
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

        <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" <?= $commande === null ? 'data-network-retry="true" data-no-loading="true"' : '' ?>>
            <?= \App\Support\Csrf::field() ?>
            <?php if ($commande === null): ?>
                <input type="hidden" name="idempotency_key" value="<?= htmlspecialchars((string) $data['idempotency_key'], ENT_QUOTES, 'UTF-8') ?>">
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

            <?php if ($commande === null): ?>
                <p id="connection-status" class="network-status" role="status" aria-live="polite"></p>
                <div id="submission-error" class="error-box" role="alert" hidden></div>
            <?php endif; ?>

            <div class="actions">
                <button class="btn secondary" id="add-line" type="button" <?= $products === [] ? 'disabled' : '' ?>>Ajouter une ligne</button>
                <button class="btn" id="submit-order" type="submit" <?= $products === [] || ($commande === null && ($clients === [] || $pointsVente === [])) ? 'disabled' : '' ?>>Enregistrer la commande</button>
                <?php if ($commande === null): ?>
                    <button class="btn secondary" id="retry-order" type="button" hidden>Réessayer l’envoi</button>
                <?php endif; ?>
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

    const form = document.querySelector('form[data-network-retry="true"]');
    if (!form) return;

    const connectionStatus = document.getElementById('connection-status');
    const submissionError = document.getElementById('submission-error');
    const submitButton = document.getElementById('submit-order');
    const retryButton = document.getElementById('retry-order');
    let requestMayHaveReachedServer = false;
    let pendingFormData = null;
    let sending = false;

    const updateConnectionStatus = () => {
        connectionStatus.textContent = navigator.onLine
            ? 'Connexion réseau détectée. En cas d’échec, votre saisie restera disponible.'
            : 'Vous êtes hors ligne. Votre saisie est conservée ; rétablissez la connexion puis réessayez.';
    };

    const lockFields = (locked) => {
        form.querySelectorAll('input:not([type="hidden"]), select, #add-line, .remove-line')
            .forEach((field) => { field.disabled = locked; });
        submitButton.disabled = locked;
    };

    const showRetry = (message) => {
        submissionError.textContent = message;
        submissionError.hidden = false;
        retryButton.hidden = false;
    };

    const submitOrder = async (formData) => {
        if (sending) return;
        if (!navigator.onLine) {
            pendingFormData = formData;
            requestMayHaveReachedServer = false;
            showRetry('Aucune connexion réseau détectée. Rétablissez-la puis utilisez « Réessayer l’envoi ». Votre saisie est conservée.');
            return;
        }

        pendingFormData = formData;
        requestMayHaveReachedServer = true;
        sending = true;
        lockFields(true);
        retryButton.disabled = true;
        retryButton.textContent = 'Envoi en cours…';
        submitButton.disabled = true;
        connectionStatus.textContent = 'Envoi de la commande…';
        submissionError.hidden = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: pendingFormData,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            let result = {};
            try { result = await response.json(); } catch (e) { result = {}; }

            if (response.ok && result.redirect) {
                window.location.assign(result.redirect);
                return;
            }

            if (response.status === 422) {
                lockFields(false);
                requestMayHaveReachedServer = false;
                pendingFormData = null;
                retryButton.hidden = true;
                submissionError.textContent = result.error || 'Le serveur a refusé la commande. Corrigez la saisie avant de la renvoyer.';
                submissionError.hidden = false;
                connectionStatus.textContent = 'Le serveur a refusé la commande. Corrigez la saisie avant de la renvoyer.';
                return;
            }
            showRetry(result.error || 'La réponse du serveur est incomplète. Votre saisie est conservée ; réessayez avec le même formulaire.');
        } catch (error) {
            showRetry('La commande n’a pas pu être confirmée (connexion interrompue ou serveur inaccessible). Votre saisie est conservée ; réessayez sans recharger la page.');
        } finally {
            sending = false;
            retryButton.disabled = false;
            retryButton.textContent = 'Réessayer l’envoi';
            if (!requestMayHaveReachedServer) submitButton.disabled = false;
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (requestMayHaveReachedServer) {
            submitOrder(pendingFormData);
        } else {
            submitOrder(new FormData(form));
        }
    });

    retryButton.addEventListener('click', () => {
        submitOrder(requestMayHaveReachedServer ? pendingFormData : new FormData(form));
    });

    window.addEventListener('online', updateConnectionStatus);
    window.addEventListener('offline', updateConnectionStatus);
    updateConnectionStatus();
})();
</script>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
