<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PaperShop - Connexion</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --lavender: #D8CBE8;
      --purple: #7C57A7;
      --purple-dark: #64448a;
      --primary: #7C57A7;
      --primary-dark: #64448A;
      --blush: #F7E0E3;
      --mist: #E5D8E8;
      --ink: #2f2438;
      --muted: #6f6578;
      --white: #ffffff;
      --line: #eadff0;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      font-family: "DM Sans", Arial, sans-serif;
      color: var(--ink);
      background:
        radial-gradient(circle at top left, #f9eff2 0%, var(--blush) 28%, transparent 55%),
        radial-gradient(circle at bottom right, #efe6f6 0%, var(--lavender) 30%, transparent 60%),
        linear-gradient(135deg, #fbf6fb 0%, var(--mist) 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 32px 20px;
    }

    .page {
      width: 100%;
      max-width: 1080px;
      display: grid;
      grid-template-columns: 1.05fr 0.95fr;
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(124, 87, 167, 0.12);
      border-radius: 28px;
      overflow: hidden;
      box-shadow: 0 20px 60px rgba(124, 87, 167, 0.16);
      backdrop-filter: blur(6px);
    }

    .hero {
      position: relative;
      padding: 48px 48px 40px;
      background: linear-gradient(180deg, rgba(124, 87, 167, 0.96) 0%, rgba(100, 68, 138, 0.98) 100%);
      color: #fff;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 620px;
      overflow: hidden;
    }

    .hero::before,
    .hero::after {
      content: "";
      position: absolute;
      border-radius: 999px;
      pointer-events: none;
    }

    .hero::before {
      width: 280px;
      height: 280px;
      top: -80px;
      right: -60px;
      background: rgba(216, 203, 232, 0.22);
    }

    .hero::after {
      width: 220px;
      height: 220px;
      bottom: 80px;
      left: -70px;
      background: rgba(247, 224, 227, 0.16);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 14px;
      position: relative;
      z-index: 1;
    }

    .logo {
      width: 52px;
      height: 52px;
      border-radius: 16px;
      background: linear-gradient(135deg, #F7E0E3 0%, #D8CBE8 100%);
      color: var(--purple);
      display: grid;
      place-items: center;
      font-size: 24px;
      font-weight: 700;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }

    .brand-name {
      font-family: "Playfair Display", Georgia, serif;
      font-size: 30px;
      font-weight: 700;
      margin: 0;
      line-height: 1.1;
    }

    .brand-tag {
      margin: 4px 0 0;
      font-size: 13px;
      color: rgba(255, 255, 255, 0.8);
    }

    .hero-content {
      position: relative;
      z-index: 1;
      margin: 40px 0;
    }

    .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 14px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.16);
      color: #f6effa;
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 22px;
    }

    .eyebrow-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #bfe7cf;
      box-shadow: 0 0 0 4px rgba(191, 231, 207, 0.15);
    }

    .hero h1 {
      font-family: "Playfair Display", Georgia, serif;
      font-size: 48px;
      line-height: 1.12;
      margin: 0 0 18px;
      max-width: 520px;
    }

    .hero h1 span { color: #f3dce4; }

    .hero-text {
      margin: 0;
      max-width: 440px;
      font-size: 16px;
      line-height: 1.75;
      color: rgba(255, 255, 255, 0.86);
    }

    .features {
      margin-top: 34px;
      display: grid;
      gap: 14px;
      max-width: 420px;
    }

    .feature {
      display: flex;
      align-items: flex-start;
      gap: 14px;
    }

    .feature-icon {
      width: 38px;
      height: 38px;
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.13);
      border: 1px solid rgba(255, 255, 255, 0.1);
      display: grid;
      place-items: center;
      flex-shrink: 0;
      color: #f7e0e3;
    }

    .feature-icon svg {
      width: 18px;
      height: 18px;
      stroke: currentColor;
      fill: none;
      stroke-width: 1.8;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .feature p {
      margin: 0;
      font-size: 14px;
      line-height: 1.65;
      color: rgba(255, 255, 255, 0.86);
      padding-top: 2px;
    }

    .feature strong { color: #fff; font-weight: 600; }

    .hero-footer {
      position: relative;
      z-index: 1;
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 13px;
      color: rgba(255, 255, 255, 0.72);
    }

    .hero-footer-line {
      flex: 1;
      height: 1px;
      background: rgba(255, 255, 255, 0.18);
      max-width: 120px;
    }

    .form-panel {
      padding: 48px 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(180deg, #fffafc 0%, #fbf7fc 100%);
    }

    .form-wrap {
      width: 100%;
      max-width: 400px;
    }

    .form-badge {
      display: inline-block;
      padding: 7px 12px;
      border-radius: 999px;
      background: var(--mist);
      color: var(--purple);
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.4px;
      text-transform: uppercase;
      margin-bottom: 18px;
    }

    .form-wrap h2 {
      margin: 0 0 10px;
      font-family: "Playfair Display", Georgia, serif;
      font-size: 34px;
      color: #3b2a4a;
      line-height: 1.2;
    }

    .form-subtitle {
      margin: 0 0 28px;
      color: var(--muted);
      font-size: 15px;
      line-height: 1.7;
    }

    .alert {
      margin-bottom: 18px;
      padding: 13px 14px;
      border-radius: 12px;
      font-size: 14px;
      line-height: 1.5;
    }

    .alert-success {
      background: #ecf8f1;
      color: #0f6a3b;
      border: 1px solid #cfead9;
    }

    .alert-error {
      background: #fff1f3;
      color: #a63a4a;
      border: 1px solid #f2d6db;
    }

    .field { margin-bottom: 18px; }

    label {
      display: block;
      margin-bottom: 8px;
      font-size: 14px;
      font-weight: 600;
      color: #3f344a;
    }

    .input-wrap { position: relative; }

    .input-icon {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: #9a8ba8;
      display: flex;
      align-items: center;
      pointer-events: none;
    }

    .input-icon svg {
      width: 18px;
      height: 18px;
      stroke: currentColor;
      fill: none;
      stroke-width: 1.8;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    input[type="email"],
    input[type="password"],
    input[type="text"] {
      width: 100%;
      padding: 14px 16px 14px 44px;
      border: 1px solid #dccfe4;
      border-radius: 14px;
      background: #fcfafd;
      font: inherit;
      font-size: 15px;
      color: var(--ink);
      outline: none;
      transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    input::placeholder { color: #a79bb1; }
    input:hover { border-color: #c9b2da; }
    input:focus {
      border-color: var(--purple);
      background: #fff;
      box-shadow: 0 0 0 4px rgba(124, 87, 167, 0.1);
    }

    .input-error {
      border-color: #e7b8c1;
      background: #fffafa;
    }

    .field-error {
      margin-top: 7px;
      color: #b04657;
      font-size: 13px;
      line-height: 1.5;
    }

    .form-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin: 2px 0 24px;
      font-size: 14px;
    }

    .remember {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      color: var(--muted);
      font-weight: 500;
    }

    .remember input {
      width: 17px;
      height: 17px;
      margin: 0;
      accent-color: var(--primary);
    }

    .forgot {
      color: var(--purple);
      text-decoration: none;
      font-weight: 600;
    }

    .forgot:hover {
      text-decoration: underline;
      color: var(--purple-dark);
    }

    .resend-verification {
      margin-top: 18px;
      padding: 14px 16px;
      border: 1px solid var(--line);
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.62);
    }

    .resend-verification summary {
      color: var(--purple);
      cursor: pointer;
      font-weight: 600;
    }

    .resend-verification .form-subtitle {
      margin: 12px 0;
    }

    .resend-verification .field {
      margin-bottom: 12px;
    }

    .btn-primary {
      width: 100%;
      padding: 15px 18px;
      border: 0;
      border-radius: 14px;
      background: linear-gradient(180deg, #8B68B3 0%, var(--primary) 100%);
      color: #fff;
      font: inherit;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 10px 24px rgba(124, 87, 167, 0.22);
      transition: transform 0.15s ease, box-shadow 0.2s ease, filter 0.2s ease;
    }

    .btn-primary:hover {
      filter: brightness(0.98);
      transform: translateY(-1px);
      box-shadow: 0 14px 28px rgba(124, 87, 167, 0.26);
    }

    .btn-primary:active { transform: translateY(0); }

    .divider {
      display: flex;
      align-items: center;
      gap: 14px;
      margin: 24px 0 20px;
      color: #9a8ea3;
      font-size: 13px;
    }

    .divider::before,
    .divider::after {
      content: "";
      height: 1px;
      background: #eadfee;
      flex: 1;
    }

    .signup {
      text-align: center;
      margin: 0;
      font-size: 14px;
      color: var(--muted);
    }

    .signup a {
      color: var(--purple);
      font-weight: 700;
      text-decoration: none;
    }

    .signup a:hover { text-decoration: underline; }

    .demo-note {
      margin-top: 24px;
      padding: 14px 16px;
      background: #f8f3fa;
      border: 1px solid #eadff0;
      border-radius: 14px;
      font-size: 13px;
      color: #6a5f74;
      line-height: 1.7;
    }

    .demo-note strong { color: #4a3a5a; }
    .demo-note code {
      background: #efe7f3;
      padding: 2px 6px;
      border-radius: 6px;
      color: #6a4a8e;
      font-size: 12px;
    }

    @media (max-width: 960px) {
      .page {
        grid-template-columns: 1fr;
        max-width: 680px;
      }
      .hero {
        min-height: auto;
        padding: 38px 28px;
      }
      .hero h1 { font-size: 40px; max-width: none; }
      .form-panel { padding: 36px 28px; }
    }

    @media (max-width: 520px) {
      body { padding: 16px; }
      .hero { padding: 30px 22px; }
      .hero h1 { font-size: 34px; }
      .form-panel { padding: 28px 20px; }
      .form-wrap h2 { font-size: 30px; }
      .form-row {
        flex-direction: column;
        align-items: flex-start;
      }
    }
  </style>
</head>
<body>
  <main class="page">
    <section class="hero" aria-label="Présentation PaperShop">
      <div class="brand">
        <div class="logo" aria-hidden="true">P</div>
        <div>
          <p class="brand-name">PaperShop</p>
          <p class="brand-tag">Votre papeterie, bien organisée</p>
        </div>
      </div>

      <div class="hero-content">
        <div class="eyebrow">
          <span class="eyebrow-dot" aria-hidden="true"></span>
          Espace de gestion
        </div>

        <h1>Gérez votre papeterie avec <span>simplicité</span>.</h1>
        <p class="hero-text">
          Suivez vos clients, vos produits et vos commandes dans un espace clair et agréable.
          Tout ce qu'il faut pour garder le quotidien bien rangé.
        </p>

        <div class="features">
          <div class="feature">
            <div class="feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6"/><path d="M23 11h-6"/></svg>
            </div>
            <p><strong>Clients & commandes</strong><br>Retrouvez les informations importantes en quelques clics.</p>
          </div>
          <div class="feature">
            <div class="feature-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V7l-8-4-8 4v5c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-5"/></svg>
            </div>
            <p><strong>Accès sécurisé</strong><br>Chaque rôle dispose des droits adaptés à son travail.</p>
          </div>
        </div>
      </div>

      <div class="hero-footer">
        <span class="hero-footer-line" aria-hidden="true"></span>
        <span>PaperShop &bull; Gestion papeterie</span>
      </div>
    </section>

    <section class="form-panel" aria-label="Formulaire de connexion">
      <div class="form-wrap">
        <span class="form-badge">Bienvenue</span>
        <h2>Connexion</h2>
        <p class="form-subtitle">Heureux de vous revoir ! Connectez-vous pour accéder à votre espace.</p>

        <?php if (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
          <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (!empty($errors['global'])): ?>
          <div class="alert alert-error"><?= htmlspecialchars($errors['global'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="/login" novalidate>
          <?= \App\Support\Csrf::field() ?>
          <div class="field">
            <label for="email">Adresse email</label>
            <div class="input-wrap">
              <span class="input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M22 6l-10 7L2 6"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>
              </span>
              <input
                type="email"
                id="email"
                name="email"
                placeholder="vous@exemple.com"
                value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                class="<?= !empty($errors['email']) ? 'input-error' : '' ?>"
                required
                autocomplete="email"
              >
            </div>
            <?php if (!empty($errors['email'])): ?>
              <div class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
          </div>

          <div class="field">
            <label for="mot_de_passe">Mot de passe</label>
            <div class="input-wrap">
              <span class="input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              </span>
              <input
                type="password"
                id="mot_de_passe"
                name="mot_de_passe"
                placeholder="Votre mot de passe"
                class="<?= !empty($errors['mot_de_passe']) ? 'input-error' : '' ?>"
                required
                autocomplete="current-password"
              >
            </div>
            <?php if (!empty($errors['mot_de_passe'])): ?>
              <div class="field-error"><?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
          </div>

          <div class="form-row">
            <label class="remember">
              <input type="checkbox" name="remember">
              <span>Se souvenir de moi</span>
            </label>
            <a class="forgot" href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
          </div>

          <button type="submit" class="btn-primary">Se connecter</button>
        </form>

        <details id="resend-verification" class="resend-verification">
          <summary>Renvoyer le lien de vérification</summary>
          <p class="form-subtitle">Si vous n'avez pas reçu votre lien, saisissez à nouveau votre adresse email.</p>
          <form method="post" action="/renvoyer-verification-email">
            <?= \App\Support\Csrf::field() ?>
            <div class="field">
              <label for="resend-email">Adresse email</label>
              <input
                type="email"
                id="resend-email"
                name="email"
                placeholder="vous@exemple.com"
                required
                autocomplete="email"
              >
            </div>
            <button type="submit" class="btn-primary">Renvoyer le lien</button>
          </form>
        </details>

        <div class="divider">ou</div>

        <p class="signup">Pas encore de compte ? <a href="/register">Créer un compte</a></p>

        <div class="demo-note">
          <strong>Comptes de test :</strong><br>
          <code>admin@papershop.mg</code> / <code>Admin1234!</code>
        </div>
      </div>
    </section>
  </main>
<?php require __DIR__ . '/../partials/loading.php'; ?>
</body>
</html>
