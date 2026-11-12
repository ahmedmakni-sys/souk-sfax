<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Models\Produit;

/**
 * Panier stocké dans la session : $_SESSION['panier'] = [produit_id => quantité].
 *
 * On ne garde QUE les identifiants et les quantités. Les noms et les prix sont
 * relus dans la base à chaque affichage : un prix ne peut pas être falsifié
 * depuis le navigateur, et une promotion modifiée s'applique immédiatement.
 */
final class Panier
{
    private const CLE = 'panier';

    /** @return array<int,int> */
    public function items(): array
    {
        return $_SESSION[self::CLE] ?? [];
    }

    public function ajouter(int $produitId, int $quantite): void
    {
        $this->verifierQuantite($quantite);
        $produit = $this->produitVendable($produitId);
        $total = ($this->items()[$produitId] ?? 0) + $quantite;
        $this->verifierStock($produit, $total);
        $_SESSION[self::CLE][$produitId] = $total;
    }

    public function modifier(int $produitId, int $quantite): void
    {
        if (!isset($this->items()[$produitId])) {
            throw new HttpException(404, 'Ce produit n\'est pas dans votre panier.');
        }
        $this->verifierQuantite($quantite);
        $this->verifierStock($this->produitVendable($produitId), $quantite);
        $_SESSION[self::CLE][$produitId] = $quantite;
    }

    public function retirer(int $produitId): void
    {
        if (!isset($this->items()[$produitId])) {
            throw new HttpException(404, 'Ce produit n\'est pas dans votre panier.');
        }
        unset($_SESSION[self::CLE][$produitId]);
    }

    public function vider(): void
    {
        unset($_SESSION[self::CLE]);
    }

    /**
     * Contenu détaillé du panier, calculé depuis la base.
     * Les produits supprimés ou devenus indisponibles sont retirés (et listés dans "retires").
     * @return array{lignes: array, total: float, nb_articles: int, retires: string[]}
     */
    public function contenu(): array
    {
        $lignes = [];
        $retires = [];
        $total = 0.0;
        $nb = 0;

        foreach ($this->items() as $id => $quantite) {
            $p = Produit::findDetail((int) $id, true);
            if ($p === null || !$p['disponible'] || (int) $p['quantite_stock'] === 0) {
                if ($p !== null) {
                    $retires[] = $p['designation'];
                }
                unset($_SESSION[self::CLE][$id]);
                continue;
            }
            $prixUnitaire = Produit::prixEffectif($p);
            $montant = round($prixUnitaire * $quantite, 3);
            $lignes[] = [
                'produit_id'        => (int) $p['id'],
                'reference'         => $p['reference'],
                'designation'       => $p['designation'],
                'categorie_code'    => $p['categorie_code'],
                'photo_url'         => $p['photo'] ? url('uploads/produits/' . $p['photo']) : null,
                'prix'              => (float) $p['prix'],
                'en_promotion'      => (bool) $p['en_promotion'],
                'prix_unitaire'     => $prixUnitaire,
                'quantite'          => (int) $quantite,
                'montant'           => $montant,
                'quantite_stock'    => (int) $p['quantite_stock'],
                'stock_insuffisant' => $quantite > (int) $p['quantite_stock'],
            ];
            $total += $montant;
            $nb += $quantite;
        }
        if (empty($_SESSION[self::CLE])) {
            unset($_SESSION[self::CLE]);
        }
        return ['lignes' => $lignes, 'total' => round($total, 3), 'nb_articles' => $nb, 'retires' => $retires];
    }

    private function verifierQuantite(int $quantite): void
    {
        if ($quantite < 1 || $quantite > 999) {
            throw new HttpException(422, 'La quantité doit être comprise entre 1 et 999.', ['quantite' => 'Quantité invalide.']);
        }
    }

    private function produitVendable(int $id): array
    {
        $p = Produit::find($id) ?? throw new HttpException(404, 'Produit introuvable.');
        if (!$p['disponible'] || (int) $p['quantite_stock'] === 0) {
            throw new HttpException(409, '« ' . $p['designation'] . ' » n\'est plus disponible.');
        }
        return $p;
    }

    private function verifierStock(array $p, int $quantiteVoulue): void
    {
        $stock = (int) $p['quantite_stock'];
        if ($quantiteVoulue > $stock) {
            throw new HttpException(409, "Stock insuffisant : il ne reste que {$stock} « {$p['designation']} ».", ['disponible' => $stock]);
        }
    }
}
