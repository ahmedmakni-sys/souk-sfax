<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Complété en phase 3 (CRUD des produits). */
final class Produit extends Model
{
    protected static string $table = 'produits';

    /** Produits disponibles dont le stock est inférieur ou égal au seuil. */
    public static function stockFaible(int $seuil): array
    {
        $stmt = static::db()->prepare(
            'SELECT id, reference, designation, quantite_stock FROM produits
             WHERE disponible = 1 AND quantite_stock <= ? ORDER BY quantite_stock, designation'
        );
        $stmt->execute([$seuil]);
        return $stmt->fetchAll();
    }
}
