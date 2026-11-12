<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Client;
use App\Services\Panier;

final class PanierController extends Controller
{
    /** Page panier : le tableau est géré par panier.js (API /api/panier). */
    public function index(): void
    {
        $this->render('front/panier', ['titre' => 'Mon panier', 'connecte' => Auth::client() !== null, 'scripts' => ['panier.js']]);
    }

    /** Validation de la commande : réservée aux clients connectés. */
    public function checkout(): void
    {
        $session = $this->requireClient();
        $contenu = (new Panier())->contenu();
        if ($contenu['lignes'] === []) {
            Session::flash('info', 'Votre panier est vide.');
            $this->redirect('/panier');
        }
        $this->render('front/checkout', [
            'titre'   => 'Valider ma commande',
            'client'  => Client::find($session['id']),
            'contenu' => $contenu,
            'scripts' => ['checkout.js'],
        ]);
    }
}
