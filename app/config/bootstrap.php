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

$pdo->exec("CREATE TABLE IF NOT EXISTS historique_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    point_vente_id INTEGER,
    action TEXT NOT NULL,
    table_concernee TEXT,
    enregistrement_id INTEGER,
    details TEXT,
    date_action DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)
)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_historique_actions_date ON historique_actions(date_action)");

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
$pdo->exec("CREATE TABLE IF NOT EXISTS changements_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL UNIQUE,
    nouvel_email TEXT NOT NULL UNIQUE,
    token_hash TEXT NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS demandes_reinitialisation_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT,
    date_demande DATETIME DEFAULT CURRENT_TIMESTAMP
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS historique_statuts_commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    ancien_statut TEXT NOT NULL,
    nouveau_statut TEXT NOT NULL,
    utilisateur_id INTEGER,
    date_changement DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (commande_id) REFERENCES commandes(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
    CHECK (ancien_statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    CHECK (nouveau_statut IN ('draft', 'validated', 'delivered', 'cancelled'))
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS preferences_utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL UNIQUE,
    langue TEXT NOT NULL DEFAULT 'fr',
    notifications_actives INTEGER NOT NULL DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CHECK (langue IN ('fr', 'en')),
    CHECK (notifications_actives IN (0, 1))
)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_reset_user ON reinitialisations_mot_de_passe(utilisateur_id)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_verif_user ON verifications_email(utilisateur_id)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_changements_email_expiration ON changements_email(expire_le)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_demande_reset_email ON demandes_reinitialisation_mot_de_passe(email, date_demande)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_demande_reset_ip ON demandes_reinitialisation_mot_de_passe(ip, date_demande)");
$pdo->exec("CREATE INDEX IF NOT EXISTS idx_historique_statuts_commande ON historique_statuts_commandes(commande_id, date_changement)");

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

\App\Support\OrderSchema::migrate($pdo);

$app->set('db', $pdo);

$app->set('flight.base_url', $config['app']['base_url'] ?? '/');
$app->set('flight.views.path', $projectRoot . $ds . 'app' . $ds . 'views');
$app->map('accessDenied', static function (string $message) use ($app): void {
    $html = $app->view()->fetch('errors/403.php', ['message' => $message]);
    $app->halt(403, $html);
});

$router = $app->router();
require __DIR__ . $ds . 'routes.php';

$app->start();
