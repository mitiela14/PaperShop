<?php

use App\Support\Auth;
use App\Models\PreferenceUtilisateur;

$navUser = Auth::user();
$language = isset($language)
    ? $language
    : ($navUser === null ? 'fr' : (new PreferenceUtilisateur())->languageForUser((int) $navUser['id']));
$isEnglish = $language === 'en';
$labels = $isEnglish ? [
    'home' => 'Home',
    'categories' => 'Categories',
    'products' => 'Products',
    'stock' => 'Stock movements',
    'orders' => 'Orders',
    'dashboard' => 'Dashboard',
    'trash' => 'Trash',
    'users' => 'Users',
    'journal' => 'Activity log',
    'profile' => 'My profile',
    'logout' => 'Log out',
    'login' => 'Log in',
    'navigation' => 'Main navigation',
    'verification' => 'Your account is read-only until your email address is verified. Log out to request a new verification link from the sign-in page.',
] : [
    'home' => 'Accueil',
    'categories' => 'Catégories',
    'products' => 'Produits',
    'stock' => 'Mouvements de stock',
    'orders' => 'Commandes',
    'dashboard' => 'Tableau de bord',
    'trash' => 'Corbeille',
    'users' => 'Utilisateurs',
    'journal' => 'Journal',
    'profile' => 'Mon profil',
    'logout' => 'Déconnexion',
    'login' => 'Connexion',
    'navigation' => 'Navigation principale',
    'verification' => 'Votre compte est en lecture seule jusqu’à la vérification de votre adresse email. Déconnectez-vous pour demander un nouveau lien depuis la page de connexion.',
];
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$role = (string) ($navUser['role_nom'] ?? '');

$items = [];
$items[] = ['label' => $labels['home'], 'href' => '/', 'roles' => ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT']];
if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR'], true)) {
    $items[] = ['label' => $labels['categories'], 'href' => '/categories', 'roles' => ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR']];
}
if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT'], true)) {
    $items[] = ['label' => $labels['products'], 'href' => '/produits', 'roles' => ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT']];
}
if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true)) {
    $items[] = ['label' => $labels['stock'], 'href' => '/mouvements-stock', 'roles' => ['ADMINISTRATEUR', 'GESTIONNAIRE']];
}
if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT'], true)) {
    $items[] = ['label' => $labels['orders'], 'href' => '/commandes', 'roles' => ['ADMINISTRATEUR', 'GESTIONNAIRE', 'UTILISATEUR', 'CLIENT']];
}
if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true)) {
    $items[] = ['label' => $labels['dashboard'], 'href' => '/tableau-de-bord', 'roles' => ['ADMINISTRATEUR', 'GESTIONNAIRE']];
}
if (in_array($role, ['ADMINISTRATEUR', 'GESTIONNAIRE'], true)) {
    $items[] = ['label' => $labels['trash'], 'href' => '/corbeille', 'roles' => ['ADMINISTRATEUR', 'GESTIONNAIRE']];
}
if ($role === 'ADMINISTRATEUR') {
    $items[] = ['label' => $labels['users'], 'href' => '/admin/utilisateurs', 'roles' => ['ADMINISTRATEUR']];
    $items[] = ['label' => $labels['journal'], 'href' => '/admin/journal', 'roles' => ['ADMINISTRATEUR']];
}

$isActive = static function (string $href, string $currentPath): bool {
    if ($href === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $href || str_starts_with($currentPath, $href . '/');
};
?>
<style>
  .ps-nav { background:#fff; border-bottom:1px solid #e6dfee; box-shadow:0 1px 4px rgba(47,36,56,.04); margin-bottom:24px; }
  .ps-nav__inner { max-width:1150px; margin:0 auto; padding:12px 20px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
  .ps-nav__brand { font-weight:700; color:#7C57A7; text-decoration:none; font-size:20px; letter-spacing:.2px; }
  .ps-nav__links { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
  .ps-nav__link { color:#4a3f56; text-decoration:none; padding:8px 10px; border-radius:8px; font-size:14px; font-weight:600; }
  .ps-nav__link:hover { background:#f6f1fa; color:#5f3f86; }
  .ps-nav__link.is-active { background:#efe7f6; color:#6a4295; }
  .ps-nav__right { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-left:auto; }
  .ps-nav__user { color:#6f6578; font-size:13px; }
  .ps-nav__logout { background:#D8CBE8; color:#433454; border:0; border-radius:8px; padding:8px 12px; cursor:pointer; font:inherit; font-size:13px; font-weight:600; }
  .ps-nav__login { background:#7C57A7; color:#fff; text-decoration:none; border-radius:8px; padding:8px 12px; font-size:13px; font-weight:600; }
  .ps-email-verification-banner { max-width:1150px; margin:-12px auto 24px; padding:12px 20px; border:1px solid #D8CBE8; border-radius:10px; background:#F7F1FB; color:#433454; font-size:14px; line-height:1.5; }
  @media (max-width: 700px) { .ps-nav__inner { align-items:flex-start; } .ps-nav__right { margin-left:0; } }
  @media (max-width: 700px) { .ps-email-verification-banner { margin:-12px 14px 20px; padding:12px 14px; } }
</style>
<?php require __DIR__ . '/theme.php'; ?>
<nav class="ps-nav" aria-label="<?= htmlspecialchars($labels['navigation'], ENT_QUOTES, 'UTF-8') ?>">
  <div class="ps-nav__inner">
    <a class="ps-nav__brand" href="/">
      <span class="ps-nav__logo" aria-hidden="true">P</span>
      <span>PaperShop</span>
    </a>
    <div class="ps-nav__links">
      <?php foreach ($items as $item): ?>
        <?php if ($navUser !== null && in_array($role, $item['roles'], true)): ?>
          <a class="ps-nav__link <?= $isActive($item['href'], $currentPath) ? 'is-active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>" <?= $isActive($item['href'], $currentPath) ? 'aria-current="page"' : '' ?>>
            <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
      <?php if ($navUser === null): ?>
        <a class="ps-nav__link <?= $isActive('/', $currentPath) ? 'is-active' : '' ?>" href="/"><?= htmlspecialchars($labels['home'], ENT_QUOTES, 'UTF-8') ?></a>
      <?php endif; ?>
    </div>
    <div class="ps-nav__right">
      <?php if ($navUser !== null): ?>
        <span class="ps-nav__user">
          <?= htmlspecialchars(trim(($navUser['prenom'] ?? '') . ' ' . ($navUser['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
          (<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>)
        </span>
        <a class="ps-nav__link <?= $isActive('/profil', $currentPath) ? 'is-active' : '' ?>" href="/profil"><?= htmlspecialchars($labels['profile'], ENT_QUOTES, 'UTF-8') ?></a>
        <form method="post" action="/logout" style="margin:0;">
          <?= \App\Support\Csrf::field() ?>
          <button class="ps-nav__logout" type="submit"><?= htmlspecialchars($labels['logout'], ENT_QUOTES, 'UTF-8') ?></button>
        </form>
      <?php else: ?>
        <a class="ps-nav__login" href="/login"><?= htmlspecialchars($labels['login'], ENT_QUOTES, 'UTF-8') ?></a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<?php if ($navUser !== null && !Auth::emailVerified()): ?>
  <div class="ps-email-verification-banner" role="status">
    <?= htmlspecialchars($labels['verification'], ENT_QUOTES, 'UTF-8') ?>
  </div>
<?php endif; ?>
