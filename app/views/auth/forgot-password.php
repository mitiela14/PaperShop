<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - PaperShop</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f6f8; color: #222; }
        main { max-width: 520px; margin: 40px auto; padding: 0 20px; }
        .card { background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 1px 4px #ddd; }
        .field { margin-bottom: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #bbb; border-radius: 5px; font: inherit; }
        .btn { display: inline-block; padding: 10px 14px; border: 0; border-radius: 5px; background: #1769aa; color: #fff; cursor: pointer; text-decoration: none; }
        .success { margin-bottom: 14px; padding: 10px 12px; border-radius: 5px; background: #e8f5e9; color: #2e7d32; }
        .error-box { margin-bottom: 14px; padding: 10px 12px; border-radius: 5px; background: #ffebee; color: #b71c1c; }
        .field-error { margin-top: 4px; color: #c62828; font-size: 13px; }
        .muted { color: #666; font-size: 14px; line-height: 1.6; }
        .links { margin-top: 14px; }
        .debug { margin-top: 14px; padding: 10px 12px; background: #f7f3fb; border: 1px solid #eadff0; border-radius: 6px; font-size: 13px; word-break: break-all; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../partials/theme.php'; ?>
<main>
    <div class="card">
        <h1>Mot de passe oublié</h1>
        <p class="muted">Saisissez votre email. Si un compte existe, un lien de réinitialisation sera généré.</p>

        <?php if (!empty($success)): ?>
            <div class="success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (!empty($errors['global'])): ?>
            <div class="error-box"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="/mot-de-passe-oublie">
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                <?php if (!empty($errors['email'])): ?>
                    <div class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn">Envoyer le lien</button>
        </form>

        <?php if (!empty($debugLink)): ?>
            <div class="debug"><strong>Lien de démo (local) :</strong><br><a href="<?= htmlspecialchars($debugLink, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($debugLink, ENT_QUOTES, 'UTF-8') ?></a></div>
        <?php endif; ?>

        <div class="links"><a href="/login">Retour à la connexion</a></div>
    </div>
</main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
