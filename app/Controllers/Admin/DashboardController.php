<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Categorie;
use App\Models\Client;
use App\Models\Commande;
use App\Models\Produit;

/** Tableau de bord : chiffres clés de la boutique. */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $admin = $this->requireAdmin();

        $this->render('admin/dashboard', [
            'titre'       => 'Tableau de bord',
            'admin'       => $admin,
            'stats'       => [
                'produits'   => Produit::count(),
                'categories' => Categorie::count(),
                'en_attente' => Commande::countByStatut('en_attente'),
                'clients'    => Client::count(),
            ],
            'stockFaible' => Produit::stockFaible(5),
        ], 'layouts/admin');
    }
}
