<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Commande extends Model
{
    protected static string $table = 'commandes';

    public const STATUTS = ['en_attente', 'validee', 'expediee', 'livree', 'annulee'];

    public static function create(array $d): int
    {
        static::db()->prepare(
            'INSERT INTO commandes (client_id, montant_total, adresse_livraison, ville_livraison, telephone)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$d['client_id'], $d['montant_total'], $d['adresse'], $d['ville'], $d['telephone']]);
        return (int) static::db()->lastInsertId();
    }

    /** Lit la commande en la verrouillant jusqu'à la fin de la transaction (SELECT … FOR UPDATE). */
    public static function lockForUpdate(int $id): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM commandes WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function countByStatut(string $statut): int
    {
        $stmt = static::db()->prepare('SELECT COUNT(*) FROM commandes WHERE statut = ?');
        $stmt->execute([$statut]);
        return (int) $stmt->fetchColumn();
    }

    /** Commandes d'un client, la plus récente d'abord, avec le nombre d'articles. */
    public static function forClient(int $clientId): array
    {
        $stmt = static::db()->prepare(
            'SELECT c.*, (SELECT COALESCE(SUM(l.quantite), 0) FROM lignes_commande l WHERE l.commande_id = c.id) AS nb_articles
             FROM commandes c WHERE c.client_id = ? ORDER BY c.created_at DESC, c.id DESC'
        );
        $stmt->execute([$clientId]);
        return $stmt->fetchAll();
    }

    /** Une commande seulement si elle appartient à ce client (sinon null → 404). */
    public static function findForClient(int $id, int $clientId): ?array
    {
        $stmt = static::db()->prepare('SELECT id FROM commandes WHERE id = ? AND client_id = ?');
        $stmt->execute([$id, $clientId]);
        return $stmt->fetch() ? self::withDetails($id) : null;
    }

    /** Liste pour l'admin, filtrable par statut, avec le nom du client. */
    public static function listAll(?string $statut = null): array
    {
        $sql = 'SELECT c.*, cl.nom AS client_nom, cl.prenom AS client_prenom, cl.email AS client_email,
                       (SELECT COALESCE(SUM(l.quantite), 0) FROM lignes_commande l WHERE l.commande_id = c.id) AS nb_articles
                FROM commandes c JOIN clients cl ON cl.id = c.client_id';
        $params = [];
        if ($statut !== null && in_array($statut, self::STATUTS, true)) {
            $sql .= ' WHERE c.statut = ?';
            $params[] = $statut;
        }
        $stmt = static::db()->prepare($sql . ' ORDER BY c.created_at DESC, c.id DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Commande complète : client, lignes et historique des statuts. */
    public static function withDetails(int $id): ?array
    {
        $stmt = static::db()->prepare(
            'SELECT c.*, cl.nom AS client_nom, cl.prenom AS client_prenom, cl.email AS client_email
             FROM commandes c JOIN clients cl ON cl.id = c.client_id WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        $commande = $stmt->fetch();
        if (!$commande) {
            return null;
        }
        $commande['lignes'] = LigneCommande::forCommande($id);
        $commande['historique'] = HistoriqueStatut::forCommande($id);
        return $commande;
    }

    public static function updateStatut(int $id, string $statut, ?string $dateLivraison = null): void
    {
        if ($dateLivraison !== null) {
            static::db()->prepare('UPDATE commandes SET statut = ?, date_livraison_prevue = ? WHERE id = ?')
                ->execute([$statut, $dateLivraison, $id]);
            return;
        }
        static::db()->prepare('UPDATE commandes SET statut = ? WHERE id = ?')->execute([$statut, $id]);
    }

    /** Format JSON de l'API. */
    public static function present(array $c): array
    {
        $out = [
            'id'                    => (int) $c['id'],
            'numero'                => self::numero($c),
            'statut'                => $c['statut'],
            'statut_libelle'        => self::libelle($c['statut']),
            'montant_total'         => (float) $c['montant_total'],
            'adresse_livraison'     => $c['adresse_livraison'],
            'ville_livraison'       => $c['ville_livraison'],
            'telephone'             => $c['telephone'],
            'date_livraison_prevue' => $c['date_livraison_prevue'],
            'created_at'            => $c['created_at'],
            'nb_articles'           => isset($c['nb_articles']) ? (int) $c['nb_articles'] : null,
        ];
        if (isset($c['client_nom'])) {
            $out['client'] = ['id' => (int) $c['client_id'], 'nom' => $c['client_nom'], 'prenom' => $c['client_prenom'], 'email' => $c['client_email']];
        }
        if (isset($c['lignes'])) {
            $out['lignes'] = array_map(fn (array $l) => [
                'produit_id'    => (int) $l['produit_id'],
                'designation'   => $l['designation'],
                'prix_unitaire' => (float) $l['prix_unitaire'],
                'quantite'      => (int) $l['quantite'],
                'montant'       => (float) $l['montant'],
            ], $c['lignes']);
        }
        if (isset($c['historique'])) {
            $out['historique'] = array_map(fn (array $h) => [
                'ancien_statut'  => $h['ancien_statut'],
                'nouveau_statut' => $h['nouveau_statut'],
                'libelle'        => self::libelle($h['nouveau_statut']),
                'par_admin'      => $h['admin_id'] !== null,
                'date'           => $h['created_at'],
            ], $c['historique']);
        }
        return $out;
    }

    /** Numéro lisible : CMD-2026-00042 */
    public static function numero(array $c): string
    {
        return sprintf('CMD-%s-%05d', substr((string) $c['created_at'], 0, 4), (int) $c['id']);
    }

    public static function libelle(string $statut): string
    {
        return [
            'en_attente' => 'En attente', 'validee' => 'Validée', 'expediee' => 'Expédiée',
            'livree' => 'Livrée', 'annulee' => 'Annulée',
        ][$statut] ?? $statut;
    }
}
