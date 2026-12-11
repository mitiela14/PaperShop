<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 520px; margin: 40px auto; padding: 0 20px; }
        .card { background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 1px 4px #ddd; }
        .field { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; cursor: pointer; text-decoration: none; }
        .error-box { margin-bottom: 14px; padding: 10px 12px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .field-error { margin-top: 4px; color: #c62828; font-size: 13px; }
        .muted { color: #666; font-size: 14px; }
        .links { margin-top: 14px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/theme.php'; ?>
<main>
    <div class="card">
        <h1>Inscription</h1>
        <p class="muted">Créez un compte utilisateur.</p>

        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="/register" novalidate>
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="nom">Nom *</label>
                <input id="nom" name="nom" type="text" required value="<?= htmlspecialchars($old['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['nom'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['nom'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="prenom">Prénom</label>
                <input id="prenom" name="prenom" type="text" value="<?= htmlspecialchars($old['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['prenom'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['prenom'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" required value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($errors['email'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="mot_de_passe">Mot de passe * (min. 8 caractères)</label>
                <input id="mot_de_passe" name="mot_de_passe" type="password" required>
                <?php if (!empty($errors['mot_de_passe'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="mot_de_passe_confirmation">Confirmer le mot de passe *</label>
                <input id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" type="password" required>
                <?php if (!empty($errors['mot_de_passe_confirmation'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['mot_de_passe_confirmation'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>

            <button class="btn" type="submit">Créer mon compte</button>
        </form>

        <div class="links">
            <p class="muted">Déjà inscrit ? <a href="/login">Se connecter</a></p>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
