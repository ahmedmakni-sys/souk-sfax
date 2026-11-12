<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Database;

/**
 * Crée des données de test isolées (catégorie, produits, client) pour que
 * chaque test ne dépende pas des autres ni des données de démonstration.
 */
final class Fixtures
{
    public static function categorie(): int
    {
        $code = 'T' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
        Database::get()->prepare('INSERT INTO categories (code, nom, description) VALUES (?, ?, ?)')
            ->execute([$code, 'Catégorie ' . $code, 'Catégorie de test']);
        return (int) Database::get()->lastInsertId();
    }

    public static function produit(int $categorieId, array $o = []): int
    {
        $d = $o + [
            'reference' => 'TST-' . bin2hex(random_bytes(4)),
            'designation' => 'Produit test',
            'description' => 'Description de test',
            'prix' => 50.0,
            'prix_promo' => null,
            'en_promotion' => 0,
            'quantite_stock' => 10,
            'disponible' => 1,
        ];
        Database::get()->prepare(
            'INSERT INTO produits (reference, designation, description, prix, prix_promo, en_promotion, quantite_stock, disponible, categorie_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$d['reference'], $d['designation'], $d['description'], $d['prix'], $d['prix_promo'],
            $d['en_promotion'], $d['quantite_stock'], $d['disponible'], $categorieId]);
        return (int) Database::get()->lastInsertId();
    }

    public static function client(): int
    {
        Database::get()->prepare(
            'INSERT INTO clients (nom, prenom, email, mot_de_passe, telephone, adresse, ville) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute(['Test', 'Client', 'c' . bin2hex(random_bytes(5)) . '@example.tn', 'x', '+216 20 000 000', '1 rue Test', 'Sfax']);
        return (int) Database::get()->lastInsertId();
    }

    public static function stock(int $produitId): int
    {
        $s = Database::get()->prepare('SELECT quantite_stock FROM produits WHERE id = ?');
        $s->execute([$produitId]);
        return (int) $s->fetchColumn();
    }
}
