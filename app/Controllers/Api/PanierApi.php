<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Services\Panier;

/**
 * API du panier (stocké en session, accessible aux visiteurs).
 *   GET    /api/panier                    → contenu
 *   POST   /api/panier/items              {produit_id, quantite}  → ajoute (cumule)
 *   PATCH  /api/panier/items/{produitId}  {quantite}              → change la quantité
 *   DELETE /api/panier/items/{produitId}                          → retire la ligne
 *   DELETE /api/panier                                            → vide le panier
 * Chaque réponse renvoie le panier complet recalculé par le serveur.
 */
final class PanierApi extends Controller
{
    private Panier $panier;

    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->panier = new Panier();
    }

    public function show(): void
    {
        $this->repondre();
    }

    public function add(): void
    {
        $data = $this->request->all() + ['quantite' => 1]; // + garde les clés de GAUCHE : la valeur envoyée gagne
        $this->validate($data, ['produit_id' => 'required|integer|min:1', 'quantite' => 'required|integer|min:1|max:999']);
        $this->panier->ajouter((int) $data['produit_id'], (int) $data['quantite']);
        $this->repondre();
    }

    public function update(string $produitId): void
    {
        $data = $this->request->all();
        $this->validate($data, ['quantite' => 'required|integer|min:1|max:999']);
        $this->panier->modifier((int) $produitId, (int) $data['quantite']);
        $this->repondre();
    }

    public function remove(string $produitId): void
    {
        $this->panier->retirer((int) $produitId);
        $this->repondre();
    }

    public function clear(): void
    {
        $this->panier->vider();
        $this->repondre();
    }

    private function repondre(): void
    {
        $this->json(['data' => $this->panier->contenu()]);
    }
}
