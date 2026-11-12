<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Chaque changement de statut d'une commande, horodaté. */
final class HistoriqueStatut extends Model
{
    protected static string $table = 'historique_statuts';

    public static function create(int $commandeId, ?string $ancien, string $nouveau, ?int $adminId): void
    {
        static::db()->prepare(
            'INSERT INTO historique_statuts (commande_id, ancien_statut, nouveau_statut, admin_id) VALUES (?, ?, ?, ?)'
        )->execute([$commandeId, $ancien, $nouveau, $adminId]);
    }

    public static function forCommande(int $commandeId): array
    {
        $stmt = static::db()->prepare('SELECT * FROM historique_statuts WHERE commande_id = ? ORDER BY created_at, id');
        $stmt->execute([$commandeId]);
        return $stmt->fetchAll();
    }
}
