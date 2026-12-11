<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal des actions - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 1100px; margin: 32px auto; padding: 0 20px; }
        .muted { color: #666; }
        .filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin: 22px 0; padding: 18px; background: #fff; border-radius: 8px; box-shadow: 0 1px 4px #ddd; }
        .filters label { display: grid; gap: 6px; font-weight: 600; }
        .filters select, .filters input, .filters button { min-height: 38px; padding: 7px 9px; font: inherit; }
        .filter-actions { display: flex; align-items: end; gap: 10px; }
        .filter-error { padding: 12px; color: #8a1c1c; background: #fdeaea; border-radius: 6px; }
        .results-summary { margin: 18px 0 10px; }
        .table-wrap { overflow-x: auto; background: #fff; border-radius: 8px; box-shadow: 0 1px 4px #ddd; }
        table { width: 100%; min-width: 720px; border-collapse: collapse; }
        th, td { padding: 11px; border-bottom: 1px solid #ddd; text-align: left; vertical-align: top; }
        th { background: #e9eef3; }
        tbody tr:last-child td { border-bottom: 0; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 18px; margin: 20px 0; }
        .pagination a { padding: 9px 13px; background: #fff; border-radius: 5px; }
        @media (max-width: 600px) { main { padding: 0 14px; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [
    ['label' => 'Accueil', 'href' => '/'],
    ['label' => 'Journal des actions'],
];
require __DIR__ . '/../partials/breadcrumbs.php';
?>
<main>
    <h1>Journal des actions</h1>
    <p class="muted">Filtrez les événements par action, utilisateur ou période. Les détails internes ne sont pas affichés.</p>

    <?php if ($filterError !== null): ?>
        <p class="filter-error" role="alert"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="filters" method="get" action="/admin/journal">
        <label>
            Action
            <select name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $availableAction): ?>
                    <option value="<?= htmlspecialchars($availableAction, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['action'] === $availableAction ? 'selected' : '' ?>>
                        <?= htmlspecialchars($availableAction, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Utilisateur
            <select name="user">
                <option value="">Tous les utilisateurs</option>
                <?php if ($hasUnknownUser): ?>
                    <option value="unknown" <?= $filters['user'] === 'unknown' ? 'selected' : '' ?>>Compte non identifié</option>
                <?php endif; ?>
                <?php foreach ($users as $user): ?>
                    <?php $userLabel = trim($user['utilisateur']) !== '' ? $user['utilisateur'] : 'Utilisateur'; ?>
                    <option value="<?= (int) $user['id'] ?>" <?= $filters['user'] === (string) $user['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($userLabel . ' (#' . $user['id'] . ')', ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Date de début
            <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from'], ENT_QUOTES, 'UTF-8') ?>">
        </label>
        <label>
            Date de fin
            <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to'], ENT_QUOTES, 'UTF-8') ?>">
        </label>
        <div class="filter-actions">
            <button type="submit">Filtrer</button>
            <a href="/admin/journal">Réinitialiser</a>
        </div>
    </form>

    <p class="results-summary" aria-live="polite">
        <?= (int) $total ?> résultat<?= $total === 1 ? '' : 's' ?>
        — page <?= (int) $page ?> sur <?= (int) $totalPages ?>
    </p>

    <div class="table-wrap" role="region" aria-label="Événements récents du journal" tabindex="0">
        <table>
            <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Utilisateur</th>
                <th scope="col">Action</th>
                <th scope="col">Élément concerné</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($entries === []): ?>
                <tr><td colspan="4">Aucun événement ne correspond à ces filtres.</td></tr>
            <?php else: ?>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $entry['date_action'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($entry['utilisateur'] ?? 'Compte non identifié'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $entry['action'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?= htmlspecialchars((string) ($entry['table_concernee'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($entry['enregistrement_id'] !== null): ?>
                                #<?= (int) $entry['enregistrement_id'] ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <?php
        $previousUrl = '/admin/journal?' . http_build_query($filters + ['page' => $page - 1]);
        $nextUrl = '/admin/journal?' . http_build_query($filters + ['page' => $page + 1]);
        ?>
        <nav class="pagination" aria-label="Pagination du journal">
            <?php if ($page > 1): ?>
                <a href="<?= htmlspecialchars($previousUrl, ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
            <?php endif; ?>
            <span>Page <?= (int) $page ?> / <?= (int) $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
