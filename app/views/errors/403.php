<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Accès refusé - PaperShop</title>
  <style>
    body { margin:0; font-family: Arial, sans-serif; background:#f7f3f8; color:#2f2438; }
    main { max-width: 680px; margin: 60px auto; padding: 0 20px; }
    .card { background:#fff; border:1px solid #eadff0; border-radius:12px; padding:28px; box-shadow:0 8px 24px rgba(124,87,167,.08); }
    h1 { margin:0 0 10px; color:#7C57A7; }
    p { line-height:1.7; color:#5f5568; }
    .actions { margin-top:20px; display:flex; gap:10px; flex-wrap:wrap; }
    a { display:inline-block; padding:10px 14px; border-radius:8px; text-decoration:none; font-weight:600; }
    .primary { background:#018444; color:#fff; }
    .secondary { background:#efe7f3; color:#5a3f7a; }
  </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/../partials/nav.php')) { require __DIR__ . '/../partials/nav.php'; } ?>
<main>
  <div class="card">
    <h1>Accès refusé</h1>
    <p><?= htmlspecialchars($message ?? "Vous n'avez pas les droits nécessaires pour accéder à cette page.", ENT_QUOTES, 'UTF-8') ?></p>
    <div class="actions">
      <a class="primary" href="/">Retour à l'accueil</a>
      <a class="secondary" href="/login">Connexion</a>
    </div>
  </div>
</main>
</body>
</html>
