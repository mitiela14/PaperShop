<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\CategorieController;
use App\Controller\CommandePageController;
use App\Controller\CommandeController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\JournalController;
use App\Controller\CorbeilleController;
use App\Controller\ProduitController;
use App\Controller\StockController;
use App\Controller\UtilisateurAdminController;

/** @var \flight\net\Router $router */

$router->get('/', [HomeController::class, 'index']);
$router->get('/admin', [HomeController::class, 'index']);
$router->get('/test-pdo', [HomeController::class, 'testPdo']);
$router->get('/tableau-de-bord', [DashboardController::class, 'dailyOrders']);
$router->get('/api/tableau-de-bord', [DashboardController::class, 'index']);

$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/renvoyer-verification-email', [AuthController::class, 'resendEmailVerification']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/mot-de-passe-oublie', [AuthController::class, 'showForgotPassword']);
$router->post('/mot-de-passe-oublie', [AuthController::class, 'forgotPassword']);
$router->get('/reset-password', [AuthController::class, 'showResetPassword']);
$router->post('/reset-password', [AuthController::class, 'resetPassword']);
$router->get('/verification-email', [AuthController::class, 'verifyEmail']);
$router->get('/verification-changement-email', [AuthController::class, 'confirmEmailChange']);

$router->get('/profil', [\App\Controller\ProfilController::class, 'show']);
$router->post('/profil', [\App\Controller\ProfilController::class, 'updateProfile']);
$router->post('/profil/mot-de-passe', [\App\Controller\ProfilController::class, 'updatePassword']);
$router->post('/profil/langue', [\App\Controller\ProfilController::class, 'updateLanguage']);
$router->post('/profil/notifications', [\App\Controller\ProfilController::class, 'updateNotifications']);

$router->get('/categories', [CategorieController::class, 'index']);
$router->get('/categories/nouvelle', [CategorieController::class, 'create']);
$router->post('/categories', [CategorieController::class, 'store']);
$router->get('/categories/@id/modifier', [CategorieController::class, 'edit']);
$router->post('/categories/@id/modifier', [CategorieController::class, 'update']);
$router->post('/categories/@id/etat', [CategorieController::class, 'toggleActive']);
$router->post('/categories/@id/supprimer', [CategorieController::class, 'delete']);
$router->post('/categories/@id/supprimer-definitif', [CategorieController::class, 'forceDelete']);

$router->get('/admin/utilisateurs', [UtilisateurAdminController::class, 'index']);
$router->get('/admin/utilisateurs/nouveau', [UtilisateurAdminController::class, 'create']);
$router->post('/admin/utilisateurs/nouveau', [UtilisateurAdminController::class, 'store']);
$router->get('/admin/utilisateurs/@id', [UtilisateurAdminController::class, 'show']);
$router->get('/admin/utilisateurs/@id/modifier', [UtilisateurAdminController::class, 'edit']);
$router->post('/admin/utilisateurs/@id/modifier', [UtilisateurAdminController::class, 'update']);
$router->post('/admin/utilisateurs/@id/etat', [UtilisateurAdminController::class, 'toggleActive']);
$router->post('/admin/utilisateurs/@id/supprimer', [UtilisateurAdminController::class, 'delete']);
$router->get('/admin/journal', [JournalController::class, 'index']);

$router->get('/corbeille', [CorbeilleController::class, 'index']);
$router->post('/corbeille/@type/@id/restaurer', [CorbeilleController::class, 'restore']);
$router->post('/corbeille/@type/@id/supprimer-definitif', [CorbeilleController::class, 'forceDelete']);

$router->get('/produits', [ProduitController::class, 'index']);
$router->get('/produits/nouveau', [ProduitController::class, 'create']);
$router->post('/produits/nouveau', [ProduitController::class, 'store']);
$router->get('/produits/@id', [ProduitController::class, 'show']);
$router->get('/produits/@id/modifier', [ProduitController::class, 'edit']);
$router->post('/produits/@id/modifier', [ProduitController::class, 'update']);
$router->post('/produits/@id/etat', [ProduitController::class, 'toggleActive']);
$router->post('/produits/@id/supprimer', [ProduitController::class, 'delete']);

$router->get('/mouvements-stock', [StockController::class, 'index']);
$router->get('/mouvements-stock/nouveau', [StockController::class, 'create']);
$router->post('/mouvements-stock/nouveau', [StockController::class, 'store']);
$router->get('/mouvements-stock/@id', [StockController::class, 'show']);

$router->get('/commandes', [CommandePageController::class, 'index']);
$router->get('/commandes/nouvelle', [CommandePageController::class, 'create']);
$router->post('/commandes/nouvelle', [CommandePageController::class, 'store']);
$router->get('/commandes/@id', [CommandePageController::class, 'show']);
$router->get('/commandes/@id/modifier', [CommandePageController::class, 'edit']);
$router->post('/commandes/@id/lignes', [CommandePageController::class, 'replaceLines']);
$router->post('/commandes/@id/statut', [CommandePageController::class, 'changeStatus']);

$router->get('/api/commandes', [CommandeController::class, 'index']);
$router->post('/api/commandes', [CommandeController::class, 'store']);
$router->get('/api/commandes/@id', [CommandeController::class, 'show']);
$router->post('/api/commandes/@id/lignes', [CommandeController::class, 'replaceLines']);
$router->post('/api/commandes/@id/statut', [CommandeController::class, 'changeStatus']);
$router->post('/api/commandes/@id/annuler', [CommandeController::class, 'cancel']);
