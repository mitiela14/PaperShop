<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $user === null ? 'Créer un utilisateur' : 'Modifier un utilisateur' ?> - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 680px; margin: 32px auto; padding: 0 20px; }
        .card { padding: 22px; border-radius: 8px; background: #fff; box-shadow: 0 1px 4px #ddd; }
        .field { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea, select { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        textarea { min-height: 80px; resize: vertical; }
        .actions { display: flex; gap: 10px; margin-top: 18px; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; text-decoration: none; cursor: pointer; }
        .secondary { background: #607d8b; }
        .error-box { margin-bottom: 14px; padding: 10px 12px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .field-error { margin-top: 4px; color: #c62828; font-size: 13px; }
        .hint { margin-top: 4px; color: #666; font-size: 13px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../../partials/nav.php'; ?>
<?php $breadcrumbs = [
  ['label' => 'Accueil', 'href' => '/'],
  ['label' => 'Utilisateurs', 'href' => '/admin/utilisateurs'],
  ['label' => ($user === null ? 'Créer un utilisateur' : 'Modifier un utilisateur')],
]; require __DIR__ . '/../../partials/breadcrumbs.php'; ?>
<main>
    <div class="card">
        <h1><?= $user === null ? 'Créer un utilisateur' : 'Modifier un utilisateur' ?></h1>
        <p>Les champs marqués * sont obligatoires.</p>

        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" novalidate>
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="nom">Nom *</label>
                <input id="nom" name="nom" type="text" maxlength="100" required
                       value="<?= htmlspecialchars($data['nom'] ?? $user['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['nom'])): ?><div class="field-error"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <?php if ($hasPrenom): ?>
                <div class="field">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" name="prenom" type="text" maxlength="100"
                           value="<?= htmlspecialchars($data['prenom'] ?? $user['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (!empty($errors['prenom'])): ?><div class="field-error"><?= htmlspecialchars($errors['prenom'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" maxlength="150" required
                       value="<?= htmlspecialchars($data['email'] ?? $user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['email'])): ?><div class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($user !== null): ?>
                    <div class="hint">Une nouvelle adresse ne remplace l’adresse actuelle qu’après confirmation. Le lien de démonstration est consigné dans les logs serveur.</div>
                    <?php if (!empty($pendingEmailChange)): ?>
                        <div class="hint">Adresse en attente de confirmation : <?= htmlspecialchars($pendingEmailChange['nouvel_email'], ENT_QUOTES, 'UTF-8') ?>. Pour en recevoir un nouveau, ressaisissez cette adresse et enregistrez.</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="telephone">Téléphone</label>
                <input id="telephone" name="telephone" type="text" maxlength="30"
                       value="<?= htmlspecialchars($data['telephone'] ?? $user['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['telephone'])): ?><div class="field-error"><?= htmlspecialchars($errors['telephone'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="adresse">Adresse</label>
                <textarea id="adresse" name="adresse" maxlength="255"><?= htmlspecialchars($data['adresse'] ?? $user['adresse'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php if (!empty($errors['adresse'])): ?><div class="field-error"><?= htmlspecialchars($errors['adresse'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="role_id">Rôle *</label>
                <?php $selectedRole = (string) ($data['role_id'] ?? $user['role_id'] ?? ''); ?>
                <select id="role_id" name="role_id" required>
                    <option value="">Choisir un rôle</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>" <?= $selectedRole === (string) $role['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($role['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['role_id'])): ?><div class="field-error"><?= htmlspecialchars($errors['role_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <?php if ($user !== null): ?>
                <div class="field">
                    <label for="actif">État du compte *</label>
                    <?php $selectedStatus = (string) ($data['actif'] ?? $user['actif']); ?>
                    <select id="actif" name="actif">
                        <option value="1" <?= $selectedStatus === '1' ? 'selected' : '' ?>>Actif</option>
                        <option value="0" <?= $selectedStatus === '0' ? 'selected' : '' ?>>Désactivé</option>
                    </select>
                    <?php if (!empty($errors['actif'])): ?><div class="field-error"><?= htmlspecialchars($errors['actif'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="mot_de_passe"><?= $user === null ? 'Mot de passe *' : 'Nouveau mot de passe' ?></label>
                <input id="mot_de_passe" name="mot_de_passe" type="password" minlength="8" <?= $user === null ? 'required' : '' ?> autocomplete="new-password">
                <div class="hint"><?= $user === null ? 'Au moins 8 caractères.' : 'Laisser vide pour conserver le mot de passe actuel.' ?></div>
                <?php if (!empty($errors['mot_de_passe'])): ?><div class="field-error"><?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="mot_de_passe_confirmation">Confirmer le mot de passe<?= $user === null ? ' *' : '' ?></label>
                <input id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" type="password"
                       <?= $user === null ? 'required' : '' ?> autocomplete="new-password">
                <?php if (!empty($errors['mot_de_passe_confirmation'])): ?><div class="field-error"><?= htmlspecialchars($errors['mot_de_passe_confirmation'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </div>

            <div class="actions">
                <button class="btn" type="submit">Enregistrer</button>
                <a class="btn secondary" href="/admin/utilisateurs">Annuler</a>
            </div>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../../partials/loading.php'; ?>
</body>
</html>
