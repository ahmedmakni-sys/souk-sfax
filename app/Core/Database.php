<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Connexion PDO unique pour toute la requête (patron Singleton).
 * La connexion est créée au premier appel de get(), puis réutilisée.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                Config::get('db.host', 'localhost'),
                (int) Config::get('db.port', 3306),
                Config::get('db.name')
            );

            self::$pdo = new PDO($dsn, Config::get('db.user'), Config::get('db.pass'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // une erreur SQL lève une exception
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // lignes = tableaux associatifs
                PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées côté MySQL
            ]);
        }
        return self::$pdo;
    }

    /** Ferme la connexion (utilisé par les tests). */
    public static function reset(): void
    {
        self::$pdo = null;
    }
}
