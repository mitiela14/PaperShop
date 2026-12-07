<?php

declare(strict_types=1);

use App\Controller\HomeController;

/** @var \flight\net\Router $router */

$router->get('/', [HomeController::class, 'index']);
$router->get('/test-pdo', [HomeController::class, 'testPdo']);
