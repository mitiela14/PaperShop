<?php

declare(strict_types=1);

$ds = DIRECTORY_SEPARATOR;
$projectRoot = dirname(__DIR__, 2);

require $projectRoot . $ds . 'vendor' . $ds . 'autoload.php';

$app = Flight::app();

$config = require __DIR__ . $ds . 'config.php';

$app->set('flight.base_url', $config['app']['base_url'] ?? '/');
$app->set('flight.views.path', $projectRoot . $ds . 'app' . $ds . 'views');

$router = $app->router();
require __DIR__ . $ds . 'routes.php';

$app->start();
