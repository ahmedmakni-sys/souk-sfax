<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\HttpException;
use App\Models\Commande;
use App\Services\CommandeService;
use App\Services\Mailer;
use App\Services\Panier;

/**
 * Commandes du CLIENT connecté.
 *   POST /api/commandes        {adresse, ville, telephone}  → passe la commande avec le panier → 201
 *   GET  /api/commandes                                     → mes commandes
 *   GET  /api/commandes/{id}                                → détail (404 si ce n'est pas la mienne)
 */
final class CommandeApi extends Controller
{
    public function store(): void
    {
        $client = $this->requireClient();
        $data = $this->request->all();
        $this->validate($data, [
            'adresse'   => 'required|max:255',
            'ville'     => 'required|max:100',
            'telephone' => ['required', 'regex:/^\+?[0-9 ]{8,20}$/'],
        ]);

        // On transmet le panier tel quel : passer() refuse (409) tout produit épuisé, masqué ou supprimé,
        // et le panier est conservé pour que le client voie le problème.
        $panier = new Panier();
        $id = (new CommandeService(new Mailer()))->passer($client['id'], $panier->items(), [
            'adresse'   => trim((string) $data['adresse']),
            'ville'     => trim((string) $data['ville']),
            'telephone' => trim((string) $data['telephone']),
        ]);
        $panier->vider();

        $this->json(['data' => Commande::present(Commande::withDetails($id))], 201);
    }

    public function index(): void
    {
        $client = $this->requireClient();
        $this->json(['data' => array_map([Commande::class, 'present'], Commande::forClient($client['id']))]);
    }

    public function show(string $id): void
    {
        $client = $this->requireClient();
        $commande = Commande::findForClient((int) $id, $client['id']) ?? throw new HttpException(404, 'Commande introuvable.');
        $this->json(['data' => Commande::present($commande)]);
    }
}
