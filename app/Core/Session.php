<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Enveloppe autour de $_SESSION.
 * Démarre la session avec des cookies sécurisés et gère les messages "flash"
 * (un message affiché une seule fois, après une redirection).
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1'); // refuse un identifiant de session inventé par le navigateur
        ini_set('session.use_only_cookies', '1');
        session_name('SOUKSESSID');
        session_set_cookie_params([
            'lifetime' => 0,                       // cookie supprimé à la fermeture du navigateur
            'path'     => '/',
            'httponly' => true,                    // inaccessible depuis JavaScript (vol par XSS)
            'samesite' => 'Lax',                   // pas envoyé par les formulaires d'autres sites
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Change l'identifiant de session en gardant les données (le panier !).
     * À appeler à chaque connexion : empêche la "fixation de session".
     */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Ajoute un message flash : type = success | danger | warning | info. */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** Récupère et efface les messages flash. */
    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flashes;
    }
}
