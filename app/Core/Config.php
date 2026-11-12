<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Accès centralisé à la configuration (config/config.php).
 * Les clés s'écrivent avec des points : Config::get('db.host').
 */
final class Config
{
    private static array $config = [];

    public static function load(array $config): void
    {
        self::$config = $config;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$config;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
