<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Commande;

/** Espace client : historique et suivi des commandes. */
final class CompteController extends Controller
{
    public function commandes(): void
    {
        $client = $this->requireClient();
        $this->render('front/mes-commandes', [
            'titre'     => 'Mes commandes',
            'client'    => $client,
            'commandes' => Commande::forClient($client['id']),
        ]);
    }

    public function commande(string $id): void
    {
        $client = $this->requireClient();
        $commande = Commande::findForClient((int) $id, $client['id'])
            ?? throw new HttpException(404, 'Commande introuvable.');
        $this->render('front/commande', [
            'titre'    => 'Commande ' . Commande::numero($commande),
            'commande' => $commande,
            'nouvelle' => $this->request->queryString('nouvelle') === '1',
        ]);
    }
}
