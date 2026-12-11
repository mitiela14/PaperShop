<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($commande['numero_commande'], ENT_QUOTES, 'UTF-8') ?> - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1000px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 24px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .top, .actions { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .actions { justify-content: flex-start; flex-wrap: wrap; margin-top: 20px; }
        .details { display: grid; grid-template-columns: minmax(150px, 1fr) 2fr; gap: 12px 20px; margin: 22px 0 28px; }
        dt { font-weight: bold; color: #51465d; }
        dd { margin: 0; overflow-wrap: anywhere; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #e9eef3; }
        .tag { display: inline-block; padding: 5px 10px; border-radius: 16px; background: #e8eaf6; }
        .muted { color: #666; }
        .message, .error { margin: 14px 0; padding: 11px 13px; border-radius: 5px; }
        .message { background: #e8f5e9; color: #2e7d32; }
        .error { background: #ffebee; color: #b71c1c; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        .success { background: #2e7d32; }
        .danger { background: #c62828; }
        form { margin: 0; }
        @media (max-width: 600px) { .details { grid-template-columns: 1fr; gap: 5px; } dd { margin-bottom: 12px; } .table-wrap { overflow-x: auto; } table { min-width: 650px; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$statusLabels = [
    'draft' => 'Brouillon',
    'validated' => 'Validée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée',
];
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Commandes', 'href' => '/commandes'],
    ['label' => $commande['numero_commande']],
];
require __DIR__ . '/../partials/breadcrumbs.php';
?>
<main>
    <section class="card">
        <?php if (!empty($success)): ?><p class="message"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if (!empty($error)): ?><p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <div class="top">
            <h1>Commande <?= htmlspecialchars($commande['numero_commande'], ENT_QUOTES, 'UTF-8') ?></h1>
            <span class="tag"><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <dl class="details">
            <dt>Client</dt>
            <dd><?= htmlspecialchars(trim(($commande['client']['prenom'] ?? '') . ' ' . ($commande['client']['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Email client</dt>
            <dd><?= htmlspecialchars($commande['client']['email'] ?? '-', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Point de vente</dt>
            <dd><?= htmlspecialchars($commande['point_vente']['nom'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Créée par</dt>
            <dd><?= htmlspecialchars(trim(($commande['createur']['prenom'] ?? '') . ' ' . ($commande['createur']['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Date de commande</dt>
            <dd><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Total</dt>
            <dd><?= number_format((float) $commande['montant_total'], 2, ',', ' ') ?> Ar</dd>
            <dt>Réduction</dt>
            <dd><?= number_format((float) $commande['montant_reduction'], 2, ',', ' ') ?> Ar</dd>
            <dt>Total net</dt>
            <dd><strong><?= number_format((float) $commande['montant_net'], 2, ',', ' ') ?> Ar</strong></dd>
        </dl>

        <h2>Lignes de commande</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Référence</th><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
                <tbody>
                <?php foreach ($commande['lignes'] as $line): ?>
                    <tr>
                        <td><?= htmlspecialchars($line['produit_reference'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($line['produit_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $line['quantite'] ?></td>
                        <td><?= number_format((float) $line['prix_unitaire'], 2, ',', ' ') ?> Ar</td>
                        <td><?= number_format((float) $line['sous_total'], 2, ',', ' ') ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="4">Total net</th><th><?= number_format((float) $commande['montant_net'], 2, ',', ' ') ?> Ar</th></tr></tfoot>
            </table>
        </div>

        <h2>Historique des statuts</h2>
        <?php if (empty($historiqueStatuts)): ?>
            <p class="muted">Aucun changement de statut enregistré pour cette commande.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Changement</th><th>Effectué par</th></tr></thead>
                    <tbody>
                    <?php foreach ($historiqueStatuts as $entry): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $entry['date_changement'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars($statusLabels[$entry['ancien_statut']] ?? $entry['ancien_statut'], ENT_QUOTES, 'UTF-8') ?>
                                → <?= htmlspecialchars($statusLabels[$entry['nouveau_statut']] ?? $entry['nouveau_statut'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?php
                                $auteur = trim((string) ($entry['utilisateur_prenom'] ?? '') . ' ' . (string) ($entry['utilisateur_nom'] ?? ''));
                                echo htmlspecialchars($auteur !== '' ? $auteur : 'Système', ENT_QUOTES, 'UTF-8');
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="actions">
            <a class="btn secondary" href="/commandes">Retour à la liste</a>
            <?php if ($canEdit): ?>
                <a class="btn" href="/commandes/<?= (int) $commande['id'] ?>/modifier">Modifier les lignes</a>
            <?php endif; ?>
            <?php if ($canValidate): ?>
                <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/statut">
                    <?= \App\Support\Csrf::field() ?>
                    <input type="hidden" name="statut" value="validated">
                    <button class="btn success" type="submit">Valider la commande</button>
                </form>
            <?php endif; ?>
            <?php if ($canDeliver): ?>
                <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/statut">
                    <?= \App\Support\Csrf::field() ?>
                    <input type="hidden" name="statut" value="delivered">
                    <button class="btn success" type="submit">Marquer comme livrée</button>
                </form>
            <?php endif; ?>
            <?php if ($canCancel): ?>
                <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/statut"
                      onsubmit="return confirm('Annuler cette commande ?');">
                    <?= \App\Support\Csrf::field() ?>
                    <input type="hidden" name="statut" value="cancelled">
                    <button class="btn danger" type="submit">Annuler</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
