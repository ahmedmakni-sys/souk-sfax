<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Categorie;
use App\Models\Produit;

final class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('front/home', [
            'titre'       => 'Artisanat tunisien',
            'categories'  => Categorie::allWithCount(),
            'promotions'  => Produit::promotions(4),
            'nouveautes'  => Produit::search(['tri' => 'recent'], 1, 4)['data'],
        ]);
    }
}
