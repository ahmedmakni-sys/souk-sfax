<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Protection CSRF (Cross-Site Request Forgery).
 *
 * Un site malveillant pourrait faire envoyer par votre navigateur un
 * formulaire vers notre boutique (vous êtes connecté, le cookie part avec).
 * Parade : chaque requête qui modifie des données doit contenir un jeton
 * secret, stocké en session, que le site pirate ne peut pas connaître.
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    /** Jeton de la session (créé au premier appel) : 32 octets aléatoires en hexadécimal. */
    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    /** hash_equals compare en temps constant (pas d'indice par la durée de comparaison). */
    public static function verify(?string $token): bool
    {
        $expected = $_SESSION[self::KEY] ?? '';
        return $token !== null && $token !== '' && $expected !== '' && hash_equals($expected, $token);
    }
}
