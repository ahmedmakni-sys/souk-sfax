<?php
/*
 * Routes des PAGES (réponses HTML).
 * $router est créé dans public/index.php.
 */

use App\Controllers\AuthController;
use App\Controllers\CatalogueController;
use App\Controllers\CompteController;
use App\Controllers\HomeController;
use App\Controllers\Admin\AuthController as AdminAuthController;
use App\Controllers\Admin\CategorieController as AdminCategorieController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ProduitController as AdminProduitController;

// ---------- Front Office ----------
$router->get('/', [HomeController::class, 'index']);
$router->get('/produits', [CatalogueController::class, 'index']);
$router->get('/produits/{id:\d+}', [CatalogueController::class, 'show']);

$router->get('/connexion', [AuthController::class, 'showLogin']);
$router->post('/connexion', [AuthController::class, 'login']);
$router->get('/inscription', [AuthController::class, 'showRegister']);
$router->post('/inscription', [AuthController::class, 'register']);
$router->post('/deconnexion', [AuthController::class, 'logout']);

$router->get('/mes-commandes', [CompteController::class, 'commandes']);

// ---------- Back Office ----------
$router->get('/admin/connexion', [AdminAuthController::class, 'showLogin']);
$router->post('/admin/connexion', [AdminAuthController::class, 'login']);
$router->post('/admin/deconnexion', [AdminAuthController::class, 'logout']);

$router->get('/admin', [DashboardController::class, 'index']);
$router->get('/admin/categories', [AdminCategorieController::class, 'index']);
$router->get('/admin/produits', [AdminProduitController::class, 'index']);
