<?php
declare(strict_types=1);

/*
 * ===================== CONTRÔLEUR FRONTAL =====================
 * TOUTES les requêtes du site arrivent ici (grâce au .htaccess).
 * Ce fichier prépare l'application puis confie la requête au routeur.
 */

use App\Core\Config;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

// Serveur PHP intégré (php -S) : servir directement les fichiers statiques (CSS, images…).
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

define('ROOT', dirname(__DIR__));

// 1. Chargement automatique des classes + fonctions utilitaires
require ROOT . '/app/autoload.php';
require ROOT . '/app/helpers.php';

// 2. Configuration
$configFile = ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration manquante : copiez config/config.example.php en config/config.php');
}
Config::load(require $configFile);

// 3. Gestion des erreurs : détails en développement, message neutre sinon
$debug = (bool) Config::get('app.debug', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
set_exception_handler(function (Throwable $e) use ($debug): void {
    error_log((string) $e);
    http_response_code(500);
    echo $debug
        ? '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>'
        : 'Une erreur interne est survenue. Veuillez réessayer plus tard.';
});

// 4. Session (connexion, panier, jeton CSRF, messages flash)
Session::start();

// 5. Routes puis traitement de la requête
$router = new Router();
require ROOT . '/routes/web.php';
require ROOT . '/routes/api.php';

$router->dispatch(Request::fromGlobals((string) Config::get('app.base_url', '')));
