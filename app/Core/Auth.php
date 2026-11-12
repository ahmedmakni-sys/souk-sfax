<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Qui est connecté ?
 * Deux espaces séparés dans la session : 'admin' (Back Office) et 'client' (Front Office).
 * On ne stocke que l'essentiel, jamais le hash du mot de passe.
 */
final class Auth
{
    /** Hash factice : utilisé quand l'e-mail est inconnu, pour que la vérification
     *  prenne le même temps (sinon la durée révèle si un compte existe). */
    private const DUMMY_HASH = '$2y$10$zynoyX68l8kmbioN7x1mAOBRDzIHeCf/iYDu8oAWnGnWaMp7fBpaC';

    public static function checkPassword(?array $user, string $password): bool
    {
        $ok = password_verify($password, $user['mot_de_passe'] ?? self::DUMMY_HASH);
        return $user !== null && $ok;
    }

    public static function loginAdmin(array $admin): void
    {
        Session::regenerate();
        Session::set('admin', ['id' => (int) $admin['id'], 'nom' => $admin['nom'], 'email' => $admin['email']]);
    }

    public static function loginClient(array $client): void
    {
        Session::regenerate();
        Session::set('client', [
            'id'     => (int) $client['id'],
            'nom'    => $client['nom'],
            'prenom' => $client['prenom'],
            'email'  => $client['email'],
        ]);
    }

    public static function logoutAdmin(): void
    {
        Session::remove('admin');
        Session::regenerate();
    }

    /** Le panier reste en session : le visiteur le retrouve après déconnexion. */
    public static function logoutClient(): void
    {
        Session::remove('client');
        Session::regenerate();
    }

    public static function admin(): ?array
    {
        return Session::get('admin');
    }

    public static function client(): ?array
    {
        return Session::get('client');
    }
}
