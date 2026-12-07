<?php

declare(strict_types=1);

$ds = DIRECTORY_SEPARATOR;
$projectRoot = dirname(__DIR__, 2);

require $projectRoot . $ds . 'vendor' . $ds . 'autoload.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$app = Flight::app();

$config = require __DIR__ . $ds . 'config.php';

$databaseConfig = $config['database'];
$databasePath = $databaseConfig['file_path'];

if (!is_file($databasePath)) {
    throw new RuntimeException("Base SQLite introuvable : {$databasePath}");
}

$pdo = new PDO(
    'sqlite:' . $databasePath,
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->exec("CREATE TABLE IF NOT EXISTS reinitialisations_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    utilise_le DATETIME,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS verifications_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    verifie_le DATETIME,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_reset_user ON reinitialisations_mot_de_passe(utilisateur_id)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_verif_user ON verifications_email(utilisateur_id)");

$columns = $pdo->query("PRAGMA table_info('utilisateurs')")->fetchAll();
$hasEmailVerifie = false;
$hasResetAttempts = false;
foreach ($columns as $col) {
    if (($col['name'] ?? '') === 'email_verifie_le') { $hasEmailVerifie = true; }
    if (($col['name'] ?? '') === 'login_attempts') { $hasResetAttempts = true; }
}
if (!$hasEmailVerifie) {
    $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN email_verifie_le DATETIME");
}
if (!$hasResetAttempts) {
    $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN login_attempts INTEGER NOT NULL DEFAULT 0");
    $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN locked_until DATETIME");
}

$app->set('db', $pdo);

$app->set('flight.base_url', $config['app']['base_url'] ?? '/');
$app->set('flight.views.path', $projectRoot . $ds . 'app' . $ds . 'views');

Flight::map('notFound', function (): void {
    http_response_code(404);
    $view = Flight::get('flight.views.path') . DIRECTORY_SEPARATOR . 'errors' . DIRECTORY_SEPARATOR . '404.php';
    if (is_file($view)) {
        Flight::render('errors/404.php');
        return;
    }
    echo 'Page introuvable.';
});

Flight::map('accessDenied', function (string $message = 'Accès refusé.'): void {
    http_response_code(403);
    $view = Flight::get('flight.views.path') . DIRECTORY_SEPARATOR . 'errors' . DIRECTORY_SEPARATOR . '403.php';
    if (is_file($view)) {
        Flight::render('errors/403.php', ['message' => $message]);
        return;
    }
    echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
});

$router = $app->router();

$router->before('/*', function (): bool {
    $url = (string) (Flight::request()->url ?? '/');
    $path = parse_url($url, PHP_URL_PATH);
    $path = is_string($path) && $path !== '' ? $path : '/';

    $publicPaths = [
        '/',
        '/login',
        '/register',
        '/mot-de-passe-oublie',
        '/reset-password',
        '/verification-email',
    ];

    if (in_array($path, $publicPaths, true)) {
        return true;
    }

    // Static assets (if any) should not be blocked by auth.
    if (preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|webp|woff2?)$/i', $path) === 1) {
        return true;
    }

    if (!\App\Support\Auth::check()) {
        \App\Support\Auth::flash('error', 'Vous devez vous connecter pour accéder à cette page.');
        Flight::redirect('/login');
        return false;
    }

    // Validate session user against DB (disabled/deleted/role changed).
    $db = Flight::app()->get('db');
    if ($db instanceof \PDO) {
        $stmt = $db->prepare('SELECT u.id, u.actif, r.nom AS role_nom FROM utilisateurs u INNER JOIN roles r ON r.id = u.role_id WHERE u.id = :id LIMIT 1');
        $stmt->execute(['id' => (int) \App\Support\Auth::id()]);
        $row = $stmt->fetch();

        if ($row === false || (int) ($row['actif'] ?? 0) !== 1) {
            \App\Support\Auth::logout();
            \App\Support\Auth::start();
            \App\Support\Auth::flash('error', 'Votre session n\'est plus valide. Veuillez vous reconnecter.');
            Flight::redirect('/login');
            return false;
        }

        // Keep session role in sync with DB (server-side source of truth).
        $sessionUser = \App\Support\Auth::user();
        if (is_array($sessionUser) && (string) ($sessionUser['role_nom'] ?? '') !== (string) ($row['role_nom'] ?? '')) {
            $_SESSION['user']['role_nom'] = (string) $row['role_nom'];
        }
    }

    // Defense in depth: admin area only for active administrators.
    if ($path === '/admin' || str_starts_with($path, '/admin/')) {
        if (!\App\Support\Auth::hasRole('ADMINISTRATEUR')) {
            Flight::accessDenied('Accès refusé. Vous n\'avez pas les droits nécessaires.');
            return false;
        }
    }

    return true;
});

require __DIR__ . $ds . 'routes.php';

$app->start();
