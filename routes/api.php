<?php
/*
 * Routes de l'API REST (réponses JSON), toutes préfixées par /api.
 * Verbes HTTP : GET lire · POST créer · PUT remplacer · PATCH modifier une partie · DELETE supprimer.
 */

use App\Controllers\Api\CategorieApi;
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
