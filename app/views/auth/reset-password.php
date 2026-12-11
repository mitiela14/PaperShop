<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser le mot de passe - PaperShop</title>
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
        .muted { color: #666; font-size: 14px; line-height: 1.6; }
        .links { margin-top: 14px; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/theme.php'; ?>
<main>
    <div class="card">
        <h1>Nouveau mot de passe</h1>
        <p class="muted">Choisissez un nouveau mot de passe pour votre compte.</p>

        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (empty($valid) && !empty($token)): ?>
            <p class="muted">Le lien est invalide ou expiré. Demandez un nouveau lien.</p>
            <div class="links"><a href="/mot-de-passe-oublie">Demander un nouveau lien</a></div>
        <?php else: ?>
            <form method="post" action="/reset-password">
                <?= \App\Support\Csrf::field() ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <div class="field">
                    <label for="mot_de_passe">Nouveau mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                    <?php if (!empty($errors['mot_de_passe'])): ?>
                        <div class="field-error"><?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="mot_de_passe_confirmation">Confirmer le mot de passe</label>
                    <input type="password" id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" required>
                    <?php if (!empty($errors['mot_de_passe_confirmation'])): ?>
                        <div class="field-error"><?= htmlspecialchars($errors['mot_de_passe_confirmation'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn">Réinitialiser</button>
            </form>
        <?php endif; ?>

        <div class="links"><a href="/login">Retour à la connexion</a></div>
    </div>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
