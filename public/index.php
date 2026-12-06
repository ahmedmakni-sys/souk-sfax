<?php
declare(strict_types=1);

/*
 * Point d'entrée unique (front controller).
 * Toutes les URL qui ne sont pas un vrai fichier arrivent ici (voir .htaccess).
 */

use App\Core\Config;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

$root = dirname(__DIR__);
header('Content-Type: text/html; charset=utf-8');

// 1. Autoloader du projet (+ vendor/autoload.php de Composer) et fonctions utilitaires
require $root . '/app/autoload.php';
require $root . '/app/helpers.php';

// 2. Configuration
Config::load(require $root . '/config/config.php');

// Affichage des erreurs PHP seulement en mode debug
ini_set('display_errors', Config::get('app.debug') ? '1' : '0');
error_reporting(E_ALL);

// 3. Session (panier, utilisateur connecté, jeton CSRF)
Session::start();

// 4. Routes : web.php et api.php utilisent la variable $router
$router = new Router();
require $root . '/routes/web.php';
require $root . '/routes/api.php';

// 5. Traitement de la requête
$request = Request::fromGlobals((string) Config::get('app.base_url', ''));
$router->dispatch($request);