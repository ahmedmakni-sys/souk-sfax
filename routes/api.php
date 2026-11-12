<?php
/*
 * Routes de l'API REST (réponses JSON), toutes préfixées par /api.
 * Verbes HTTP : GET lire · POST créer · PUT remplacer · PATCH modifier une partie · DELETE supprimer.
 */

use App\Controllers\Api\AdminCommandeApi;
use App\Controllers\Api\CategorieApi;
use App\Controllers\Api\CommandeApi;
use App\Controllers\Api\PanierApi;
use App\Controllers\Api\ProduitApi;

// ---------- Catégories ----------
$router->get('/api/categories', [CategorieApi::class, 'index']);
$router->post('/api/categories', [CategorieApi::class, 'store']);
$router->put('/api/categories/{id:\d+}', [CategorieApi::class, 'update']);
$router->delete('/api/categories/{id:\d+}', [CategorieApi::class, 'destroy']);

// ---------- Produits ----------
$router->get('/api/produits', [ProduitApi::class, 'index']);
$router->get('/api/produits/{id:\d+}', [ProduitApi::class, 'show']);
$router->post('/api/produits', [ProduitApi::class, 'store']);
$router->put('/api/produits/{id:\d+}', [ProduitApi::class, 'update']);
$router->post('/api/produits/{id:\d+}/photo', [ProduitApi::class, 'photo']);
$router->delete('/api/produits/{id:\d+}', [ProduitApi::class, 'destroy']);

// ---------- Panier (session) ----------
$router->get('/api/panier', [PanierApi::class, 'show']);
$router->delete('/api/panier', [PanierApi::class, 'clear']);
$router->post('/api/panier/items', [PanierApi::class, 'add']);
$router->patch('/api/panier/items/{id:\d+}', [PanierApi::class, 'update']);
$router->delete('/api/panier/items/{id:\d+}', [PanierApi::class, 'remove']);

// ---------- Commandes du client ----------
$router->post('/api/commandes', [CommandeApi::class, 'store']);
$router->get('/api/commandes', [CommandeApi::class, 'index']);
$router->get('/api/commandes/{id:\d+}', [CommandeApi::class, 'show']);

// ---------- Commandes (administrateur) ----------
$router->get('/api/admin/commandes', [AdminCommandeApi::class, 'index']);
$router->get('/api/admin/commandes/{id:\d+}', [AdminCommandeApi::class, 'show']);
$router->patch('/api/admin/commandes/{id:\d+}/statut', [AdminCommandeApi::class, 'statut']);
