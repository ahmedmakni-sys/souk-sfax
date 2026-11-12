<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Categorie;
use App\Models\Produit;

/**
 * Catalogue (Front Office).
 * La page /produits ne contient que le formulaire de filtres : la grille est chargée
 * par catalogue.js avec fetch('/api/produits?...'), sans recharger la page.
 */
final class CatalogueController extends Controller
{
    public function index(): void
    {
        $filtres = [];
        foreach (['categorie', 'q', 'min', 'max', 'promo', 'tri'] as $cle) {
            $filtres[$cle] = $this->request->queryString($cle);
        }
        $this->render('front/catalogue', [
            'titre'      => $filtres['promo'] ? 'Promotions' : 'Catalogue',
            'categories' => Categorie::allWithCount(),
            'filtres'    => $filtres,
            'scripts'    => ['catalogue.js'],
        ]);
    }

    public function show(string $id): void
    {
        $produit = Produit::findDetail((int) $id) ?? throw new HttpException(404, 'Ce produit n\'existe pas ou n\'est plus disponible.');
        $similaires = array_values(array_filter(
            Produit::search(['categorie' => $produit['categorie_id']], 1, 5)['data'],
            fn (array $p) => (int) $p['id'] !== (int) $produit['id']
        ));

        $this->render('front/produit', [
            'titre'      => $produit['designation'],
            'p'          => $produit,
            'similaires' => array_slice($similaires, 0, 4),
        ]);
    }
}
