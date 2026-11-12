<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Categorie;

final class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('front/home', [
            'titre'      => 'Artisanat tunisien',
            'categories' => Categorie::all('nom'),
        ]);
    }
}
