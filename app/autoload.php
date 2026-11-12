<?php
declare(strict_types=1);

/*
 * Autoloader PSR-4 écrit à la main.
 *
 * Quand PHP rencontre une classe inconnue, par exemple App\Core\Router,
 * il appelle cette fonction. On remplace le préfixe "App\" par le dossier
 * app/ et les "\" par des "/", ce qui donne app/Core/Router.php.
 * Conséquence : un namespace = un dossier, une classe = un fichier.
 */
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return; // pas une classe de notre application
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Dépendances installées avec Composer (PHPMailer), si présentes.
$vendor = __DIR__ . '/../vendor/autoload.php';
if (is_file($vendor)) {
    require $vendor;
}
