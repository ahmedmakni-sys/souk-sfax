<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Categorie;

/** Page de gestion des produits : tableau, filtres et formulaire via l'API (admin-produits.js). */
final class ProduitController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->render('admin/produits', [
            'titre'      => 'Produits',
            'categories' => Categorie::all('nom'),
            'scripts'    => ['admin-produits.js'],
        ], 'layouts/admin');
    }
}
