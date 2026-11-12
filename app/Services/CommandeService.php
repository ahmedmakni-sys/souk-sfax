<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Client;
use App\Models\Commande;
use App\Models\HistoriqueStatut;
use App\Models\LigneCommande;
use App\Models\Produit;
use DateTimeImmutable;
use Throwable;

/**
 * Règles métier des commandes : passer une commande, changer son statut.
 * Tout se fait dans des TRANSACTIONS : soit tout est enregistré, soit rien.
 */
final class CommandeService
{
    /** Changements de statut autorisés (machine à états). */
    public const TRANSITIONS = [
        'en_attente' => ['validee', 'annulee'],
        'validee'    => ['expediee', 'annulee'],
        'expediee'   => ['livree'],
        'livree'     => [],
        'annulee'    => [],
    ];

    /** Plus grand montant que la colonne DECIMAL(10,3) peut contenir. */
    private const TOTAL_MAX = 9999999.999;

    public function __construct(private MailerInterface $mailer)
    {
    }

    /**
     * Transforme le panier en commande.
     * @param array<int,int> $items   [produit_id => quantité]
     * @param array{adresse:string, ville:string, telephone:string} $livraison
     * @return int id de la commande
     * @throws HttpException 422 panier vide · 409 stock insuffisant (rien n'est enregistré)
     */
    public function passer(int $clientId, array $items, array $livraison): int
    {
        if ($items === []) {
            throw new HttpException(422, 'Votre panier est vide.');
        }

        $db = Database::get();
        $db->beginTransaction();
        try {
            // 1. Verrouiller les produits : personne ne peut modifier leur stock avant notre COMMIT
            $produits = Produit::lockForUpdate(array_keys($items));

            // 2. Vérifier chaque produit
            $problemes = [];
            foreach ($items as $id => $quantite) {
                $p = $produits[(int) $id] ?? null;
                $dispo = ($p && $p['disponible']) ? (int) $p['quantite_stock'] : 0;
                if ($dispo < $quantite) {
                    $problemes[] = [
                        'produit_id'  => (int) $id,
                        'designation' => $p['designation'] ?? 'Produit supprimé',
                        'demande'     => (int) $quantite,
                        'disponible'  => $dispo,
                    ];
                }
            }
            if ($problemes !== []) {
                throw new HttpException(409, 'Le stock a changé : certains produits ne sont plus disponibles en quantité suffisante.', ['produits' => $problemes]);
            }

            // 3. Calculer les lignes avec le prix effectif (promo comprise) et le total
            $lignes = [];
            $total = 0.0;
            foreach ($items as $id => $quantite) {
                $p = $produits[(int) $id];
                $prix = Produit::prixEffectif($p);
                $montant = round($prix * $quantite, 3);
                $lignes[] = ['produit_id' => (int) $id, 'designation' => $p['designation'], 'prix_unitaire' => $prix, 'quantite' => (int) $quantite, 'montant' => $montant];
                $total += $montant;
            }

            if ($total > self::TOTAL_MAX) {
                throw new HttpException(422, 'Le montant de la commande dépasse la limite autorisée. Réduisez les quantités.');
            }

            // 4. Enregistrer la commande, ses lignes, décrémenter le stock, historiser
            $commandeId = Commande::create(['client_id' => $clientId, 'montant_total' => round($total, 3)] + $livraison);
            foreach ($lignes as $ligne) {
                LigneCommande::create(['commande_id' => $commandeId] + $ligne);
                Produit::decrementStock($ligne['produit_id'], $ligne['quantite']);
            }
            HistoriqueStatut::create($commandeId, null, 'en_attente', null);

            $db->commit();
            return $commandeId;
        } catch (Throwable $e) {
            $db->rollBack(); // annule TOUT ce qui a été fait depuis beginTransaction()
            throw $e;
        }
    }

    /**
     * Change le statut d'une commande (action de l'administrateur).
     * - validee : date de livraison obligatoire (≥ aujourd'hui) + e-mail au client
     * - annulee : le stock des produits est restitué
     * @return array{commande: array, email_envoye: ?bool} email_envoye = null si aucun e-mail n'était prévu
     */
    public function changerStatut(int $id, string $statut, int $adminId, ?string $dateLivraison): array
    {
        $date = $statut === 'validee' ? $this->dateLivraisonValide($dateLivraison) : null;

        $db = Database::get();
        $db->beginTransaction();
        try {
            // Verrou sur la commande : si deux administrateurs agissent en même temps,
            // le second attend ici puis relit le statut déjà modifié par le premier.
            $commande = Commande::lockForUpdate($id) ?? throw new HttpException(404, 'Commande introuvable.');
            $actuel = $commande['statut'];
            if (!in_array($statut, self::TRANSITIONS[$actuel] ?? [], true)) {
                throw new HttpException(422, sprintf('Impossible de passer de « %s » à « %s ».', Commande::libelle($actuel), Commande::libelle($statut)));
            }

            if ($statut === 'annulee') {
                foreach (LigneCommande::forCommande($id) as $ligne) {
                    Produit::incrementStock((int) $ligne['produit_id'], (int) $ligne['quantite']);
                }
            }
            Commande::updateStatut($id, $statut, $date);
            HistoriqueStatut::create($id, $actuel, $statut, $adminId);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        // L'e-mail est envoyé APRÈS le COMMIT : une panne SMTP n'annule pas la validation.
        $emailEnvoye = null;
        $details = Commande::withDetails($id);
        if ($statut === 'validee') {
            $client = Client::find((int) $commande['client_id']);
            $emailEnvoye = $client !== null && $this->mailer->envoyerConfirmation($details, $client);
        }

        return ['commande' => $details, 'email_envoye' => $emailEnvoye];
    }

    private function dateLivraisonValide(?string $valeur): string
    {
        $erreur = fn (string $m) => new HttpException(422, $m, ['date_livraison_prevue' => $m]);
        if ($valeur === null || $valeur === '') {
            throw $erreur('Indiquez la date de livraison prévue.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        if ($date === false || $date->format('Y-m-d') !== $valeur) {
            throw $erreur('Date invalide (format attendu : AAAA-MM-JJ).');
        }
        if ($date < new DateTimeImmutable('today')) {
            throw $erreur('La date de livraison ne peut pas être dans le passé.');
        }
        return $valeur;
    }
}
