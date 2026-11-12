<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Complété en phases 5 et 6 (passage et suivi des commandes). */
final class Commande extends Model
{
    protected static string $table = 'commandes';

    public static function countByStatut(string $statut): int
    {
        $stmt = static::db()->prepare('SELECT COUNT(*) FROM commandes WHERE statut = ?');
        $stmt->execute([$statut]);
        return (int) $stmt->fetchColumn();
    }
}
