<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Commande;
use App\Services\CommandeService;
use App\Services\Mailer;

/**
 * Suivi des commandes par l'ADMINISTRATEUR.
 *   GET   /api/admin/commandes?statut=en_attente
 *   GET   /api/admin/commandes/{id}
 *   PATCH /api/admin/commandes/{id}/statut   {statut, date_livraison_prevue?}  → {data, email_envoye}
 */
final class AdminCommandeApi extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $statut = $this->request->queryString('statut');
        $commandes = Commande::listAll($statut !== '' ? $statut : null);

        $compteurs = array_fill_keys(Commande::STATUTS, 0);
        foreach (Commande::listAll() as $c) {
            $compteurs[$c['statut']]++;
        }
        $this->json(['data' => array_map([Commande::class, 'present'], $commandes), 'meta' => ['compteurs' => $compteurs]]);
    }

    public function show(string $id): void
    {
        $this->requireAdmin();
        $commande = Commande::withDetails((int) $id) ?? throw new HttpException(404, 'Commande introuvable.');
        $this->json(['data' => Commande::present($commande) + [
            'transitions' => CommandeService::TRANSITIONS[$commande['statut']],
        ]]);
    }

    public function statut(string $id): void
    {
        $admin = $this->requireAdmin();
        $statut = $this->request->string('statut');
        $date = $this->request->string('date_livraison_prevue');

        $resultat = (new CommandeService(new Mailer()))->changerStatut((int) $id, $statut, $admin['id'], $date !== '' ? $date : null);
        $commande = $resultat['commande'];

        $this->json([
            'data'         => Commande::present($commande) + ['transitions' => CommandeService::TRANSITIONS[$commande['statut']]],
            'email_envoye' => $resultat['email_envoye'],
        ]);
    }
}
