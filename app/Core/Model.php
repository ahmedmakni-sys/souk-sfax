<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Le "M" de MVC : classe de base de tous les modèles.
 * Chaque modèle indique sa table (protected static string $table = 'produits')
 * et hérite des opérations communes. Toutes les requêtes sont préparées.
 */
abstract class Model
{
    protected static string $table;

    protected static function db(): PDO
    {
        return Database::get();
    }

    public static function find(int $id): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM ' . static::$table . ' WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** $orderBy vient toujours du code (jamais de l'utilisateur) : pas d'injection possible. */
    public static function all(string $orderBy = 'id'): array
    {
        if (!preg_match('/^[a-z_]+( (ASC|DESC))?$/i', $orderBy)) {
            throw new \InvalidArgumentException("Tri invalide : {$orderBy}");
        }
        return static::db()->query('SELECT * FROM ' . static::$table . ' ORDER BY ' . $orderBy)->fetchAll();
    }

    public static function delete(int $id): bool
    {
        $stmt = static::db()->prepare('DELETE FROM ' . static::$table . ' WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public static function count(): int
    {
        return (int) static::db()->query('SELECT COUNT(*) FROM ' . static::$table)->fetchColumn();
    }
}
