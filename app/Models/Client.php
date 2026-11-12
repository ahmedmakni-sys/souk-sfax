<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Client extends Model
{
    protected static string $table = 'clients';

    public static function findByEmail(string $email): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM clients WHERE email = ?');
        $stmt->execute([strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Crée un client et renvoie son id.
     * Le mot de passe reçu en clair est haché ICI : impossible de l'oublier ailleurs.
     */
    public static function create(array $data): int
    {
        $stmt = static::db()->prepare(
            'INSERT INTO clients (nom, prenom, email, mot_de_passe, telephone, adresse, ville)
             VALUES (:nom, :prenom, :email, :mot_de_passe, :telephone, :adresse, :ville)'
        );
        $stmt->execute([
            'nom'          => trim($data['nom']),
            'prenom'       => trim($data['prenom']),
            'email'        => strtolower(trim($data['email'])),
            'mot_de_passe' => password_hash($data['mot_de_passe'], PASSWORD_DEFAULT),
            'telephone'    => trim($data['telephone']),
            'adresse'      => trim($data['adresse']),
            'ville'        => trim($data['ville']),
        ]);
        return (int) static::db()->lastInsertId();
    }
}
