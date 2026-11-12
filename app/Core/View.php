<?php
declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

/**
 * Le "V" de MVC : transforme un template PHP + des données en HTML.
 *
 * View::render('front/connexion', ['erreur' => '...'])
 *   1. exécute app/Views/front/connexion.php avec $erreur disponible,
 *      en capturant le HTML produit (ob_start) → $content ;
 *   2. insère $content dans le layout app/Views/layouts/front.php
 *      (en-tête, menu, pied de page communs à toutes les pages).
 */
final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/front'): string
    {
        if ($layout !== null && array_key_exists('content', $data)) {
            throw new InvalidArgumentException('"content" est réservé au layout (HTML de la page).');
        }
        $content = self::capture($template, $data);
        if ($layout === null) {
            return $content;
        }
        return self::capture($layout, $data + ['content' => $content]);
    }

    private static function capture(string $template, array $data): string
    {
        if (!preg_match('#^[a-z0-9_\-/]+$#i', $template) || str_contains($template, '..')) {
            throw new InvalidArgumentException("Nom de vue invalide : {$template}");
        }
        $file = __DIR__ . '/../Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new InvalidArgumentException("Vue introuvable : {$template}");
        }

        // Fonction isolée : le template ne voit QUE ses données (pas $file, $template…)
        $rendu = static function (string $__fichier, array $__donnees): string {
            extract($__donnees); // ['titre' => 'x'] devient la variable $titre dans le template
            ob_start();
            require $__fichier;
            return (string) ob_get_clean();
        };
        return $rendu($file, $data);
    }
}
