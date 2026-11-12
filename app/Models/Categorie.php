<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Categorie extends Model
{
    protected static string $table = 'categories';

    /** Toutes les catégories avec leur nombre de produits (LEFT JOIN : les vides comptent 0). */
    public static function allWithCount(): array
    {
        return static::db()->query(
            'SELECT c.*, COUNT(p.id) AS nb_produits
             FROM categories c LEFT JOIN produits p ON p.categorie_id = c.id
             GROUP BY c.id ORDER BY c.nom'
        )->fetchAll();
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM categories WHERE code = ?');
        $stmt->execute([strtoupper(trim($code))]);
        return $stmt->fetch() ?: null;
    }

    public static function countProduits(int $id): int
    {
        $stmt = static::db()->prepare('SELECT COUNT(*) FROM produits WHERE categorie_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    public static function create(array $d): int
    {
        static::db()->prepare('INSERT INTO categories (code, nom, description) VALUES (?, ?, ?)')
            ->execute([strtoupper(trim($d['code'])), trim($d['nom']), self::texte($d['description'] ?? null)]);
        return (int) static::db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        static::db()->prepare('UPDATE categories SET code = ?, nom = ?, description = ? WHERE id = ?')
            ->execute([strtoupper(trim($d['code'])), trim($d['nom']), self::texte($d['description'] ?? null), $id]);
    }

    private static function texte(mixed $v): ?string
    {
        $v = is_string($v) ? trim($v) : null;
        return $v === '' ? null : $v;
    }
}
