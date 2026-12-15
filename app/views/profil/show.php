<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 760px; margin: 32px auto; padding: 0 20px; }
        .card { background: #fff; padding: 22px; border-radius: 8px; box-shadow: 0 1px 4px #ddd; margin-bottom: 18px; }
        h1 { margin-top: 0; }
        h2 { font-size: 1.15rem; margin-top: 0; }
        .field { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .btn-secondary { background: #607d8b; }
        .field-error { margin-top: 4px; color: #c62828; font-size: 13px; }
        .muted { color: #666; font-size: 14px; }
        .message { margin: 0 0 14px; padding: 10px 12px; border-radius: 5px; background: #e8f5e9; color: #2e7d32; }
        .error-box { margin: 0 0 14px; padding: 10px 12px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .pending-box { margin: 0 0 14px; padding: 10px 12px; border-radius: 5px; background: #fff8e1; color: #6d4c00; }
        .role-note { margin-top: 6px; font-size: 13px; color: #555; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/nav.php'; ?>
<?php
$breadcrumbs = [['label' => 'Accueil', 'href' => '/'], ['label' => 'Mon profil']];
require __DIR__ . '/../partials/breadcrumbs.php';
$profileErrors = $profileErrors ?? [];
$passwordErrors = $passwordErrors ?? [];
$profileOld = $profileOld ?? ['nom' => '', 'email' => ''];
$language = $language ?? 'fr';
$notificationsEnabled = $notificationsEnabled ?? true;
$isEnglish = $language === 'en';
?>
<main>
    <h1>Mon profil</h1>

    <?php if (!empty($success)): ?>
        <p class="message" role="status"><?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <p class="error-box" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <div class="card">
        <h2>Langue de l’interface / Interface language</h2>
        <form method="post" action="/profil/langue">
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="langue">Langue / Language</label>
                <select id="langue" name="langue">
                    <option value="fr" <?= $language === 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="en" <?= $language === 'en' ? 'selected' : '' ?>>English</option>
                </select>
            </div>
            <button class="btn" type="submit">Enregistrer / Save</button>
        </form>
    </div>

    <div class="card">
        <h2>Notifications</h2>
        <form method="post" action="/profil/notifications">
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="notifications_actives">
                    <?= $isEnglish ? 'Application notifications' : 'Notifications de l’application' ?>
                </label>
                <select id="notifications_actives" name="notifications_actives">
                    <option value="1" <?= $notificationsEnabled ? 'selected' : '' ?>>
                        <?= $isEnglish ? 'Enabled' : 'Activées' ?>
                    </option>
                    <option value="0" <?= !$notificationsEnabled ? 'selected' : '' ?>>
                        <?= $isEnglish ? 'Disabled' : 'Désactivées' ?>
                    </option>
                </select>
            </div>
            <button class="btn" type="submit"><?= $isEnglish ? 'Save' : 'Enregistrer' ?></button>
        </form>
    </div>

    <div class="card">
        <h2>Informations du compte</h2>
        <p class="muted">Le rôle est affiché pour information et ne peut pas être modifié depuis cette page.</p>
        <p><strong>Rôle :</strong> <?= htmlspecialchars((string) ($user['role_nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <p class="role-note">Toute tentative d’envoi d’un champ « rôle » est ignorée côté serveur (aucun changement possible).</p>

        <?php if (!empty($profileErrors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($profileErrors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if (!empty($pendingEmailChange)): ?>
            <div class="pending-box" role="status">
                Changement d’adresse en attente : <strong><?= htmlspecialchars($pendingEmailChange['nouvel_email'], ENT_QUOTES, 'UTF-8') ?></strong>.
                L’adresse actuelle reste utilisée jusqu’à la confirmation du lien. Pour en recevoir un nouveau, ressaisissez cette adresse et enregistrez.
            </div>
        <?php endif; ?>

        <form method="post" action="/profil" novalidate>
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="nom">Nom *</label>
                <input id="nom" name="nom" type="text" maxlength="100" required value="<?= htmlspecialchars((string) ($profileOld['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($profileErrors['nom'])): ?><p class="field-error"><?= htmlspecialchars($profileErrors['nom'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" maxlength="150" required value="<?= htmlspecialchars((string) ($profileOld['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($profileErrors['email'])): ?><p class="field-error"><?= htmlspecialchars($profileErrors['email'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <p class="muted">Une nouvelle adresse ne remplace l’adresse actuelle qu’après confirmation. Le lien de démonstration est consigné dans les logs serveur.</p>
            </div>
            <button class="btn" type="submit">Enregistrer</button>
        </form>
    </div>

    <div class="card">
        <h2>Changer le mot de passe</h2>
        <?php if (!empty($passwordErrors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($passwordErrors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="/profil/mot-de-passe" novalidate>
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="current_password">Mot de passe actuel *</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                <?php if (!empty($passwordErrors['current_password'])): ?><p class="field-error"><?= htmlspecialchars($passwordErrors['current_password'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="new_password">Nouveau mot de passe * (au moins 8 caractères)</label>
                <input id="new_password" name="new_password" type="password" autocomplete="new-password" required>
                <?php if (!empty($passwordErrors['new_password'])): ?><p class="field-error"><?= htmlspecialchars($passwordErrors['new_password'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="new_password_confirmation">Confirmer le nouveau mot de passe *</label>
                <input id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password" required>
                <?php if (!empty($passwordErrors['new_password_confirmation'])): ?><p class="field-error"><?= htmlspecialchars($passwordErrors['new_password_confirmation'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            </div>
            <button class="btn" type="submit">Changer le mot de passe</button>
        </form>
    </div>

    <p><a class="btn btn-secondary" href="/">Retour à l’accueil</a></p>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
