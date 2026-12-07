<?php

declare(strict_types=1);

use App\Controller\HomeController;
use App\Controller\CategorieController;

/** @var \flight\net\Router $router */

$router->get('/', [HomeController::class, 'index']);
$router->get('/test-pdo', [HomeController::class, 'testPdo']);
$router->get('/categories', [CategorieController::class, 'index']);
$router->get('/categories/nouvelle', [CategorieController::class, 'create']);
$router->post('/categories', [CategorieController::class, 'store']);
$router->get('/categories/@id/modifier', [CategorieController::class, 'edit']);
$router->post('/categories/@id/modifier', [CategorieController::class, 'update']);
$router->post('/categories/@id/supprimer', [CategorieController::class, 'delete']);
