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
$app->set('db', $pdo);

$app->set('flight.base_url', $config['app']['base_url'] ?? '/');
$app->set('flight.views.path', $projectRoot . $ds . 'app' . $ds . 'views');

$router = $app->router();
require __DIR__ . $ds . 'routes.php';

$app->start();
