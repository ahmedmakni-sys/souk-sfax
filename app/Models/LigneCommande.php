<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Ligne de commande : copie du nom et du prix au moment de l'achat. */
final class LigneCommande extends Model
{
    protected static string $table = 'lignes_commande';

    public static function create(array $d): void
    {
        static::db()->prepare(
            'INSERT INTO lignes_commande (commande_id, produit_id, designation, prix_unitaire, quantite, montant)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$d['commande_id'], $d['produit_id'], $d['designation'], $d['prix_unitaire'], $d['quantite'], $d['montant']]);
    }

    public static function forCommande(int $commandeId): array
    {
        $stmt = static::db()->prepare('SELECT * FROM lignes_commande WHERE commande_id = ? ORDER BY id');
        $stmt->execute([$commandeId]);
        return $stmt->fetchAll();
    }
}
