<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Page introuvable - PaperShop</title>
  <style>
    body { margin:0; font-family: Arial, sans-serif; background:#f7f3f8; color:#2f2438; }
    main { max-width: 680px; margin: 60px auto; padding: 0 20px; }
    .card { background:#fff; border:1px solid #eadff0; border-radius:12px; padding:28px; box-shadow:0 8px 24px rgba(124,87,167,.08); }
    h1 { margin:0 0 10px; color:#7C57A7; }
    p { line-height:1.7; color:#5f5568; }
    a { display:inline-block; margin-top:18px; padding:10px 14px; border-radius:8px; text-decoration:none; font-weight:600; background:#7C57A7; color:#fff; }
  </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/../partials/nav.php')) { require __DIR__ . '/../partials/nav.php'; } ?>
<main>
  <div class="card">
    <h1>Page introuvable</h1>
    <p>La page demandée n'existe pas ou a été déplacée.</p>
    <a href="/">Retour à l'accueil</a>
  </div>
</main>
</body>
</html>
